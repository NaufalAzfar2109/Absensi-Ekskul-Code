<?php
declare(strict_types=1);
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/functions.php';

if (is_admin()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean_text(is_string($_POST['username'] ?? null) ? $_POST['username'] : '');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (!csrf_valid()) {
        $error = 'Sesi sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $st = db()->prepare('SELECT id, username, password FROM admin WHERE username = ? LIMIT 1');
        $st->execute([$username]);
        $row = $st->fetch();
        if ($row && password_verify($password, $row['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$row['id'];
            $_SESSION['admin_username'] = $row['username'];
            header('Location: dashboard.php');
            exit;
        }
        usleep(400000); // memperlambat tebakan password
        $error = 'Username atau password salah.';
    }
}
$adaAdmin = (int)db()->query('SELECT COUNT(*) FROM admin')->fetchColumn() > 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login Admin - Ekskul CODE</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
<link rel="shortcut icon" href="../asset/CODENEMA.png" type="image/x-icon">
</head>
<body class="public">
<main class="shell narrow">
  <section class="card">
    <p class="chip">&lt;/&gt; Ekskul CODE</p>
    <h1 class="h-md">Login Admin</h1>
    <?php if ($error): ?><div class="notif error"><?= h($error) ?></div><?php endif; ?>
    <?php if (!$adaAdmin): ?><div class="notif info">Belum ada akun admin. Buat akun pertama di <a href="setup.php">halaman setup</a>.</div><?php endif; ?>
    <form method="post" action="login.php" novalidate>
      <?= csrf_field() ?>
      <label for="username">Username</label>
      <input type="text" id="username" name="username" autocomplete="username" value="<?= h($username) ?>" required>
      <label for="password">Password</label>
      <input type="password" id="password" name="password" autocomplete="current-password" required>
      <button type="submit" class="btn btn-primary btn-block">Login</button>
      <p class="foot"><a href="../index.php">Kembali ke form absensi</a></p>
    </form>
  </section>
</main>
</body>
</html>
