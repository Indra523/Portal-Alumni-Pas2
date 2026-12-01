<?php
/**
 * =====================================================
 * FILE UPLOAD HANDLER
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

class FileUploader {
    private array $allowedTypes;
    private array $allowedExtensions;
    private int $maxSize;
    private bool $private;
    private string $uploadDir;
    private array $errors = [];
    private ?string $filename = null;

    public function __construct(string $type = 'doc', ?string $uploadDir = null, bool $private = false) {
        $config = require __DIR__ . '/../config/config.php';

        $this->allowedTypes = $config['upload_allowed_types'][$type] ?? [];
        $this->allowedExtensions = $config['upload_extensions'][$type] ?? [];
        $this->maxSize = $config['upload_max_size'];
        $this->private = $private || in_array($type, ['cv', 'doc'], true);

        if ($uploadDir) {
            $this->uploadDir = rtrim($uploadDir, '/') . '/';
        } else {
            $this->uploadDir = match($type) {
                'cv' => $config['upload_cv_dir'],
                'doc' => $config['upload_doc_dir'],
                'avatar' => $config['upload_avatar_dir'],
                'image' => $config['upload_image_dir'],
                default => __DIR__ . '/../uploads/others/',
            };
        }

    }

    /**
     * Upload a file
     */
    public function upload(array $file): bool {
        $this->errors = [];

        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $this->errors[] = $this->getUploadError($file['error']);
            return false;
        }

        // Check file size
        if ($file['size'] > $this->maxSize) {
            $maxMb = round($this->maxSize / 1024 / 1024, 1);
            $this->errors[] = "Ukuran file maksimal {$maxMb}MB";
            return false;
        }

        // Check extension
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!empty($this->allowedExtensions) && !in_array($ext, $this->allowedExtensions)) {
            $this->errors[] = "Tipe file tidak diizinkan. Format: " . implode(', ', $this->allowedExtensions);
            return false;
        }

        if (!function_exists('mime_content_type') || !is_uploaded_file($file['tmp_name'])) {
            $this->errors[] = 'Berkas unggahan tidak dapat diperiksa.';
            return false;
        }
        $mime = mime_content_type($file['tmp_name']);
        $expected = [
            'pdf' => 'application/pdf', 'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
            'gif' => 'image/gif', 'webp' => 'image/webp',
        ];
        if (!in_array($mime, $this->allowedTypes, true) || ($expected[$ext] ?? null) !== $mime) {
            $this->errors[] = 'Isi berkas tidak sesuai format yang diizinkan.';
            return false;
        }
        $newFilename = bin2hex(random_bytes(16)) . '.' . $ext;
        if (!is_dir($this->uploadDir) && !mkdir($this->uploadDir, 0750, true) && !is_dir($this->uploadDir)) {
            $this->errors[] = 'Folder unggahan tidak dapat dibuat.';
            return false;
        }

        if ($this->private) {
            $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
            $web = ($documentRoot !== '' ? realpath($documentRoot) : false) ?: dirname(__DIR__);
            $destination = realpath($this->uploadDir);
            $web = rtrim(str_replace('\\', '/', $web), '/') . '/';
            $destination = $destination ? rtrim(str_replace('\\', '/', $destination), '/') . '/' : '';
            if (DIRECTORY_SEPARATOR === '\\') {
                $web = strtolower($web);
                $destination = strtolower($destination);
            }
            if ($destination === '' || str_starts_with($destination, $web)) {
                $this->errors[] = 'Lokasi penyimpanan lampiran harus berada di luar web root.';
                return false;
            }
        }

        // Move file
        $targetPath = $this->uploadDir . $newFilename;
        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            $this->errors[] = "Gagal menyimpan file.";
            return false;
        }

        $this->filename = $newFilename;
        return true;
    }

    /**
     * Delete uploaded file
     */
    public function delete(string $filename): bool {
        $path = $this->uploadDir . $filename;
        if (file_exists($path)) {
            return unlink($path);
        }
        return false;
    }

    /**
     * Get uploaded filename
     */
    public function getFilename(): ?string {
        return $this->filename;
    }

    /**
     * Get full path of uploaded file
     */
    public function getPath(): ?string {
        return $this->filename ? $this->uploadDir . $this->filename : null;
    }

    /**
     * Get errors
     */
    public function getErrors(): array {
        return $this->errors;
    }

    /**
     * Get first error
     */
    public function getError(): ?string {
        return $this->errors[0] ?? null;
    }

    /**
     * Get upload error message
     */
    private function getUploadError(int $errorCode): string {
        return match($errorCode) {
            UPLOAD_ERR_INI_SIZE => 'File melebihi batas ukuran server.',
            UPLOAD_ERR_FORM_SIZE => 'File melebihi batas ukuran formulir.',
            UPLOAD_ERR_PARTIAL => 'File hanya terupload sebagian.',
            UPLOAD_ERR_NO_FILE => 'Tidak ada file yang diupload.',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary tidak ditemukan.',
            UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk.',
            UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh ekstensi PHP.',
            default => 'Error upload tidak dikenal.',
        };
    }

    /**
     * Get file icon based on extension
     */
    public static function getIcon(string $ext): string {
        return match(strtolower($ext)) {
            'pdf' => '<svg class="w-8 h-8 text-red-500" fill="currentColor" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zm-1 1.5V8h5.25L14 3.5zM6 20V4h5v7h7v9H6z"/></svg>',
            'doc', 'docx' => '<svg class="w-8 h-8 text-blue-500" fill="currentColor" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zm-1 1.5V8h5.25L14 3.5zM6 20V4h5v7h7v9H6z"/></svg>',
            'jpg', 'jpeg', 'png', 'gif' => '<svg class="w-8 h-8 text-green-500" fill="currentColor" viewBox="0 0 24 24"><path d="M21 19V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2zM8.5 13.5a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3zm5 0a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3zm4 4H6.5l1.5-2 1 2h5z"/></svg>',
            default => '<svg class="w-8 h-8 text-gray-400" fill="currentColor" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zm-1 1.5V8h5.25L14 3.5zM6 20V4h5v7h7v9H6z"/></svg>',
        };
    }
}

/**
 * Quick upload function
 */
function uploadFile(array $file, string $type = 'doc'): ?FileUploader {
    $uploader = new FileUploader($type);
    if ($uploader->upload($file)) {
        return $uploader;
    }
    return null;
}
