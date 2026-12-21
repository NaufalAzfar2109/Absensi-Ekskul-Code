<?php
declare(strict_types=1);

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/functions.php';

if (!is_admin()) {
    http_response_code(403);
    exit('Akses ditolak.');
}

$pesan = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_FILES['csv']) ||
        $_FILES['csv']['error'] !== UPLOAD_ERR_OK
    ) {
        $error = 'Pilih file CSV yang valid.';

    } elseif ($_FILES['csv']['size'] > 5 * 1024 * 1024) {
        $error = 'Ukuran file maksimal 5 MB.';

    } elseif (
        strtolower(pathinfo($_FILES['csv']['name'], PATHINFO_EXTENSION)) !== 'csv'
    ) {
        $error = 'File harus berformat CSV.';

    } else {

        $file = fopen($_FILES['csv']['tmp_name'], 'r');

        if ($file === false) {
            $error = 'File tidak dapat dibaca.';

        } else {

            $firstLine = fgets($file);
            rewind($file);

            $delimiter = (
                substr_count((string) $firstLine, ';') >
                substr_count((string) $firstLine, ',')
            ) ? ';' : ',';

            $header = fgetcsv($file, 0, $delimiter, '"', '');

            if ($header === false) {
                $error = 'CSV kosong.';

            } else {

                $header = array_map(
                    static fn($v) => strtolower(trim(
                        preg_replace('/^\xEF\xBB\xBF/', '', (string) $v)
                    )),
                    $header
                );

                $required = [
                    'nama',
                    'kelas',
                    'kategori',
                    'tanggal',
                    'waktu'
                ];

                if (array_diff($required, $header)) {
                    $error = 'Header wajib: Nama, Kelas, Kategori, Tanggal, Waktu.';

                } else {

                    $pos = array_flip($header);
                    $pdo = db();

                    $berhasil = 0;
                    $dilewati = 0;

                    try {

                        $pdo->beginTransaction();

                        $cekDuplikat = $pdo->prepare(
                            'SELECT id FROM absensi
                            WHERE nama_norm = ?
                            AND kelas_norm = ?
                            AND kategori = ?
                            AND tanggal = ?
                            AND waktu = ?
                            LIMIT 1'
                        );

                        $insert = $pdo->prepare(
                            'INSERT INTO absensi
                            (
                                nama,
                                kelas,
                                kategori,
                                tanggal,
                                waktu,
                                nama_norm,
                                kelas_norm
                            )
                            VALUES (?, ?, ?, ?, ?, ?, ?)'
                        );

                        while (($row = fgetcsv(
                            $file, 0, $delimiter, '"', ''
                        )) !== false) {

                            if (count($row) !== count($header)) {
                                $dilewati++;
                                continue;
                            }

                            $nama = trim((string) $row[$pos['nama']]);
                            $kelas = trim((string) $row[$pos['kelas']]);
                            $kategori = trim((string) $row[$pos['kategori']]);
                            $tanggal = trim((string) $row[$pos['tanggal']]);
                            $waktu = trim((string) $row[$pos['waktu']]);

                            if (
                                $nama === '' ||
                                $kelas === '' ||
                                $kategori === '' ||
                                !in_array($kategori, ['Web', 'Desktop', 'Robotik'], true)
                            ) {
                                $dilewati++;
                                continue;
                            }

                            $date = DateTime::createFromFormat('!Y-m-d', $tanggal);

                            if (
                                !$date ||
                                $date->format('Y-m-d') !== $tanggal
                            ) {
                                $dilewati++;
                                continue;
                            }

                            if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $waktu)) {
                                $dilewati++;
                                continue;
                            }

                            if (strlen($waktu) === 5) {
                                $waktu .= ':00';
                            }

                            $time = DateTime::createFromFormat('!H:i:s', $waktu);

                            if (
                                !$time ||
                                $time->format('H:i:s') !== $waktu
                            ) {
                                $dilewati++;
                                continue;
                            }

                            $namaNorm = function_exists('mb_strtolower')
                                ? mb_strtolower($nama, 'UTF-8')
                                : strtolower($nama);

                            $kelasNorm = function_exists('mb_strtolower')
                                ? mb_strtolower($kelas, 'UTF-8')
                                : strtolower($kelas);

                            // Periksa duplikasi riwayat.
                            $cekDuplikat->execute([
                                $namaNorm,
                                $kelasNorm,
                                $kategori,
                                $tanggal,
                                $waktu
                            ]);

                            if ($cekDuplikat->fetchColumn()) {
                                $dilewati++;
                                continue;
                            }

                            // Masukkan riwayat tanpa membuat anggota baru.
                            $insert->execute([
                                $nama,
                                $kelas,
                                $kategori,
                                $tanggal,
                                $waktu,
                                $namaNorm,
                                $kelasNorm
                            ]);

                            $berhasil++;
                        }

                        $pdo->commit();

                        $pesan = "Import selesai. Berhasil: $berhasil riwayat; dilewati: $dilewati baris.";

                    } catch (Throwable $e) {

                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }

                        error_log($e->getMessage());

                        $error = 'Import gagal. Periksa struktur tabel absensi.';
                    }
                }
            }

            fclose($file);
        }
    }
}

$pageTitle = 'Import Riwayat Absensi';
$active = 'anggota';

require __DIR__ . '/../includes/admin_header.php';
?>

<div class="page-head">
    <div>
        <h1>IMPORT RIWAYAT ABSENSI</h1>
        <p class="muted">
            Impor riwayat kehadiran dari file CSV.
        </p>
    </div>
</div>

<section class="card">

    <?php if ($pesan !== ''): ?>
        <p class="import-success"><?= h($pesan) ?></p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p class="import-error"><?= h($error) ?></p>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">

        <div class="field">
            <label for="csv">Pilih file CSV</label>

            <input
                type="file"
                id="csv"
                name="csv"
                accept=".csv,text/csv"
                required
            >
        </div>

        <p class="muted">
            Header wajib: Nama, Kelas, Kategori, Tanggal, Waktu.
            Maksimal 5 MB.
        </p>

        <div class="page-actions">
            <button type="submit" class="btn btn-primary">
                <i data-lucide="upload"></i>
                Import Riwayat
            </button>

            <a href="anggota.php" class="btn btn-ghost">
                <i data-lucide="arrow-left"></i>
                Kembali
            </a>
        </div>

    </form>
</section>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
