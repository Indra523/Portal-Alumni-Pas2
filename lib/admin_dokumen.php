<?php

const DOC_STATUS_LABELS = [
    'menunggu' => 'Menunggu',
    'perlu_perbaikan' => 'Perlu Perbaikan',
    'disetujui' => 'Disetujui',
    'ditolak' => 'Ditolak',
    'selesai' => 'Selesai',
];

const DOC_TYPES = [
    'legalisir_ijazah' => 'Legalisir Ijazah',
    'legalisir_transkrip' => 'Legalisir Transkrip Nilai',
    'surat_keterangan_lulus' => 'Surat Keterangan Lulus (SKL)',
    'duplikat' => 'Duplikat Dokumen',
];

function adminDocStatusTone(string $status): string {
    return match ($status) {
        'menunggu' => 'amber',
        'perlu_perbaikan' => 'violet',
        'disetujui' => 'blue',
        'ditolak' => 'rose',
        'selesai' => 'emerald',
        default => 'slate',
    };
}

function adminDocFilters(array $query): array {
    $filters = [];
    if (is_string($query['status'] ?? null) && isset(DOC_STATUS_LABELS[$query['status']])) {
        $filters['status'] = $query['status'];
    }
    if (is_string($query['jenis'] ?? null) && isset(DOC_TYPES[$query['jenis']])) {
        $filters['jenis'] = $query['jenis'];
    }
    if (is_string($query['q'] ?? null) && trim($query['q']) !== '') {
        $filters['q'] = mb_substr(trim($query['q']), 0, 120);
    }
    return $filters;
}

function adminDocUrl(string $path, array $query = []): string {
    $clean = array_filter($query, static fn($v): bool => $v !== null && $v !== '' && $v !== 'all');
    return base_url($path . ($clean ? '?' . http_build_query($clean) : ''));
}

function recordDocumentLog(Database $db, int $pengajuanId, ?int $actorUserId, string $actorName, string $actorRole, ?string $fromStatus, string $toStatus, ?string $note): void {
    $db->insert(
        'INSERT INTO pengajuan_dokumen_logs (pengajuan_id, actor_user_id, actor_name, actor_role, status_dari, status_ke, catatan)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$pengajuanId, $actorUserId, mb_substr($actorName, 0, 150), mb_substr($actorRole, 0, 30), $fromStatus, $toStatus, $note ?: null]
    );
}
