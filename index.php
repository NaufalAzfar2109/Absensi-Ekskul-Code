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
    <link rel="shortcut icon" href="asset/CODENEMA.png" type="image/x-icon">
</head>

<body class="public">

    <main class="shell">
        <section class="card attendance-card">

            <header class="attendance-header">
                <p class="chip">&lt;/&gt; Ekskul CODE</p>

                <h1>ABSENSI EKSKUL CODE <br> TAHUN 2027</h1>

                <p class="sub">
                    Silakan isi data diri dan pilih kategori pembelajaran hari ini.
                </p>

                <p class="clock" id="clock"
                    data-server-ms="<?= $now->getTimestamp() * 1000 ?>">
                    <span id="clock-date"><?= h(tgl_indo($now)) ?></span>
                    <span id="clock-time"><?= h($now->format('H:i:s')) ?></span>
                    WIB
                </p>
            </header>

            <div class="attendance-divider"></div>

            <div class="tabs" role="tablist"
                aria-label="Kategori pembelajaran">

                <button type="button" role="tab"
                    class="tab <?= $kategori === 'Web' ? 'active' : '' ?>"
                    data-kategori="Web"
                    aria-selected="<?= $kategori === 'Web' ? 'true' : 'false' ?>">
                    🌐 Web
                </button>

                <button type="button" role="tab"
                    class="tab <?= $kategori === 'Desktop' ? 'active' : '' ?>"
                    data-kategori="Desktop"
                    aria-selected="<?= $kategori === 'Desktop' ? 'true' : 'false' ?>">
                    🖥️ Desktop
                </button>
                
                <button type="button" role="tab"
                    class="tab <?= $kategori === 'Robotik' ? 'active' : '' ?>"
                    data-kategori="Robotik"
                    aria-selected="<?= $kategori === 'Robotik' ? 'true' : 'false' ?>">
                    🤖 Robotik
                </button>

            </div>

            <div id="notif"
                class="notif <?= $flash ? ($flash['type'] === 'success' ? 'success' : 'error') : 'hidden' ?>"
                role="status"
                aria-live="polite"><?= $flash ? h($flash['msg']) : '' ?></div>

            <form id="absen-form" method="post"
                action="absensi.php" novalidate>

                <?= csrf_field() ?>

                <input type="hidden" name="kategori" id="kategori"
                    value="<?= h($kategori) ?>">

                <label for="nama">Nama Lengkap</label>
                <input type="text" id="nama" name="nama"
                    maxlength="100"
                    placeholder="Masukkan nama lengkap"
                    autocomplete="off"
                    value="<?= h($oldNama) ?>" required>

                <label for="kelas">Kelas</label>
                <select id="kelas" name="kelas" required>
                    <option value="" disabled
                        <?= empty($oldKelas) ? 'selected' : '' ?>>
                        Pilih kelas
                    </option>

                    <option value="10 RPL 1"
                        <?= $oldKelas === '10 RPL 1' ? 'selected' : '' ?>>
                        10 RPL 1
                    </option>

                    <option value="10 RPL 2"
                        <?= $oldKelas === '10 RPL 2' ? 'selected' : '' ?>>
                        10 RPL 2
                    </option>
                </select>

                <p class="kategori-info">
                    Kategori absensi:
                    <strong id="kategori-label"><?= h($kategori) ?></strong>
                </p>

                <button type="submit"
                    class="btn btn-primary btn-block"
                    id="btn-absen">
                    ABSEN SEKARANG
                </button>

            </form>

            <p class="attendance-footer">
                &lt;/&gt; Community of Development Elite
            </p>

        </section>
    </main>

    <script src="js/script.js?v=<?= filemtime(__DIR__ . '/js/script.js') ?>"></script>
</body>

</html>