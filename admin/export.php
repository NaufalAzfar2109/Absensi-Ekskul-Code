<?php
declare(strict_types=1);

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/functions.php';

if (!is_admin()) {
    http_response_code(403);
    exit('Akses ditolak.');
}

$pdo = db();

$rows = $pdo->query(
    'SELECT nama, kelas, kategori, tanggal, waktu
     FROM absensi
     ORDER BY tanggal ASC, waktu ASC'
)->fetchAll(PDO::FETCH_ASSOC);

function csv_safe(string $value): string
{
    return preg_match('/^[=+\-@\t\r]/', $value)
        ? "'" . $value
        : $value;
}

while (ob_get_level() > 0) {
    ob_end_clean();
}

$filename = 'Riwayat Absensi ' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');

fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, [
    'No',
    'Nama',
    'Kelas',
    'Kategori',
    'Tanggal',
    'Waktu'
], ',', '"', '');

foreach ($rows as $i => $row) {
    fputcsv($out, [
        $i + 1,
        csv_safe((string) $row['nama']),
        csv_safe((string) $row['kelas']),
        csv_safe((string) $row['kategori']),
        $row['tanggal'],
        $row['waktu']
    ], ',', '"', '');
}

fclose($out);
exit;
