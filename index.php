<?php

declare(strict_types=1);
require __DIR__ . '/config/database.php';
require __DIR__ . '/includes/functions.php';

$flash = flash_get();
$kategori = $_GET['kategori'] ?? 'Web';
if (!empty($flash['extra']['kategori'])) $kategori = $flash['extra']['kategori'];
if (!is_string($kategori) || !in_array($kategori, KATEGORI, true)) $kategori = 'Web';
$oldNama  = $flash['extra']['nama']  ?? '';
$oldKelas = $flash['extra']['kelas'] ?? '';
$now = new DateTime('now');

$ikon = ['Web' => '🌐', 'Desktop' => '🖥️', 'Robotik' => '🤖'];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Absensi Ekskul CODE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>">
    <link rel="shortcut icon" href="asset/CODENEMA.png" type="image/png">
</head>

<body class="public">

    <main class="shell">
        <section class="card attendance-card">

            <header class="attendance-header">
                <img class="logo" src="asset/CODENEMA.png" alt="Logo CODENEMA" width="112" height="112">
                <h1>Absensi Ekskul CODE <span>Tahun Ajaran 2026/2027</span></h1>
                <p class="sub">Pastikan data diri sudah sesuai sebelum melakukan absensi.</p>
                <p class="clock" id="clock"
                    data-server-ms="<?= $now->getTimestamp() * 1000 ?>">
                    <span id="clock-date"><?= h(tgl_indo($now)) ?></span>
                    <span style="gap: 6px;"><span id="clock-time"><?= h($now->format('H:i:s')) ?></span> WIB</span>
                </p>
            </header>

            <div class="body">
                <div class="tabs" role="tablist" aria-label="Kategori pembelajaran">
                    <?php foreach ($ikon as $nama => $emoji): ?>
                        <button type="button" role="tab"
                            class="tab <?= $kategori === $nama ? 'active' : '' ?>"
                            data-kategori="<?= h($nama) ?>"
                            aria-selected="<?= $kategori === $nama ? 'true' : 'false' ?>">
                            <span aria-hidden="true"><?= $emoji ?></span>
                            <?= h($nama) ?>
                        </button>
                    <?php endforeach; ?>
                </div>

                <div id="notif"
                    class="notif <?= $flash ? ($flash['type'] === 'success' ? 'success' : 'error') : 'hidden' ?>"
                    role="status"
                    aria-live="polite"><?= $flash ? h($flash['msg']) : '' ?></div>

                <form id="absen-form" method="post" action="absensi.php" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="kategori" id="kategori" value="<?= h($kategori) ?>">

                    <label for="nama">Nama lengkap</label>
                    <input type="text" id="nama" name="nama" maxlength="100"
                        placeholder="Masukkan nama lengkap" autocomplete="off"
                        value="<?= h($oldNama) ?>" required>

                    <label for="kelas">Kelas</label>
                    <select id="kelas" name="kelas" required>
                        <option value="" disabled <?= empty($oldKelas) ? 'selected' : '' ?>>Pilih kelas</option>
                        <?php foreach (['10 RPL 1', '10 RPL 2'] as $kelas): ?>
                            <option value="<?= h($kelas) ?>" <?= $oldKelas === $kelas ? 'selected' : '' ?>><?= h($kelas) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <p class="kategori-info">
                        Kategori absensi: <strong id="kategori-label"><?= h($kategori) ?></strong>
                    </p>

                    <button type="submit" class="btn btn-primary btn-block" id="btn-absen">Absen sekarang</button>
                </form>
            </div>

            <p class="attendance-footer">&lt;/&gt; Community of Development Elite</p>
        </section>
    </main>

    <script src="js/script.js?v=<?= filemtime(__DIR__ . '/js/script.js') ?>"></script>
</body>

</html>