<?php
declare(strict_types=1);

const KATEGORI = ['Web', 'Desktop', 'Robotik'];

function h(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/** Hapus karakter kontrol & spasi berlebihan (awal, akhir, ganda di tengah). */
function clean_text(string $s): string
{
    $s = preg_replace('/[\p{Cc}\p{Cf}]/u', ' ', $s) ?? '';
    $s = preg_replace('/\s+/u', ' ', $s) ?? '';
    return trim($s);
}

/** Normalisasi untuk pencocokan: spasi rapi + huruf kecil. */
function norm(string $s): string
{
    return mb_strtolower(clean_text($s), 'UTF-8');
}

const HARI_ID  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const BULAN_ID = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
                  'Agustus', 'September', 'Oktober', 'November', 'Desember'];

/** Format tampilan: "Minggu 11 Oktober 2026". */
function tgl_indo(DateTimeInterface $d): string
{
    return HARI_ID[(int)$d->format('w')] . ' ' . (int)$d->format('j') . ' '
         . BULAN_ID[(int)$d->format('n')] . ' ' . $d->format('Y');
}

/** Ubah 'YYYY-MM-DD' (database) menjadi format tampilan. */
function tgl_tampil(string $ymd): string
{
    $d = DateTime::createFromFormat('Y-m-d', $ymd);
    return $d ? tgl_indo($d) : $ymd;
}

function valid_date(?string $s): bool
{
    if ($s === null || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) return false;
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s;
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}
function csrf_valid(): bool
{
    $t = $_POST['csrf'] ?? '';
    return is_string($t) && $t !== '' && hash_equals($_SESSION['csrf'] ?? '', $t);
}

/* ---------- Flash message ---------- */
function flash_set(string $type, string $msg, array $extra = []): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg, 'extra' => $extra];
}
function flash_get(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- Auth admin ---------- */
function is_admin(): bool
{
    return !empty($_SESSION['admin_id']);
}
function require_admin(): void
{
    if (!is_admin()) {
        header('Location: login.php');
        exit;
    }
}

/* ---------- Query absensi (dipakai dashboard & export) ---------- */
function like_escape(string $s): string
{
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $s);
}

function fetch_absensi(string $tanggal, string $kategori, string $kelas = '', string $q = ''): array
{
    $sql = 'SELECT id, nama, kelas, kategori, tanggal, waktu FROM absensi WHERE tanggal = ? AND kategori = ?';
    $params = [$tanggal, $kategori];
    if ($kelas !== '') {
        $sql .= ' AND kelas_norm = ?';
        $params[] = norm($kelas);
    }
    if ($q !== '') {
        $sql .= ' AND nama LIKE ?';
        $params[] = '%' . like_escape($q) . '%';
    }
    $sql .= ' ORDER BY waktu ASC, id ASC';
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

/** Baca & bersihkan filter dari $_GET: [tanggal, kategori, kelas, q]. */
function read_filters(): array
{
    $tanggal = $_GET['tanggal'] ?? '';
    if (!is_string($tanggal) || !valid_date($tanggal)) $tanggal = date('Y-m-d');
    $kategori = $_GET['kategori'] ?? 'Web';
    if (!is_string($kategori) || !in_array($kategori, KATEGORI, true)) $kategori = 'Web';
    $kelas = clean_text(is_string($_GET['kelas'] ?? null) ? $_GET['kelas'] : '');
    $q = clean_text(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
    return [$tanggal, $kategori, $kelas, $q];
}
