<?php
declare(strict_types=1);

// ====== PENGATURAN KONEKSI (sesuaikan bila perlu) ======
// const DB_HOST = 'sql313.infinityfree.com';
// const DB_NAME = 'if0_43189134_database';
// const DB_USER = 'if0_43189134';
// const DB_PASS = '0HGZvXMqqbCwLp7';
const DB_HOST = '127.0.0.1';
const DB_NAME = 'absensi_code';
const DB_USER = 'root';
const DB_PASS = '';
// =======================================================

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function is_ajax(): bool
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
}

// Tangani semua error yang tidak tertangkap dengan pesan yang aman.
set_exception_handler(function (Throwable $e): void {
    error_log('[absensi-code] ' . $e->getMessage());
    if (!headers_sent()) {
        http_response_code(500);
    }
    $pesan = 'Terjadi kesalahan pada server. Pastikan MySQL aktif dan database sudah diimpor.';
    if (is_ajax()) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => false, 'message' => $pesan]);
    } else {
        echo '<!DOCTYPE html><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
           . '<body style="font-family:sans-serif;padding:2rem;color:#0b2a5b"><h2>Terjadi kesalahan</h2><p>'
           . htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') . '</p></body>';
    }
    exit;
});

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }
    return $pdo;
}
