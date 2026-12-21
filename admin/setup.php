<?php
declare(strict_types=1);
/*
 * Pembuatan akun admin pertama (satu kali).
 * Halaman ini hanya berfungsi selama tabel `admin` masih kosong.
 * Setelah akun dibuat, HAPUS file ini dari server.
 */
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/functions.php';

$pdo = db();
$adaAdmin = (int)$pdo->query('SELECT COUNT(*) FROM admin')->fetchColumn() > 0;
$error = '';
$done = false;
$username = '';

if (!$adaAdmin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean_text(is_string($_POST['username'] ?? null) ? $_POST['username'] : '');
    $p1 = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $p2 = is_string($_POST['password2'] ?? null) ? $_POST['password2'] : '';

    if (!csrf_valid()) {
        $error = 'Sesi sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $username)) {
        $error = 'Username 3-50 karakter: huruf, angka, titik, atau garis bawah.';
    } elseif (strlen($p1) < 8) {
        $error = 'Password minimal 8 karakter.';
    } elseif ($p1 !== $p2) {
        $error = 'Konfirmasi password tidak sama.';
    } else {
        $st = $pdo->prepare('INSERT INTO admin (username, password) VALUES (?, ?)');
        $st->execute([$username, password_hash($p1, PASSWORD_DEFAULT)]);
        $done = true;
        $adaAdmin = true;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Setup Admin - Ekskul CODE</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
</head>
<body class="public">
<main class="shell narrow">
  <section class="card">
    <p class="chip">&lt;/&gt; Ekskul CODE</p>
    <h1 class="h-md">Buat akun admin pertama</h1>
    <?php if ($done): ?>
      <div class="notif success">Akun admin berhasil dibuat. Hapus file <strong>admin/setup.php</strong> dari server, lalu <a href="login.php">login di sini</a>.</div>
    <?php elseif ($adaAdmin): ?>
      <div class="notif info">Akun admin sudah ada, jadi halaman ini dinonaktifkan. Hapus file <strong>admin/setup.php</strong> dari server. <a href="login.php">Ke halaman login</a>.</div>
    <?php else: ?>
      <?php if ($error): ?><div class="notif error"><?= h($error) ?></div><?php endif; ?>
      <form method="post" action="setup.php" novalidate>
        <?= csrf_field() ?>
        <label for="username">Username</label>
        <input type="text" id="username" name="username" value="<?= h($username) ?>" autocomplete="off" required>
        <label for="password">Password (minimal 8 karakter)</label>
        <input type="password" id="password" name="password" autocomplete="new-password" required>
        <label for="password2">Ulangi password</label>
        <input type="password" id="password2" name="password2" autocomplete="new-password" required>
        <button type="submit" class="btn btn-primary btn-block">Buat akun admin</button>
      </form>
    <?php endif; ?>
  </section>
</main>
</body>
</html>
