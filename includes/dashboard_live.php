<?php /* Bagian dashboard yang diperbarui otomatis. Memakai variabel dari admin/dashboard.php */ ?>

<section class="card">
    <h2>Statistik Kehadiran</h2>

    <div class="statistik-grid">
        <?php
        $ikon = [
            'Web' => '🌐',
            'Desktop' => '🖥️',
            'Robotik' => '🤖'
        ];
        ?>

        <?php foreach (KATEGORI as $k): ?>
            <div class="statistik-item">
                <small class="muted">
                    <?= $ikon[$k] ?? '' ?> <?= h($k) ?>
                </small>

                <h1><?= $statistik[$k]['hadir'] ?? 0 ?></h1>

                <small class="muted">
                    Hadir dari <?= $statistik[$k]['anggota'] ?? 0 ?> anggota
                </small>
            </div>
        <?php endforeach; ?>
    </div>
</section>  

<section class="card">
    <h2>Status kehadiran anggota &middot; <?= h(tgl_tampil($tanggal)) ?></h2>
    <div class="tabs tabs-inline" role="tablist">
        <?php foreach (KATEGORI as $k): ?>
            <a role="tab"
                class="tab <?= $k === $kategori ? 'active' : '' ?>"
                href="<?= h(url_dash(['kategori' => $k], $base)) ?>">

                <?php
                $label = match ($k) {
                    'Web' => '🌐 Web',
                    'Desktop' => '🖥️ Desktop',
                    'Robotik' => '🤖 Robotik',
                    default => $k,
                };
                ?>

                <?= $label ?>
                <span class="count"><?= count($data[$k]) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="toolbar toolbar-actions">
        <p class="total">
            <?= h($kategori) ?>:
            <strong><?= count($rows) ?> absensi</strong>
            pada <?= h(tgl_tampil($tanggal)) ?>
        </p>
    </div>


    <div class="table-wrap-absensi">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Kelas</th>
                    <th>Tanggal</th>
                    <th>Waktu</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows): ?>
                    <tr>
                        <td colspan="5" class="empty">Belum ada absensi <?= h($kategori) ?> untuk filter ini.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($rows as $i => $r): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= h($r['nama']) ?></td>
                        <td><?= h($r['kelas']) ?></td>
                        <td><?= h(tgl_tampil($r['tanggal'])) ?></td>
                        <td><?= h($r['waktu']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>