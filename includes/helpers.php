<?php
// Helper: getStatusLabel untuk backward compatibility
if (!function_exists('getStatusLabel')) {
    function getStatusLabel(string $s): array {
        $map = [
            'draft'      => ['Draf',           'secondary'],
            'diajukan'   => ['Diajukan',        'primary'],
            'verifikasi' => ['Verifikasi',      'info'],
            'survei'     => ['Survei Lapangan', 'warning'],
            'penilaian'  => ['Penilaian',       'warning'],
            'disetujui'  => ['Disetujui',       'success'],
            'ditolak'    => ['Ditolak',         'danger'],
            'selesai'    => ['Selesai',         'dark'],
        ];
        return $map[$s] ?? [ucfirst($s), 'secondary'];
    }
}
