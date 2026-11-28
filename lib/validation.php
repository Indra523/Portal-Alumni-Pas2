<?php
/**
 * =====================================================
 * VALIDATION HELPERS
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

/**
 * Simple validation class
 */
class Validator {
    private array $errors = [];
    private array $data = [];

    /**
     * Validate data against rules
     * @param array $data
     * @param array $rules
     * @return bool
     */
    public function validate(array $data, array $rules): bool {
        $this->errors = [];
        $this->data = $data;

        foreach ($rules as $field => $ruleSet) {
            $value = $data[$field] ?? null;
            $rules_array = explode('|', $ruleSet);

            foreach ($rules_array as $rule) {
                $params = [];
                if (str_contains($rule, ':')) {
                    [$rule, $paramStr] = explode(':', $rule, 2);
                    $params = explode(',', $paramStr);
                }

                $this->applyRule($field, $value, $rule, $params);
            }
        }

        return empty($this->errors);
    }

    /**
     * Apply a single validation rule
     */
    private function applyRule(string $field, mixed $value, string $rule, array $params = []): void {
        $label = $this->getLabel($field);

        switch ($rule) {
            case 'required':
                if (empty($value) && $value !== '0') {
                    $this->addError($field, "{$label} wajib diisi.");
                }
                break;

            case 'email':
                if ($value && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, "Format {$label} tidak valid.");
                }
                break;

            case 'min':
                $min = (int) $params[0];
                if ($value && mb_strlen($value) < $min) {
                    $this->addError($field, "{$label} minimal {$min} karakter.");
                }
                break;

            case 'max':
                $max = (int) $params[0];
                if ($value && mb_strlen($value) > $max) {
                    $this->addError($field, "{$label} maksimal {$max} karakter.");
                }
                break;

            case 'numeric':
                if ($value && !is_numeric($value)) {
                    $this->addError($field, "{$label} harus berupa angka.");
                }
                break;

            case 'phone':
                if ($value && !preg_match('/^[\d\s\-\+\(\)]{8,20}$/', $value)) {
                    $this->addError($field, "Format {$label} tidak valid.");
                }
                break;

            case 'date':
                if ($value && !strtotime($value)) {
                    $this->addError($field, "Format {$label} tidak valid.");
                }
                break;

            case 'in':
                $allowed = $params;
                if ($value && !in_array($value, $allowed)) {
                    $this->addError($field, "{$label} tidak valid.");
                }
                break;

            case 'same':
                $otherField = $params[0];
                if ($value !== ($this->data[$otherField] ?? null)) {
                    $otherLabel = $this->getLabel($otherField);
                    $this->addError($field, "{$label} harus sama dengan {$otherLabel}.");
                }
                break;

            case 'unique':
                // unique:table,column,except_id
                $table = $params[0];
                $column = $params[1] ?? $field;
                $exceptId = $params[2] ?? null;

                if ($value) {
                    $db = db();
                    $sql = "SELECT id FROM {$table} WHERE {$column} = ?";
                    $bindings = [$value];

                    if ($exceptId) {
                        $sql .= " AND id != ?";
                        $bindings[] = $exceptId;
                    }

                    $existing = $db->selectOne($sql, $bindings);
                    if ($existing) {
                        $this->addError($field, "{$label} sudah digunakan.");
                    }
                }
                break;

            case 'file':
                if (!$value || (is_array($value) && empty($value['name']))) {
                    $this->addError($field, "{$label} wajib diupload.");
                }
                break;

            case 'mimes':
                $allowed = $params;
                if ($value && is_array($value) && $value['error'] === 0) {
                    $ext = strtolower(pathinfo($value['name'], PATHINFO_EXTENSION));
                    if (!in_array($ext, $allowed)) {
                        $this->addError($field, "Format {$label} tidak diizinkan. Format: " . implode(', ', $allowed));
                    }
                }
                break;

            case 'max_size':
                $maxKb = (int) $params[0];
                $maxBytes = $maxKb * 1024;
                if ($value && is_array($value) && $value['error'] === 0) {
                    if ($value['size'] > $maxBytes) {
                        $this->addError($field, "Ukuran {$label} maksimal " . number_format($maxKb) . " KB.");
                    }
                }
                break;

            case 'url':
                if ($value && !filter_var($value, FILTER_VALIDATE_URL)) {
                    $this->addError($field, "Format URL {$label} tidak valid.");
                }
                break;

            case 'nik':
                if ($value && !preg_match('/^\d{16}$/', $value)) {
                    $this->addError($field, "{$label} harus 16 digit angka.");
                }
                break;

            case 'nisn':
                if ($value && !preg_match('/^\d{4,10}$/', $value)) {
                    $this->addError($field, "{$label} harus 4-10 digit angka.");
                }
                break;
        }
    }

    /**
     * Get human-readable label for field
     */
    private function getLabel(string $field): string {
        $labels = [
            'email' => 'Email',
            'password' => 'Password',
            'password_confirm' => 'Konfirmasi Password',
            'nama_lengkap' => 'Nama Lengkap',
            'nisn' => 'NISN',
            'nik' => 'NIK',
            'tahun_lulus' => 'Tahun Lulus',
            'jurusan' => 'Jurusan',
            'no_hp' => 'Nomor HP',
            'alamat' => 'Alamat',
            'tempat_lahir' => 'Tempat Lahir',
            'tanggal_lahir' => 'Tanggal Lahir',
            'jenis_kelamin' => 'Jenis Kelamin',
            'nama_perusahaan' => 'Nama Perusahaan',
            'contact_person' => 'Nama Kontak',
            'judul' => 'Judul',
            'deskripsi' => 'Deskripsi',
            'posisi' => 'Posisi',
            'lokasi' => 'Lokasi',
            'deadline' => 'Batas Waktu',
            'surat_lamaran' => 'Surat Lamaran',
            'cv' => 'CV',
            'keperluan' => 'Keperluan',
            'jumlah_salinan' => 'Jumlah Salinan',
            'jenis_dokumen' => 'Jenis Dokumen',
            'status_utama' => 'Status Utama',
            'jenjang' => 'Jenjang',
            'nama_pt' => 'Nama PT',
            'jurusan_pt' => 'Jurusan PT',
            'nama_usaha' => 'Nama Usaha',
            'bidang_usaha' => 'Bidang Usaha',
            'gaji_range' => 'Range Gaji',
            'omset' => 'Omset',
            'relevansi_kompetensi' => 'Relevansi Kompetensi',
            'testimoni' => 'Testimoni',
            'bidang_usaha_pt' => 'Bidang Usaha',
            'website' => 'Website',
            'deskripsi_perusahaan' => 'Deskripsi',
        ];

        return $labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
    }

    /**
     * Add validation error
     */
    private function addError(string $field, string $message): void {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }
        $this->errors[$field][] = $message;
    }

    /**
     * Get all errors
     */
    public function errors(): array {
        return $this->errors;
    }

    /**
     * Get first error for a field
     */
    public function firstError(string $field): ?string {
        return $this->errors[$field][0] ?? null;
    }

    /**
     * Check if has errors
     */
    public function fails(): bool {
        return !empty($this->errors);
    }

    /**
     * Get all errors as flat array
     */
    public function allErrors(): array {
        $all = [];
        foreach ($this->errors as $fieldErrors) {
            $all = array_merge($all, $fieldErrors);
        }
        return $all;
    }
}

/**
 * Quick validation function
 */
function validate(array $data, array $rules): Validator {
    $validator = new Validator();
    $validator->validate($data, $rules);
    return $validator;
}

/**
 * Sanitize input
 */
function sanitize_input(mixed $value): mixed {
    if (is_array($value)) {
        return array_map('sanitize_input', $value);
    }
    if (!is_string($value)) {
        return $value;
    }
    return trim(strip_tags($value));
}

/**
 * Sanitize all POST data
 */
function sanitize_post(): array {
    return array_map('sanitize_input', $_POST);
}

/**
 * Get validated POST data with CSRF check
 */
function post(string|array|null $key = null, $default = null): mixed {
    if ($key === null) {
        return sanitize_post();
    }
    if (is_array($key)) {
        $result = [];
        foreach ($key as $k) {
            $result[$k] = sanitize_input($_POST[$k] ?? $default);
        }
        return $result;
    }
    return sanitize_input($_POST[$key] ?? $default);
}

/**
 * Get GET parameter
 */
function get(string $key, $default = null): mixed {
    $value = $_GET[$key] ?? $default;
    return is_array($value) ? array_map('sanitize_input', $value) : sanitize_input($value);
}
