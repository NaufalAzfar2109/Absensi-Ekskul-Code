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
        "SELECT
            a.nama,
            a.kelas,
            (
                SELECT x.kategori
                FROM absensi x
                WHERE x.nama_norm = LOWER(TRIM(a.nama))
                AND x.kelas_norm = LOWER(TRIM(a.kelas))
                ORDER BY x.tanggal DESC, x.waktu DESC, x.id DESC
                LIMIT 1
            ) AS kategori,
            (
                SELECT x.tanggal
                FROM absensi x
                WHERE x.nama_norm = LOWER(TRIM(a.nama))
                AND x.kelas_norm = LOWER(TRIM(a.kelas))
                ORDER BY x.tanggal DESC, x.waktu DESC, x.id DESC
                LIMIT 1
            ) AS tanggal,
            (
                SELECT x.waktu
                FROM absensi x
                WHERE x.nama_norm = LOWER(TRIM(a.nama))
                AND x.kelas_norm = LOWER(TRIM(a.kelas))
                ORDER BY x.tanggal DESC, x.waktu DESC, x.id DESC
                LIMIT 1
            ) AS waktu,
            (
                SELECT COUNT(*)
                FROM absensi x
                WHERE x.nama_norm = LOWER(TRIM(a.nama))
                AND x.kelas_norm = LOWER(TRIM(a.kelas))
            ) AS hadir
        FROM anggota a
        ORDER BY a.kelas, a.nama"
    )->fetchAll(PDO::FETCH_ASSOC);

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    $filename = 'Data Anggota ' . date('Y-m-d') . '.xls';

    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store');

    function excel_text($value): string
    {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }

    echo "\xEF\xBB\xBF";
    ?>
    <html>
    <head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: Arial, sans-serif;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        th, td {
            border: 1px solid #333333;
            padding: 8px;
            text-align: left;
        }

        th {
            background-color: #1e3a8a;
            color: #ffffff;
            font-weight: bold;
            text-align: center;
        }

        .judul {
            font-size: 16px;
            font-weight: bold;
            background-color: #dbeafe;
            text-align: center;
        }
    </style>
    </head>
    <body>

    <table>
        <tr>
            <td class="judul" colspan="7">
                DATA ANGGOTA
            </td>
        </tr>
        <tr>
            <td colspan="7">
                Tanggal Export: <?= date('d-m-Y') ?>
            </td>
        </tr>
        <tr>
            <th>No</th>
            <th>Nama</th>
            <th>Kelas</th>
            <th>Kategori</th>
            <th>Hadir</th>
            <th>Tanggal</th>
            <th>Waktu</th>
        </tr>

        <?php foreach ($rows as $i => $r): ?>
            <tr>
                <td align="center"><?= $i + 1 ?></td>
                <td><?= excel_text($r['nama']) ?></td>
                <td align="center"><?= excel_text($r['kelas']) ?></td>
                <td align="center"><?= excel_text($r['kategori']) ?></td>
                <td align="center"><?= (int) $r['hadir'] ?></td>
                <td align="center"><?= excel_text($r['tanggal']) ?></td>
                <td align="center"><?= excel_text($r['waktu']) ?></td>
            </tr>
        <?php endforeach; ?>

        <?php if (!$rows): ?>
            <tr>
                <td colspan="3">Belum ada data anggota.</td>
            </tr>
        <?php endif; ?>
    </table>

    </body>
    </html>
