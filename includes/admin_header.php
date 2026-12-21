<?php /* Variabel: $pageTitle, $active */ ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($pageTitle) ?> - Ekskul CODE</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
<link rel="shortcut icon" href="../asset/CODENEMA.png" type="image/x-icon">
</head>
<body class="admin">
<header class="topbar">
  <div class="topbar-inner">
      <a class="brand" href="dashboard.php">
        <img src="../asset/CODENEMA.png" alt="Logo C.O.D.E" class="brand-logo">
        <span class="brand-name">C.O.D.E </span>
        <span class="brand-role">Admin</span>
      </a>
      <nav class="nav">
        <a href="dashboard.php" class="<?= $active === 'dashboard' ? 'on' : '' ?>">Dashboard</a>
        <a href="anggota.php" class="<?= $active === 'anggota' ? 'on' : '' ?>">Anggota</a>
        <a href="../index.php" target="_blank" rel="noopener">Form absensi</a>
      </nav>
      <form method="post" action="logout.php" class="logout-form">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-ghost btn-sm">Keluar</button>
      </form>
  </div>
</header>
<main class="container">
