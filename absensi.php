<?php
declare(strict_types=1);
require __DIR__ . '/config/database.php';
require __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$kategoriRaw = $_POST['kategori'] ?? '';
$kategori = (is_string($kategoriRaw) && in_array($kategoriRaw, KATEGORI, true)) ? $kategoriRaw : 'Web';
$nama  = clean_text(is_string($_POST['nama'] ?? null) ? $_POST['nama'] : '');
$kelas = clean_text(is_string($_POST['kelas'] ?? null) ? $_POST['kelas'] : '');

function respond(bool $ok, string $msg, string $kategori, string $nama = '', string $kelas = ''): never
{
    if (is_ajax()) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => $ok, 'message' => $msg, 'kategori' => $kategori], JSON_UNESCAPED_UNICODE);
    } else {
        flash_set($ok ? 'success' : 'error', $msg, $ok ? ['kategori' => $kategori] : ['kategori' => $kategori, 'nama' => $nama, 'kelas' => $kelas]);
        header('Location: index.php');
    }
    exit;
}

// Validasi
if (!csrf_valid()) {
    respond(false, 'Sesi sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.', $kategori, $nama, $kelas);
}
if (!is_string($kategoriRaw) || !in_array($kategoriRaw, KATEGORI, true)) {
    respond(false, 'Kategori tidak valid. Pilih Web, Desktop, atau Robotik.', $kategori, $nama, $kelas);
}
if ($nama === '' || $kelas === '') {
    respond(false, 'Nama dan kelas wajib diisi.', $kategori, $nama, $kelas);
}
if (mb_strlen($nama, 'UTF-8') > 100) {
    respond(false, 'Nama maksimal 100 karakter.', $kategori, $nama, $kelas);
}

$namaNorm  = norm($nama);
$kelasNorm = norm($kelas);
$dupMsg = "Anda sudah melakukan absensi {$kategori} hari ini.";

// Waktu dari server (Asia/Jakarta)
$now = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
$tanggal = $now->format('Y-m-d');
$waktu   = $now->format('H:i:s');

$pdo = db();

// Cek duplikasi di PHP

$cek = $pdo->prepare('
    SELECT 1
    FROM absensi
    WHERE nama_norm = ?
      AND tanggal = ?
    LIMIT 1
');

$cek->execute([$namaNorm, $tanggal]);

if ($cek->fetchColumn()) {
    $dupMsg = 'Kamu sudah melakukan absensi Web hari ini..';
    respond(false, $dupMsg, $kategori, $nama, $kelas);
}


// Simpan sebagai catatan baru. UNIQUE KEY di database menahan permintaan bersamaan.
try {
    $ins = $pdo->prepare('INSERT INTO absensi (nama, kelas, kategori, tanggal, waktu, nama_norm, kelas_norm) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $ins->execute([$nama, $kelas, $kategori, $tanggal, $waktu, $namaNorm, $kelasNorm]);
} catch (PDOException $e) {
    if ((int)($e->errorInfo[1] ?? 0) === 1062) {
        respond(false, $dupMsg, $kategori, $nama, $kelas);
    }
    throw $e;
}

// Daftarkan otomatis ke daftar anggota bila belum ada (tidak menggagalkan absensi bila error)
try {
    $ada = $pdo->prepare('SELECT 1 FROM anggota WHERE nama = ? AND kelas = ? LIMIT 1');
    $ada->execute([$nama, $kelas]);
    if (!$ada->fetchColumn()) {
        $pdo->prepare('INSERT INTO anggota (nama, kelas) VALUES (?, ?)')->execute([$nama, $kelas]);
    }
} catch (Throwable $e) {
    error_log('[absensi-code] auto-anggota: ' . $e->getMessage());
}

respond(true, "Absensi {$kategori} berhasil dicatat untuk {$nama} ({$kelas}) pada " . tgl_indo($now) . ' pukul ' . $waktu . ' WIB.', $kategori);
