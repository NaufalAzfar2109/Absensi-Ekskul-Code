<?php
declare(strict_types=1);
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/functions.php';
require_admin();

[$tanggal, $kategori, $kelas, $q] = read_filters();
$hariIni = date('Y-m-d');
$pdo = db();

// Data tabel absensi untuk tab aktif, dan jumlah untuk kedua kategori (sesuai filter)
$data = [];
foreach (KATEGORI as $k) {
    $data[$k] = fetch_absensi($tanggal, $k, $kelas, $q);
}
$rows = $data[$kategori];

// Statistik total kehadiran berdasarkan kategori
$statistik = [];

foreach (KATEGORI as $k) {
    // Total seluruh catatan kehadiran
    $st = $pdo->prepare("
        SELECT COUNT(*)
        FROM absensi
        WHERE kategori = ?
    ");
    $st->execute([$k]);
    $totalHadir = (int) $st->fetchColumn();

    // Total anggota unik pada kategori tersebut
    $st = $pdo->prepare("
        SELECT COUNT(DISTINCT CONCAT(nama_norm, '|', kelas_norm))
        FROM absensi
        WHERE kategori = ?
    ");
    $st->execute([$k]);
    $totalAnggota = (int) $st->fetchColumn();

    $statistik[$k] = [
        'hadir' => $totalHadir,
        'anggota' => $totalAnggota
    ];
}

// Pilihan kelas untuk filter
$kelasList = $pdo->query('SELECT kelas FROM absensi UNION SELECT kelas FROM anggota ORDER BY kelas')->fetchAll(PDO::FETCH_COLUMN);

// Daftar status = anggota terdaftar + siapa pun yang absen pada tanggal terpilih (otomatis, tanpa perlu ditambah manual)
$people = [];
foreach ($pdo->query('SELECT nama, kelas FROM anggota')->fetchAll() as $a) {
    $people[norm($a['nama']) . '|' . norm($a['kelas'])] = ['nama' => $a['nama'], 'kelas' => $a['kelas']];
}
$st = $pdo->prepare('SELECT MIN(nama) AS nama, MIN(kelas) AS kelas, kategori, nama_norm, kelas_norm FROM absensi WHERE tanggal = ? GROUP BY kategori, nama_norm, kelas_norm');
$st->execute([$tanggal]);
$hadir = [];
foreach ($st->fetchAll() as $r) {
    $key = $r['nama_norm'] . '|' . $r['kelas_norm'];
    $hadir[$r['kategori'] . '|' . $key] = true;
    if (!isset($people[$key])) {
        $people[$key] = ['nama' => $r['nama'], 'kelas' => $r['kelas']];
    }
}

$status = array_values(array_filter($people, function ($a) use ($kelas, $q) {
    if ($kelas !== '' && norm($a['kelas']) !== norm($kelas)) return false;
    if ($q !== '' && mb_stripos($a['nama'], $q, 0, 'UTF-8') === false) return false;
    return true;
}));
usort($status, function ($x, $y) {
    return [norm($x['kelas']), norm($x['nama'])] <=> [norm($y['kelas']), norm($y['nama'])];
});

function url_dash(array $o, array $base): string
{
    return 'dashboard.php?' . http_build_query(array_merge($base, $o));
}
$base = ['tanggal' => $tanggal, 'kategori' => $kategori];
$exportUrl = 'export.php?' . http_build_query($base);

// Mode parsial: dipanggil JavaScript tiap beberapa detik agar data baru muncul tanpa reload
if (($_GET['partial'] ?? '') === '1') {
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    echo '<!--live-->';
    require __DIR__ . '/../includes/dashboard_live.php';
    exit;
}

$pageTitle = 'Absensi Hari Ini';
$active = 'dashboard';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="page-head">
  <div>
    <h1>ABSENSI HARI INI</h1>
    <p class="muted">Hari ini: <strong><?= h(tgl_tampil($hariIni)) ?></strong> (Asia/Jakarta) &middot; <span id="live-status" class="live-status">Memperbarui otomatis...</span>
      <?php if ($tanggal !== $hariIni): ?> &middot; Menampilkan tanggal <strong><?= h(tgl_tampil($tanggal)) ?></strong><?php endif; ?></p>
  </div>
</div>

<div id="live"><?php require __DIR__ . '/../includes/dashboard_live.php'; ?></div>
<script>
(function () {
    const live = document.getElementById('live');
    const status = document.getElementById('live-status');

    if (!live) return;

    let sedangMemuat = false;
    let timer = null;

    function refreshIcons() {
        if (window.lucide) {
            window.lucide.createIcons();
        }
    }

    async function perbaruiDashboard() {
        if (sedangMemuat || document.hidden) return;

        sedangMemuat = true;

        try {
            // Pertahankan filter tanggal, kategori, kelas, dan pencarian.
            const url = new URL(window.location.href);
            url.searchParams.set('partial', '1');
            url.searchParams.set('_', Date.now().toString());

            const response = await fetch(url.toString(), {
                method: 'GET',
                cache: 'no-store',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }

            const html = await response.text();
            const penanda = '<!--live-->';
            const posisi = html.indexOf(penanda);

            if (posisi === -1) {
                throw new Error(
                    'Respons parsial tidak ditemukan. Periksa dashboard.php.'
                );
            }

            // Ambil hanya isi dashboard_live.php dari respons server.
            live.innerHTML = html.slice(posisi + penanda.length);

            refreshIcons();

            if (status) {
                status.textContent =
                    'Diperbarui otomatis ' +
                    new Date().toLocaleTimeString('id-ID', {
                        timeZone: 'Asia/Jakarta'
                    });
                status.classList.remove('error');
            }
        } catch (error) {
            console.error('Gagal memperbarui dashboard:', error);

            if (status) {
                status.textContent = 'Gagal memperbarui · Mencoba kembali…';
                status.classList.add('error');
            }
        } finally {
            sedangMemuat = false;
        }
    }

    function mulaiPolling() {
        if (timer !== null) {
            clearInterval(timer);
        }

        // Periksa data baru setiap 5 detik.
        timer = setInterval(perbaruiDashboard, 1000);
    }

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            perbaruiDashboard();
        }
    });

    refreshIcons();
    perbaruiDashboard();
    mulaiPolling();
})();
</script>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
