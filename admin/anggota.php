<?php

declare(strict_types=1);
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/functions.php';
require_admin();


/* Hapus anggota beserta SEMUA catatan absensinya. Mengembalikan [jumlah anggota, jumlah absensi]. */
function hapus_anggota(PDO $pdo, array $ids): array
{
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT nama, kelas FROM anggota WHERE id IN ($in)");
    $st->execute($ids);
    $orang = $st->fetchAll();
    $nAbsen = 0;
    $pdo->beginTransaction();
    try {
        $del = $pdo->prepare('DELETE FROM absensi WHERE nama_norm = ? AND kelas_norm = ?');
        foreach ($orang as $o) {
            $del->execute([norm($o['nama']), norm($o['kelas'])]);
            $nAbsen += $del->rowCount();
        }
        $d2 = $pdo->prepare("DELETE FROM anggota WHERE id IN ($in)");
        $d2->execute($ids);
        $nAng = $d2->rowCount();
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    return [$nAng, $nAbsen];
}

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = is_string($_POST['aksi'] ?? null) ? $_POST['aksi'] : '';
    $id = filter_var(
        $_POST['id'] ?? null,
        FILTER_VALIDATE_INT
    );

    if ($id === false || $id === null || $id < 1) {
        $id = 0;
    }
    $nama = clean_text(is_string($_POST['nama'] ?? null) ? $_POST['nama'] : '');
    $kelas = clean_text(is_string($_POST['kelas'] ?? null) ? $_POST['kelas'] : '');
    $q = clean_text(is_string($_POST['q'] ?? null) ? $_POST['q'] : '');

    // Tab kategori yang sedang dibuka (dipertahankan setelah aksi).
    // Nama field "kategori_tab" dipisah dari "kategori" (kategori absensi pada form edit).
    $kategoriTab = is_string($_POST['kategori_tab'] ?? null) ? $_POST['kategori_tab'] : '';
    $rq = array_filter([
        'q' => $q,
        'kategori' => in_array($kategoriTab, KATEGORI, true) ? $kategoriTab : '',
    ], static fn($v) => $v !== '');
    $redirect = 'anggota.php' . ($rq ? '?' . http_build_query($rq) : '');

    if (!csrf_valid()) {
        flash_set('error', 'Sesi sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    } elseif ($aksi === 'hapus') {
        if ($id) {
            [$nA, $nB] = hapus_anggota($pdo, [$id]);
            flash_set('success', "Anggota dan seluruh data absensinya dihapus ($nB catatan absensi).");
        }
    } elseif ($aksi === 'hapus_banyak') {
        $ids = [];
        foreach ((array)($_POST['ids'] ?? []) as $v) {
            $n = filter_var($v, FILTER_VALIDATE_INT);
            if ($n) $ids[] = $n;
        }
        $ids = array_values(array_unique($ids));
        if (!$ids) {
            flash_set('error', 'Pilih minimal satu anggota yang akan dihapus.');
        } else {
            [$nA, $nB] = hapus_anggota($pdo, $ids);
            flash_set('success', "$nA anggota dan seluruh data absensinya dihapus ($nB catatan absensi).");
        }
    } elseif ($aksi === 'edit_banyak') {
        $inputAnggota = $_POST['anggota'] ?? [];
        $perubahan = [];
        $errorEdit = '';

        if (!is_array($inputAnggota) || !$inputAnggota) {
            $errorEdit = 'Pilih minimal satu anggota.';
        }

        // Validasi seluruh input terlebih dahulu.
        foreach ($inputAnggota as $key => $data) {
            if ($errorEdit !== '') break;

            $memberId = filter_var($key, FILTER_VALIDATE_INT);

            if (!$memberId || $memberId < 1 || !is_array($data)) {
                $errorEdit = 'Data anggota tidak valid.';
                break;
            }

            $namaBaru = clean_text(
                is_string($data['nama'] ?? null) ? $data['nama'] : ''
            );
            $kelasBaru = clean_text(
                is_string($data['kelas'] ?? null) ? $data['kelas'] : ''
            );
            $tgl = is_string($data['tanggal'] ?? null)
                ? trim($data['tanggal']) : '';
            $wkt = is_string($data['waktu'] ?? null)
                ? trim($data['waktu']) : '';
            $kat = is_string($data['kategori'] ?? null)
                ? $data['kategori'] : '';
            $absIdRaw = $data['absensi_id'] ?? '';

            $absId = ($absIdRaw !== '' && $absIdRaw !== null)
                ? filter_var($absIdRaw, FILTER_VALIDATE_INT)
                : null;

            if ($absId === false || ($absId !== null && $absId < 1)) {
                $errorEdit = 'ID riwayat absensi tidak valid.';
                break;
            }

            if ($namaBaru === '' || $kelasBaru === '') {
                $errorEdit = 'Nama dan kelas semua anggota wajib diisi.';
                break;
            }

            if (
                mb_strlen($namaBaru, 'UTF-8') > 100 ||
                mb_strlen($kelasBaru, 'UTF-8') > 30
            ) {
                $errorEdit = 'Nama maksimal 100 karakter dan kelas maksimal 30 karakter.';
                break;
            }

            if (($tgl === '') !== ($wkt === '')) {
                $errorEdit = 'Tanggal dan waktu harus diisi bersamaan.';
                break;
            }

            if ($tgl !== '') {
                if (
                    !valid_date($tgl) ||
                    !preg_match('/^([01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $wkt)
                ) {
                    $errorEdit = 'Tanggal atau waktu absensi tidak valid.';
                    break;
                }

                if (strlen($wkt) === 5) {
                    $wkt .= ':00';
                }
            }

            if ($kat !== '' && !in_array($kat, KATEGORI, true)) {
                $errorEdit = 'Kategori absensi tidak valid.';
                break;
            }

            $perubahan[(int)$memberId] = [
                'nama' => $namaBaru,
                'kelas' => $kelasBaru,
                'tanggal' => $tgl,
                'waktu' => $wkt,
                'kategori' => $kat,
                'absensi_id' => $absId,
            ];
        }

        if ($errorEdit === '') {
            try {
                $pdo->beginTransaction();

                $ambil = $pdo->prepare(
                    'SELECT nama, kelas FROM anggota WHERE id = ? FOR UPDATE'
                );

                $updateAnggota = $pdo->prepare(
                    'UPDATE anggota SET nama = ?, kelas = ? WHERE id = ?'
                );

                $ambilAbsen = $pdo->prepare(
                    'SELECT id, nama_norm, kelas_norm
                 FROM absensi WHERE id = ? FOR UPDATE'
                );

                $updateRiwayat = $pdo->prepare(
                    'UPDATE absensi
                 SET nama = ?, kelas = ?, nama_norm = ?, kelas_norm = ?
                 WHERE nama_norm = ? AND kelas_norm = ?'
                );

                $updateAbsen = $pdo->prepare(
                    'UPDATE absensi SET tanggal = ?, waktu = ? WHERE id = ?'
                );

                $buatAbsen = $pdo->prepare(
                    'INSERT INTO absensi
                 (nama, kelas, kategori, tanggal, waktu, nama_norm, kelas_norm)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
                );

                foreach ($perubahan as $memberId => $data) {
                    $ambil->execute([$memberId]);
                    $lama = $ambil->fetch(PDO::FETCH_ASSOC);

                    if (!$lama) {
                        throw new RuntimeException(
                            'Anggota tidak ditemukan. Muat ulang halaman.'
                        );
                    }

                    $absId = $data['absensi_id'];

                    // Pastikan catatan yang dipilih benar-benar milik anggota ini.
                    if ($absId !== null) {
                        $ambilAbsen->execute([$absId]);
                        $rec = $ambilAbsen->fetch(PDO::FETCH_ASSOC);

                        if (
                            !$rec ||
                            $rec['nama_norm'] !== norm($lama['nama']) ||
                            $rec['kelas_norm'] !== norm($lama['kelas'])
                        ) {
                            throw new RuntimeException(
                                'Catatan absensi tidak cocok dengan anggota.'
                            );
                        }
                    }

                    $updateAnggota->execute([
                        $data['nama'],
                        $data['kelas'],
                        $memberId
                    ]);

                    // Ubah identitas seluruh riwayat anggota.
                    $updateRiwayat->execute([
                        $data['nama'],
                        $data['kelas'],
                        norm($data['nama']),
                        norm($data['kelas']),
                        norm($lama['nama']),
                        norm($lama['kelas']),
                    ]);

                    if ($data['tanggal'] !== '') {
                        if ($absId !== null) {
                            $updateAbsen->execute([
                                $data['tanggal'],
                                $data['waktu'],
                                $absId
                            ]);
                        } else {
                            if (!in_array($data['kategori'], KATEGORI, true)) {
                                throw new RuntimeException(
                                    'Pilih kategori untuk anggota yang belum pernah absen.'
                                );
                            }

                            $buatAbsen->execute([
                                $data['nama'],
                                $data['kelas'],
                                $data['kategori'],
                                $data['tanggal'],
                                $data['waktu'],
                                norm($data['nama']),
                                norm($data['kelas']),
                            ]);
                        }
                    }
                }

                $pdo->commit();

                flash_set(
                    'success',
                    count($perubahan) . ' anggota berhasil diperbarui.'
                );
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                if (
                    $e instanceof PDOException &&
                    (int)($e->errorInfo[1] ?? 0) === 1062
                ) {
                    flash_set(
                        'error',
                        'Gagal menyimpan karena ada duplikasi identitas atau absensi.'
                    );
                } elseif ($e instanceof RuntimeException) {
                    flash_set('error', $e->getMessage());
                } else {
                    throw $e;
                }
            }
        } else {
            flash_set('error', $errorEdit);
        }
    } elseif ($aksi === 'edit_riwayat') {
        $absensiId = filter_var(
            $_POST['absensi_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $tgl = is_string($_POST['tanggal'] ?? null)
            ? trim($_POST['tanggal'])
            : '';

        $wkt = is_string($_POST['waktu'] ?? null)
            ? trim($_POST['waktu'])
            : '';

        $kat = is_string($_POST['kategori'] ?? null)
            ? $_POST['kategori']
            : '';

        if (!$absensiId || $absensiId < 1) {
            flash_set('error', 'ID riwayat absensi tidak valid.');
        } elseif (
            !valid_date($tgl) ||
            !preg_match('/^([01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $wkt) ||
            !in_array($kat, KATEGORI, true)
        ) {
            flash_set('error', 'Tanggal, waktu, atau kategori tidak valid.');
        } else {
            if (strlen($wkt) === 5) {
                $wkt .= ':00';
            }

            try {
                $st = $pdo->prepare(
                    'UPDATE absensi
                 SET tanggal = ?, waktu = ?, kategori = ?
                 WHERE id = ?'
                );

                $st->execute([$tgl, $wkt, $kat, $absensiId]);

                if ($st->rowCount() > 0) {
                    flash_set('success', 'Riwayat absensi berhasil diperbarui.');
                } else {
                    $cek = $pdo->prepare(
                        'SELECT id FROM absensi WHERE id = ?'
                    );
                    $cek->execute([$absensiId]);
                    $ada = (bool) $cek->fetchColumn();

                    flash_set(
                        $ada ? 'success' : 'error',
                        $ada
                            ? 'Data riwayat tidak mengalami perubahan.'
                            : 'Riwayat absensi tidak ditemukan.'
                    );
                }
            } catch (PDOException $e) {
                if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                    flash_set(
                        'error',
                        'Riwayat tidak dapat dipindahkan karena data absensi tersebut sudah ada.'
                    );
                } else {
                    throw $e;
                }
            }
        }
    } elseif ($aksi === 'hapus_riwayat') {
        $absensiId = filter_var(
            $_POST['absensi_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$absensiId || $absensiId < 1) {
            flash_set('error', 'ID riwayat absensi tidak valid.');
        } else {
            $st = $pdo->prepare(
                'DELETE FROM absensi WHERE id = ?'
            );
            $st->execute([$absensiId]);

            if ($st->rowCount() > 0) {
                flash_set('success', 'Riwayat absensi berhasil dihapus.');
            } else {
                flash_set('error', 'Riwayat absensi tidak ditemukan.');
            }
        }
    } elseif ($aksi === 'sinkron') {
        $st = $pdo->prepare('INSERT INTO anggota (nama, kelas)
            SELECT MIN(a.nama), MIN(a.kelas) FROM absensi a
            WHERE NOT EXISTS (SELECT 1 FROM anggota g WHERE g.nama = a.nama AND g.kelas = a.kelas)
            GROUP BY a.nama_norm, a.kelas_norm');
        $st->execute();
        flash_set('success', $st->rowCount() . ' nama dari riwayat absensi dimasukkan ke daftar anggota.');
    } elseif ($aksi === 'tambah' || $aksi === 'edit') {
        if ($nama === '' || $kelas === '') {
            flash_set('error', 'Nama dan kelas wajib diisi.');
        } elseif (mb_strlen($nama, 'UTF-8') > 100 || mb_strlen($kelas, 'UTF-8') > 30) {
            flash_set('error', 'Nama maksimal 100 karakter dan kelas maksimal 30 karakter.');
        } else {
            $sql = 'SELECT 1 FROM anggota WHERE nama = ? AND kelas = ?' . ($aksi === 'edit' ? ' AND id <> ?' : '') . ' LIMIT 1';
            $params = [$nama, $kelas];
            if ($aksi === 'edit') $params[] = (int)$id;
            $cek = $pdo->prepare($sql);
            $cek->execute($params);
            if ($cek->fetchColumn()) {
                flash_set('error', 'Anggota dengan nama dan kelas yang sama sudah ada.');
            } elseif ($aksi === 'tambah') {
                $tgl = is_string($_POST['tanggal'] ?? null)
                    ? trim($_POST['tanggal']) : '';

                $wkt = is_string($_POST['waktu'] ?? null)
                    ? trim($_POST['waktu']) : '';

                $kat = is_string($_POST['kategori'] ?? null)
                    ? $_POST['kategori'] : '';

                if (
                    !valid_date($tgl) ||
                    !preg_match('/^([01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $wkt) ||
                    !in_array($kat, KATEGORI, true)
                ) {
                    flash_set('error', 'Tanggal, waktu, atau kategori absensi tidak valid.');
                } else {
                    if (strlen($wkt) === 5) {
                        $wkt .= ':00';
                    }

                    try {
                        $pdo->beginTransaction();

                        // Tambahkan anggota
                        $pdo->prepare(
                            'INSERT INTO anggota (nama, kelas) VALUES (?, ?)'
                        )->execute([$nama, $kelas]);

                        // Tambahkan riwayat absensi
                        $pdo->prepare(
                            'INSERT INTO absensi
                            (nama, kelas, kategori, tanggal, waktu, nama_norm, kelas_norm)
                            VALUES (?, ?, ?, ?, ?, ?, ?)'
                        )->execute([
                            $nama,
                            $kelas,
                            $kat,
                            $tgl,
                            $wkt,
                            norm($nama),
                            norm($kelas)
                        ]);

                        $pdo->commit();

                        flash_set(
                            'success',
                            'Anggota berhasil ditambahkan beserta riwayat absensinya.'
                        );

                    } catch (PDOException $e) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }

                        if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                            flash_set('error', 'Data anggota atau absensi tersebut sudah ada.');
                        } else {
                            throw $e;
                        }
                    }
                }
            } elseif ($id) {
                // Tanggal & waktu absen (opsional)
                $absId = filter_var($_POST['absensi_id'] ?? null, FILTER_VALIDATE_INT);
                $tgl = is_string($_POST['tanggal'] ?? null) ? trim($_POST['tanggal']) : '';
                $wkt = is_string($_POST['waktu'] ?? null) ? trim($_POST['waktu']) : '';
                $kat = is_string($_POST['kategori'] ?? null) ? $_POST['kategori'] : '';
                if ($wkt !== '' && preg_match('/^\d{2}:\d{2}$/', $wkt)) $wkt .= ':00';
                $isiWaktu = $tgl !== '' && $wkt !== '';
                $ubahWaktu = $absId && $isiWaktu;   // mengubah catatan absen terakhir
                $buatAbsen = !$absId && $isiWaktu;  // anggota belum pernah absen: buat catatan baru
                $err = '';

                $o = $pdo->prepare('SELECT nama, kelas FROM anggota WHERE id = ?');
                $o->execute([$id]);
                $lama = $o->fetch();
                if (!$lama) {
                    $err = 'Anggota tidak ditemukan.';
                } elseif ($isiWaktu && (!valid_date($tgl) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d:[0-5]\d$/', $wkt))) {
                    $err = 'Tanggal atau waktu tidak valid.';
                } elseif ($buatAbsen && !in_array($kat, KATEGORI, true)) {
                    $err = 'Pilih kategori (Web, Desktop atau Robotik) untuk absensi baru.';
                } elseif ($ubahWaktu) {
                    // Pastikan catatan absensi memang milik anggota ini
                    $r = $pdo->prepare('SELECT nama_norm, kelas_norm FROM absensi WHERE id = ?');
                    $r->execute([$absId]);
                    $rec = $r->fetch();
                    if (!$rec || $rec['nama_norm'] !== norm($lama['nama']) || $rec['kelas_norm'] !== norm($lama['kelas'])) {
                        $err = 'Catatan absensi tidak cocok dengan anggota ini.';
                    }
                }

                if ($err !== '') {
                    flash_set('error', $err);
                } else {
                    try {
                        $pdo->beginTransaction();
                        $pdo->prepare('UPDATE anggota SET nama = ?, kelas = ? WHERE id = ?')->execute([$nama, $kelas, $id]);
                        // Riwayat absensi ikut memakai nama/kelas baru, supaya tetap terhitung hadir
                        $pdo->prepare('UPDATE absensi SET nama = ?, kelas = ?, nama_norm = ?, kelas_norm = ? WHERE nama_norm = ? AND kelas_norm = ?')
                            ->execute([$nama, $kelas, norm($nama), norm($kelas), norm($lama['nama']), norm($lama['kelas'])]);
                        if ($ubahWaktu) {
                            $pdo->prepare('UPDATE absensi SET tanggal = ?, waktu = ? WHERE id = ?')->execute([$tgl, $wkt, $absId]);
                        } elseif ($buatAbsen) {
                            $pdo->prepare('INSERT INTO absensi (nama, kelas, kategori, tanggal, waktu, nama_norm, kelas_norm) VALUES (?, ?, ?, ?, ?, ?, ?)')
                                ->execute([$nama, $kelas, $kat, $tgl, $wkt, norm($nama), norm($kelas)]);
                        }
                        $pdo->commit();
                        flash_set('success', $isiWaktu ? 'Data anggota dan absensi diperbarui.' : 'Data anggota diperbarui. Riwayat absensinya ikut memakai nama dan kelas baru.');
                    } catch (PDOException $e) {
                        if ($pdo->inTransaction()) $pdo->rollBack();
                        if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                            flash_set('error', 'Gagal menyimpan: sudah ada absensi atas nama dan kelas tersebut di tanggal dan kategori yang sama.');
                        } else {
                            throw $e;
                        }
                    }
                }
            }
        }
    }
    header('Location: ' . $redirect);
    exit;
}

$flash = flash_get();

$q = clean_text(
    is_string($_GET['q'] ?? null) ? $_GET['q'] : ''
);

$sort = is_string($_GET['sort'] ?? null)
    ? $_GET['sort']
    : 'kelas_az';

// Tab kategori: 'semua' (gabungan) atau salah satu dari KATEGORI
$kat = is_string($_GET['kategori'] ?? null) ? $_GET['kategori'] : 'semua';
if ($kat !== 'semua' && !in_array($kat, KATEGORI, true)) {
    $kat = 'semua';
}

$sortOptions = [
    'kelas_az',
    'nama_az',
    'nama_za',
    'terbaru',
    'terlama',
    'hadir_terbanyak',
    'hadir_tersedikit',
];

$sortLabels = [
    'kelas_az' => 'Kelas A-Z',
    'nama_az' => 'Nama A-Z',
    'nama_za' => 'Nama Z-A',
    'terbaru' => 'Tanggal absen terbaru',
    'terlama' => 'Tanggal absen terlama',
    'hadir_terbanyak' => 'Kehadiran terbanyak',
    'hadir_tersedikit' => 'Kehadiran tersedikit',
];

if (!in_array($sort, $sortOptions, true)) {
    $sort = 'kelas_az';
}


$orderBy = match ($sort) {
    'nama_az' => 'a.nama ASC',
    'nama_za' => 'a.nama DESC',
    'terbaru' => "MAX(CONCAT(ab.tanggal, ' ', ab.waktu)) IS NULL ASC, MAX(CONCAT(ab.tanggal, ' ', ab.waktu)) DESC",
    'terlama' => "MAX(CONCAT(ab.tanggal, ' ', ab.waktu)) IS NULL ASC, MAX(CONCAT(ab.tanggal, ' ', ab.waktu)) ASC",
    'hadir_terbanyak' => 'jumlah_hadir DESC',
    'hadir_tersedikit' => 'jumlah_hadir ASC',
    default => 'a.kelas ASC, a.nama ASC',
};

// Daftar anggota. Pada tab kategori, filter masuk ke JOIN sehingga jumlah hadir
// dan tanggal terakhir dihitung per kategori, dan hanya anggota yang pernah
// absen di kategori itu yang ditampilkan.
$params = [];
$join = 'ab.nama_norm = LOWER(TRIM(a.nama)) AND ab.kelas_norm = LOWER(TRIM(a.kelas))';
if ($kat !== 'semua') {
    $join .= ' AND ab.kategori = ?';
    $params[] = $kat;
}

$sql = "SELECT a.id, a.nama, a.kelas,
               MAX(CONCAT(ab.tanggal, ' ', ab.waktu)) AS waktu_terakhir,
               COUNT(ab.id) AS jumlah_hadir
        FROM anggota a
        LEFT JOIN absensi ab ON $join";

if ($q !== '') {
    $sql .= ' WHERE a.nama LIKE ? OR a.kelas LIKE ?';
    $like = '%' . like_escape($q) . '%';
    array_push($params, $like, $like);
}

$sql .= ' GROUP BY a.id, a.nama, a.kelas';

if ($kat !== 'semua') {
    $sql .= ' HAVING jumlah_hadir > 0';
}

$sql .= " ORDER BY $orderBy, a.nama ASC";

$st = $pdo->prepare($sql);
$st->execute($params);
$anggota = $st->fetchAll();


// Riwayat absensi, dikelompokkan per nama + kelas (ternormalisasi).
// Pada tab kategori hanya riwayat kategori tersebut yang dimuat.
$riwayat = [];
$sqlR = 'SELECT id, nama_norm, kelas_norm, kategori, tanggal, waktu FROM absensi'
    . ($kat !== 'semua' ? ' WHERE kategori = ?' : '')
    . ' ORDER BY tanggal DESC, waktu DESC, id DESC';
$stR = $pdo->prepare($sqlR);
$stR->execute($kat !== 'semua' ? [$kat] : []);
foreach ($stR->fetchAll() as $r) {
    $riwayat[$r['nama_norm'] . '|' . $r['kelas_norm']][] = $r;
}

// Statistik (selalu mencakup semua kategori supaya angka di kartu konsisten)
$stat = ['semua' => ['hadir' => 0, 'orang' => 0]];
foreach (KATEGORI as $k) {
    $stat[$k] = ['hadir' => 0, 'orang' => 0];
}

$rowTotal = $pdo->query('SELECT COUNT(*) AS hadir, COUNT(DISTINCT nama_norm, kelas_norm) AS orang FROM absensi')->fetch();
$stat['semua'] = ['hadir' => (int)$rowTotal['hadir'], 'orang' => (int)$rowTotal['orang']];

foreach ($pdo->query('SELECT kategori, COUNT(*) AS hadir, COUNT(DISTINCT nama_norm, kelas_norm) AS orang FROM absensi GROUP BY kategori') as $r) {
    if (isset($stat[$r['kategori']])) {
        $stat[$r['kategori']] = ['hadir' => (int)$r['hadir'], 'orang' => (int)$r['orang']];
    }
}
$totalAnggota = (int)$pdo->query('SELECT COUNT(*) FROM anggota')->fetchColumn();

$tabs = ['semua' => 'Semua'] + array_combine(KATEGORI, KATEGORI);

// Nama di riwayat absensi yang belum ada di daftar anggota
$belumMasuk = (int)$pdo->query('SELECT COUNT(*) FROM (SELECT 1 FROM absensi a
    WHERE NOT EXISTS (SELECT 1 FROM anggota g WHERE g.nama = a.nama AND g.kelas = a.kelas)
    GROUP BY a.nama_norm, a.kelas_norm) t')->fetchColumn();

$katParam = $kat === 'semua' ? '' : $kat;

$pageTitle = 'Manajemen Anggota';
$active = 'anggota';
require __DIR__ . '/../includes/admin_header.php';
?>
<style>
    .kat-tabs {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
        margin-bottom: 8px;
    }
</style>

<div class="page-head">
    <div>
        <h1>Manajemen anggota</h1>
        <p class="muted">Setiap orang yang absen otomatis masuk ke daftar ini, lengkap dengan riwayat tanggal dan waktu absennya.</p>
    </div>
</div>

<?php if ($flash): ?><div class="notif <?= $flash['type'] === 'success' ? 'success' : 'error' ?>"><?= h($flash['msg']) ?></div><?php endif; ?>

<?php if ($belumMasuk > 0): ?>
    <div class="notif info sync-note">
        <span><strong><?= $belumMasuk ?> nama</strong> di riwayat absensi belum ada di daftar anggota.</span>
        <form method="post" action="anggota.php">
            <?= csrf_field() ?><input type="hidden" name="aksi" value="sinkron">
            <input type="hidden" name="kategori_tab" value="<?= h($katParam) ?>">
            <button type="submit" class="btn btn-primary btn-sm">Masukkan ke daftar</button>
        </form>
    </div>
<?php endif; ?>


<section class="card">
    <h2>Daftar anggota</h2>
    <div class="page-actions">
        <a href="import.php" class="btn btn-primary">
            <i data-lucide="upload"></i>
            Import CSV
        </a>
        
        <a href="export.php" class="btn btn-ghost">
            <i data-lucide="file-text"></i>
            Export CSV
        </a>

        <a href="export_excel.php" class="btn btn-ghost">
            <i data-lucide="file-spreadsheet"></i>
            Export Excel
        </a>
        <button type="button" class="btn btn-primary btn-sm" id="open-add-modal">
                <i data-lucide="plus"></i>Tambah Anggota
        </button>
    </div>

    

    <form method="get" action="anggota.php" class="member-search">
        <input type="hidden" name="kategori" value="<?= h($katParam) ?>">
        <input type="hidden" name="sort" value="<?= h($sort) ?>">
        <div class="filters">
            <div class="field grow">
                <label for="s-q">Cari anggota</label>
                <input
                    type="search"
                    id="s-q"
                    name="q"
                    value="<?= h($q) ?>"
                    placeholder="Nama atau kelas">
            </div>

            <div class="field actions">
                <button type="submit" class="btn btn-primary">
                    <i data-lucide="search"></i>Cari
                </button>

                <?php if ($q !== ''): ?>
                    <a class="btn btn-ghost"
                        href="anggota.php?<?= h(http_build_query(array_filter(['sort' => $sort, 'kategori' => $katParam], static fn($v) => $v !== ''))) ?>">
                        <i data-lucide="rotate-ccw"></i>Reset pencarian
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <div class="sorting-area">
        <button
            type="button"
            class="btn btn-ghost btn-sm"
            id="sort-toggle"
            aria-expanded="false"
            aria-controls="sort-panel">
            <i data-lucide="arrow-down-up"></i>
            Sorting
            <i data-lucide="chevron-down"></i>
        </button>

        <div class="sort-panel" id="sort-panel" hidden>
            <form method="get" action="anggota.php" id="sort-form">
                <input type="hidden" name="q" value="<?= h($q) ?>">
                <input type="hidden" name="kategori" value="<?= h($katParam) ?>">

                <label for="s-sort">Urutkan berdasarkan</label>

                <select id="s-sort" name="sort">
                    <?php foreach ($sortLabels as $val => $lbl): ?>
                        <option value="<?= h($val) ?>" <?= $sort === $val ? 'selected' : '' ?>>
                            <?= h($lbl) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <?php if ($sort !== 'kelas_az'): ?>
            <div class="sort-active">
                <i data-lucide="arrow-down-wide-narrow"></i>

                <span class="sort-description">
                    <span class="muted">Diurutkan berdasarkan</span>
                    <strong><?= h($sortLabels[$sort] ?? 'Kelas A–Z') ?></strong>
                </span>

                <?php $resetQs = array_filter(['q' => $q, 'kategori' => $katParam], static fn($v) => $v !== ''); ?>
                <a
                    class="btn btn-ghost btn-sm"
                    href="anggota.php<?= $resetQs ? '?' . h(http_build_query($resetQs)) : '' ?>">
                    <i data-lucide="rotate-ccw"></i>
                    Reset
                </a>

            </div>
        <?php endif; ?>
    </div>

    <nav class="kat-tabs" aria-label="Kategori absensi">
        <?php foreach ($tabs as $key => $label):
            $qs = array_filter([
                'kategori' => $key === 'semua' ? '' : $key,
                'q' => $q,
                'sort' => $sort === 'kelas_az' ? '' : $sort,
            ], static fn($v) => $v !== ''); ?>
            <a class="btn btn-sm <?= $kat === $key ? 'btn-primary' : 'btn-ghost' ?>"
                href="anggota.php<?= $qs ? '?' . h(http_build_query($qs)) : '' ?>"
                <?= $kat === $key ? 'aria-current="page"' : '' ?>>
                <?= h($label) ?> (<?= $stat[$key]['hadir'] ?>)
            </a>
        <?php endforeach; ?>
        
    </nav>

    <p class="muted small">
        <?= $totalAnggota ?> anggota terdaftar ·
        <?= $stat[$kat]['hadir'] ?> kali hadir dari <?= $stat[$kat]['orang'] ?> orang
        <?= $kat !== 'semua' ? '(' . h($kat) . ')' : '' ?>
    </p>

    <p class="total list-total"><strong><?= count($anggota) ?></strong> anggota</p>

    <div class="table-wrap-anggota">
        <table class="members">
            <thead>
                <tr>
                    <th class="chk"><input type="checkbox" id="check-all" aria-label="Pilih semua anggota" <?= $anggota ? '' : 'disabled' ?>></th>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Kelas</th>
                    <th>Tanggal terakhir absen</th>
                    <th>Waktu</th>
                    <th class="c">Hadir</th>
                    <th class="aksi">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$anggota): ?><tr>
                        <td colspan="8" class="empty">
                            <?php if ($q !== ''): ?>
                                Belum ada anggota yang cocok dengan pencarian.
                            <?php elseif ($kat !== 'semua'): ?>
                                Belum ada yang absen di kategori <?= h($kat) ?>.
                            <?php else: ?>
                                Belum ada anggota. Anggota akan muncul otomatis setelah ada yang absen.
                            <?php endif; ?>
                        </td>
                    </tr><?php endif; ?>
                <?php foreach ($anggota as $i => $a):
                    $aid = (int)$a['id'];
                    $hist = $riwayat[norm($a['nama']) . '|' . norm($a['kelas'])] ?? [];
                    $last = $hist[0] ?? null; ?>
                    <form
                        id="del-<?= $aid ?>"
                        method="post"
                        action="anggota.php"
                        data-confirm="Yakin ingin menghapus anggota ini beserta SEMUA data absensinya (semua kategori)? Tindakan ini tidak dapat dibatalkan."
                        hidden>
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id" value="<?= $aid ?>">
                        <input type="hidden" name="q" value="<?= h($q) ?>">
                        <input type="hidden" name="kategori_tab" value="<?= h($katParam) ?>">
                    </form>
                    <tr data-row>
                        <td class="chk"><input type="checkbox" class="row-check" name="ids[]" value="<?= $aid ?>" form="bulk-form" aria-label="Pilih <?= h($a['nama']) ?>"></td>
                        <td><?= $i + 1 ?></td>
                        <td>
                            <span class="view"><?= h($a['nama']) ?></span>
                            <input type="text" class="cell-input edit" name="nama" form="edit-<?= $aid ?>" value="<?= h($a['nama']) ?>" maxlength="100" aria-label="Nama" required>
                        </td>
                        <td>
                            <span class="view"><?= h($a['kelas']) ?></span>
                            <input type="text" class="cell-input edit" name="kelas" form="edit-<?= $aid ?>" value="<?= h($a['kelas']) ?>" maxlength="30" aria-label="Kelas" required>
                        </td>
                        <td>
                            <?php if ($last): ?>
                                <span class="view"><?= h(tgl_tampil($last['tanggal'])) ?></span>
                                <input type="date" class="cell-input edit" name="tanggal" form="edit-<?= $aid ?>" value="<?= h($last['tanggal']) ?>" aria-label="Tanggal absen terakhir" required>
                            <?php else: ?>
                                <span class="view muted">Belum pernah absen</span>
                                <input type="date" class="cell-input edit" name="tanggal" form="edit-<?= $aid ?>" aria-label="Tanggal absen">
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($last): ?>
                                <span class="view"><?= h($last['waktu']) ?></span>
                                <input type="time" step="1" class="cell-input edit" name="waktu" form="edit-<?= $aid ?>" value="<?= h($last['waktu']) ?>" aria-label="Waktu absen terakhir" required>
                            <?php else: ?>
                                <span class="view">-</span>
                                <input type="time" step="1" class="cell-input edit" name="waktu" form="edit-<?= $aid ?>" aria-label="Waktu absen">
                                <select class="cell-input edit" name="kategori" form="edit-<?= $aid ?>" aria-label="Kategori absen">
                                    <?php foreach (KATEGORI as $kopt): ?>
                                        <option value="<?= h($kopt) ?>" <?= $kat === $kopt ? 'selected' : '' ?>><?= h($kopt) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </td>
                        <td class="c"><?= count($hist) ?></td>

                        <td class="row-actions">
                            <?php if ($hist): ?>
                                <button type="button"
                                    class="btn btn-ghost btn-sm view"
                                    data-history
                                    aria-expanded="false">
                                    <i data-lucide="history"></i>
                                </button>
                            <?php endif; ?>

                            <button type="button"
                                class="btn btn-ghost btn-sm view"
                                data-edit-single
                                data-id="<?= $aid ?>"
                                data-nama="<?= h($a['nama']) ?>"
                                data-kelas="<?= h($a['kelas']) ?>"
                                data-tanggal="<?= $last ? h($last['tanggal']) : '' ?>"
                                data-waktu="<?= $last ? h(substr($last['waktu'], 0, 8)) : '' ?>"
                                data-absensi-id="<?= $last ? (int)$last['id'] : '' ?>"
                                data-kategori="<?= $last ? h($last['kategori']) : h($kat !== 'semua' ? $kat : 'Web') ?>">
                                <i data-lucide="pencil"></i>
                            </button>

                            <button type="submit"
                                form="del-<?= $aid ?>"
                                class="btn btn-danger btn-sm view">
                                <i data-lucide="trash"></i>
                            </button>
                        </td>
                    </tr>

                    <?php if ($hist): ?>
                        <tr class="detail is-hidden" data-detail>
                            <td></td>
                            <td colspan="7">
                                <p class="small muted">Riwayat absensi <?= h($a['nama']) ?><?= $kat !== 'semua' ? ' (' . h($kat) . ')' : '' ?> (<?= count($hist) ?> kali)</p>
                                <div class="hist">
                                    <?php foreach ($hist as $index => $r): ?>

                                        <div class="hchip">
                                            <div class="hchip-info">
                                                <b>Hadir ke-<?= count($hist) - $index ?></b>
                                                <div class="hchip-detail">
                                                    <b class="badge-kategori <?= strtolower(h($r['kategori'])) ?>">
                                                        <?= h($r['kategori']) ?>
                                                    </b>
                                                    <?= h(tgl_tampil($r['tanggal'])) ?>,
                                                    <?= h($r['waktu']) ?>

                                                    <div class="hchip-actions">
                                                        <button
                                                            type="button"
                                                            class="btn btn-ghost btn-sm"
                                                            data-edit-history
                                                            data-id="<?= (int)$r['id'] ?>"
                                                            data-tanggal="<?= h($r['tanggal']) ?>"
                                                            data-waktu="<?= h(substr($r['waktu'], 0, 8)) ?>"
                                                            data-kategori="<?= h($r['kategori']) ?>">
                                                            <i data-lucide="pencil"></i>
                                                        </button>

                                                        <form
                                                            method="post"
                                                            action="anggota.php"
                                                            data-confirm="Yakin ingin menghapus riwayat absensi ini?">
                                                            <?= csrf_field() ?>
                                                            <input type="hidden" name="aksi" value="hapus_riwayat">
                                                            <input type="hidden" name="absensi_id" value="<?= (int)$r['id'] ?>">
                                                            <input type="hidden" name="q" value="<?= h($q) ?>">
                                                            <input type="hidden" name="kategori_tab" value="<?= h($katParam) ?>">

                                                            <button type="submit" class="btn btn-danger btn-sm">
                                                                <i data-lucide="trash-2"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>

                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="selbar is-hidden" id="selbar" role="region" aria-label="Aksi untuk anggota terpilih">
        <span><strong id="sel-count">0</strong> anggota dipilih</span>

        <span class="selbar-actions">
            <button type="button"
                class="btn btn-primary btn-sm"
                id="sel-edit">
                <i data-lucide="pencil"></i>Edit terpilih
            </button>

            <button type="button"
                class="btn btn-ghost btn-sm"
                id="sel-clear">
                <i data-lucide="x"></i>Batal pilih
            </button>

            <button type="submit"
                form="bulk-form"
                class="btn btn-danger-solid btn-sm">
                <i data-lucide="trash-2"></i>Hapus terpilih
            </button>
        </span>

    </div>

    <!-- Form-form di bawah dihubungkan ke baris tabel lewat atribut form="..." -->
    <form id="bulk-form" method="post" action="anggota.php" data-confirm="Yakin ingin menghapus anggota terpilih beserta riwayat absensinya?" data-confirm-bulk>
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="hapus_banyak">
        <input type="hidden" name="q" value="<?= h($q) ?>">
        <input type="hidden" name="kategori_tab" value="<?= h($katParam) ?>">
    </form>
</section>

<!-- Modal tambah anggota -->
<div class="modal-overlay" id="add-member-modal" hidden>
    <div class="edit-modal" role="dialog"
        aria-modal="true" aria-labelledby="add-member-title">

        <div class="edit-modal-head">
            <div>
                <h2 id="add-member-title">Tambah Anggota</h2>
                <p class="muted">Masukkan informasi anggota baru.</p>
            </div>

            <button type="button" class="btn btn-ghost btn-icon"
                id="close-add-modal" aria-label="Tutup popup">
                ✕
            </button>
        </div>

        <form method="post" action="anggota.php">
            <?= csrf_field() ?>

            <input type="hidden" name="aksi" value="tambah">
            <input type="hidden" name="q" value="<?= h($q) ?>">
            <input type="hidden" name="kategori_tab" value="<?= h($katParam) ?>">

            <div class="edit-fields">
                <div class="field">
                    <label for="add-nama">Nama lengkap</label>
                    <input type="text" name="nama" id="add-nama"
                        maxlength="100"
                        placeholder="Masukkan nama lengkap" required>
                </div>

                <div class="field">
                    <label for="add-kelas">Kelas</label>
                    <input type="text" name="kelas" id="add-kelas"
                        maxlength="30"
                        placeholder="Contoh: XI RPL 2" required>
                </div>

                <div class="field">
                    <label for="add-tanggal">Tanggal absen</label>
                    <input type="date" name="tanggal" id="add-tanggal"
                        value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="field">
                    <label for="add-waktu">Waktu absen</label>
                    <input type="time" name="waktu" id="add-waktu"
                        step="1" value="<?= date('H:i:s') ?>" required>
                </div>

                <div class="field">
                    <label for="add-kategori">Kategori absen</label>
                    <select name="kategori" id="add-kategori" required>
                        <?php foreach (KATEGORI as $kopt): ?>
                            <option value="<?= h($kopt) ?>"
                                <?= $kat === $kopt ? 'selected' : '' ?>>
                                <?= h($kopt) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="edit-modal-actions">
                <button type="button" class="btn btn-ghost"
                    id="cancel-add-modal">
                    Batal
                </button>

                <button type="submit" class="btn btn-primary">
                    <i data-lucide="plus"></i>
                    Tambahkan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal edit satu riwayat absensi -->
<div class="modal-overlay" id="edit-history-modal" hidden>
    <div class="edit-modal" role="dialog"
        aria-modal="true" aria-labelledby="edit-history-title">

        <div class="edit-modal-head">
            <div>
                <h2 id="edit-history-title">Edit riwayat absensi</h2>
                <p class="muted">Ubah tanggal, waktu, atau kategori riwayat ini.</p>
            </div>

            <button type="button" class="btn btn-ghost btn-icon"
                id="edit-history-close" aria-label="Tutup popup">
                ✕
            </button>
        </div>

        <form method="post" action="anggota.php" id="edit-history-form">
            <?= csrf_field() ?>

            <input type="hidden" name="aksi" value="edit_riwayat">
            <input type="hidden" name="absensi_id" id="history-absensi-id">
            <input type="hidden" name="q" value="<?= h($q) ?>">
            <input type="hidden" name="kategori_tab" value="<?= h($katParam) ?>">

            <div class="edit-fields">
                <div class="field">
                    <label for="history-tanggal">Tanggal absen</label>
                    <input type="date" name="tanggal" id="history-tanggal"
                        required>
                </div>

                <div class="field">
                    <label for="history-waktu">Waktu absen</label>
                    <input type="time" step="1" name="waktu"
                        id="history-waktu" required>
                </div>

                <div class="field">
                    <label for="history-kategori">Kategori</label>
                    <select name="kategori" id="history-kategori" required>
                        <?php foreach (KATEGORI as $kategori): ?>
                            <option value="<?= h($kategori) ?>">
                                <?= h($kategori) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="edit-modal-actions">
                <button type="button" class="btn btn-ghost"
                    id="edit-history-cancel">
                    Batal
                </button>

                <button type="submit" class="btn btn-primary">
                    <i data-lucide="save"></i>
                    Simpan perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Popup edit satu anggota -->
<div class="modal-overlay" id="edit-single-modal" hidden>
    <div class="edit-modal" role="dialog" aria-modal="true"
        aria-labelledby="edit-single-title">
        <div class="edit-modal-head">
            <div>
                <h2 id="edit-single-title">Edit anggota</h2>
                <p class="muted">Ubah informasi anggota yang dipilih.</p>
            </div>
            <button type="button" class="btn btn-ghost btn-icon"
                id="edit-single-close" aria-label="Tutup popup">✕</button>
        </div>

        <form method="post" action="anggota.php" id="edit-single-form">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="edit">
            <input type="hidden" name="id" id="single-id">
            <input type="hidden" name="absensi_id" id="single-absensi-id">
            <input type="hidden" name="q" value="<?= h($q) ?>">
            <input type="hidden" name="kategori_tab" value="<?= h($katParam) ?>">

            <div class="edit-fields">
                <div class="field">
                    <label for="single-nama">Nama</label>
                    <input type="text" name="nama" id="single-nama"
                        maxlength="100" required>
                </div>

                <div class="field">
                    <label for="single-kelas">Kelas</label>
                    <input type="text" name="kelas" id="single-kelas"
                        maxlength="30" required>
                </div>

                <div class="field">
                    <label for="single-tanggal">Tanggal absen</label>
                    <input type="date" name="tanggal" id="single-tanggal">
                </div>

                <div class="field">
                    <label for="single-waktu">Waktu absen</label>
                    <input type="time" step="1" name="waktu" id="single-waktu">
                </div>

                <div class="field" id="single-kategori-wrap">
                    <label for="single-kategori">Kategori absensi baru</label>
                    <select name="kategori" id="single-kategori">
                        <?php foreach (KATEGORI as $kopt): ?>
                            <option value="<?= h($kopt) ?>"><?= h($kopt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <p class="muted small">
                Tanggal dan waktu dapat dikosongkan jika hanya ingin
                mengubah nama atau kelas.
            </p>

            <div class="edit-modal-actions">
                <button type="button" class="btn btn-ghost"
                    id="edit-single-cancel">Batal</button>
                <button type="submit" class="btn btn-primary">
                    <i data-lucide="save"></i>Simpan perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Popup edit beberapa anggota -->
<div class="modal-overlay" id="edit-bulk-modal" hidden>
    <div class="edit-modal edit-modal-wide" role="dialog"
        aria-modal="true" aria-labelledby="edit-bulk-title">
        <div class="edit-modal-head">
            <div>
                <h2 id="edit-bulk-title">Edit anggota terpilih</h2>
                <p class="muted" id="edit-bulk-description">
                    Ubah nama dan kelas setiap anggota.
                </p>
            </div>
            <button type="button" class="btn btn-ghost btn-icon"
                id="edit-bulk-close" aria-label="Tutup popup">✕</button>
        </div>

        <form method="post" action="anggota.php" id="edit-bulk-form">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="edit_banyak">
            <input type="hidden" name="q" value="<?= h($q) ?>">
            <input type="hidden" name="kategori_tab" value="<?= h($katParam) ?>">

            <div id="edit-bulk-fields" class="bulk-edit-fields"></div>

            <div class="edit-modal-actions">
                <button type="button" class="btn btn-ghost"
                    id="edit-bulk-cancel">Batal</button>
                <button type="submit" class="btn btn-primary">
                    <i data-lucide="save"></i>Simpan semua
                </button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="delete-modal" hidden>
    <div class="delete-modal" role="dialog"
        aria-modal="true" aria-labelledby="delete-title">

        <div class="delete-modal-icon">!</div>

        <h2 id="delete-title">Konfirmasi Penghapusan</h2>

        <p id="delete-message"></p>

        <div class="delete-warning">
            Seluruh data absensi terkait juga akan dihapus.
            Tindakan ini tidak dapat dibatalkan.
        </div>

        <div class="delete-modal-actions">
            <button type="button" class="btn btn-ghost"
                id="delete-cancel">
                Batal
            </button>

            <button type="button" class="btn btn-danger"
                id="delete-confirm">
                Ya, Hapus
            </button>
        </div>
    </div>
</div>

<script>
    /* ---------- Pilih anggota dan pilih semua ---------- */
    (function() {
        var checkAll = document.getElementById("check-all");
        var selbar = document.getElementById("selbar");
        var selCount = document.getElementById("sel-count");
        var selClear = document.getElementById("sel-clear");
        var bulkForm = document.getElementById("bulk-form");

        // Bukan halaman manajemen anggota
        if (!checkAll || !selbar || !selCount || !selClear || !bulkForm) {
            return;
        }

        function getCheckboxes() {
            return Array.from(document.querySelectorAll(".row-check"));
        }

        function updateSelection() {
            var checkboxes = getCheckboxes();
            var selected = checkboxes.filter(function(cb) {
                return cb.checked;
            });

            // Perbarui status checkbox "Pilih semua"
            checkAll.checked =
                checkboxes.length > 0 &&
                selected.length === checkboxes.length;

            checkAll.indeterminate =
                selected.length > 0 &&
                selected.length < checkboxes.length;

            // Perbarui jumlah anggota yang dipilih
            selCount.textContent = selected.length;

            // Tampilkan/sembunyikan bilah aksi
            selbar.classList.toggle("is-hidden", selected.length === 0);

            // Perbarui pesan konfirmasi hapus banyak
            bulkForm.setAttribute(
                "data-confirm",
                "Yakin ingin menghapus " +
                selected.length +
                " anggota beserta seluruh riwayat absensinya?"
            );
        }

        // Klik "Pilih semua"
        checkAll.addEventListener("change", function() {
            getCheckboxes().forEach(function(cb) {
                cb.checked = checkAll.checked;
            });

            updateSelection();
        });

        // Klik checkbox anggota satu per satu
        document.querySelectorAll(".row-check").forEach(function(cb) {
            cb.addEventListener("change", updateSelection);
        });

        // Tombol "Batal pilih"
        selClear.addEventListener("click", function() {
            getCheckboxes().forEach(function(cb) {
                cb.checked = false;
            });

            checkAll.checked = false;
            checkAll.indeterminate = false;

            updateSelection();
        });

        // Kondisi awal ketika halaman dibuka
        updateSelection();
    })();

    /* ---------- Popup konfirmasi hapus ---------- */
    (function() {
        var modal = document.getElementById("delete-modal");
        if (!modal) return;

        var message = document.getElementById("delete-message");
        var cancelBtn = document.getElementById("delete-cancel");
        var confirmBtn = document.getElementById("delete-confirm");
        var currentForm = null;

        function openModal(form, text) {
            currentForm = form;
            message.textContent = text;
            modal.hidden = false;
            cancelBtn.focus();
        }

        function closeModal() {
            modal.hidden = true;
            currentForm = null;
        }

        // Form hapus anggota, hapus anggota terpilih, dan hapus riwayat absensi
        document.querySelectorAll(
            "form[data-confirm], form[data-confirm-bulk]"
        ).forEach(function(form) {
            form.addEventListener("submit", function(event) {
                if (form.dataset.confirmed === "yes") return;

                event.preventDefault();

                openModal(
                    form,
                    form.getAttribute("data-confirm") ||
                    "Yakin ingin menghapus data ini?"
                );
            });
        });

        cancelBtn.addEventListener("click", closeModal);

        modal.addEventListener("click", function(event) {
            if (event.target === modal) closeModal();
        });

        confirmBtn.addEventListener("click", function() {
            if (!currentForm) return;

            var form = currentForm;
            form.dataset.confirmed = "yes";
            closeModal();

            HTMLFormElement.prototype.submit.call(form);
        });

        document.addEventListener("keydown", function(event) {
            if (event.key === "Escape" && !modal.hidden) {
                closeModal();
            }
        });
    })();



    /* ---------- Popup edit satu anggota ---------- */
    (function() {
        var modal = document.getElementById("edit-single-modal");
        var form = document.getElementById("edit-single-form");

        if (!modal || !form) return;

        var idInput = document.getElementById("single-id");
        var namaInput = document.getElementById("single-nama");
        var kelasInput = document.getElementById("single-kelas");
        var tanggalInput = document.getElementById("single-tanggal");
        var waktuInput = document.getElementById("single-waktu");
        var absensiInput = document.getElementById("single-absensi-id");
        var kategoriInput = document.getElementById("single-kategori");
        var kategoriWrap = document.getElementById("single-kategori-wrap");

        function tutup() {
            modal.hidden = true;
        }

        document.querySelectorAll("[data-edit-single]").forEach(function(btn) {
            btn.addEventListener("click", function() {
                idInput.value = btn.dataset.id || "";
                namaInput.value = btn.dataset.nama || "";
                kelasInput.value = btn.dataset.kelas || "";
                tanggalInput.value = btn.dataset.tanggal || "";
                waktuInput.value = btn.dataset.waktu || "";
                absensiInput.value = btn.dataset.absensiId || "";
                kategoriInput.value = btn.dataset.kategori || "Web";
                kategoriInput.disabled = false;

                // Kategori hanya digunakan untuk membuat absensi baru.
                kategoriWrap.hidden = !!absensiInput.value;

                modal.hidden = false;
                namaInput.focus();
            });
        });

        document.getElementById("edit-single-close")
            .addEventListener("click", tutup);

        document.getElementById("edit-single-cancel")
            .addEventListener("click", tutup);

        modal.addEventListener("click", function(event) {
            if (event.target === modal) tutup();
        });

        // Tanggal dan waktu harus diisi berpasangan.
        form.addEventListener("submit", function(event) {
            var tanggal = tanggalInput.value;
            var waktu = waktuInput.value;

            if (!!tanggal !== !!waktu) {
                event.preventDefault();
                alert("Isi tanggal dan waktu bersamaan, atau kosongkan keduanya.");
                return;
            }

            if (!tanggal && !waktu && !absensiInput.value) {
                // Tidak ada absensi baru yang perlu dibuat.
                kategoriInput.disabled = true;
            }
        });
    })();

    /* ---------- Popup edit beberapa anggota ---------- */
    (function() {
        var tombol = document.getElementById("sel-edit");
        var modal = document.getElementById("edit-bulk-modal");
        var container = document.getElementById("edit-bulk-fields");
        var form = document.getElementById("edit-bulk-form");
        var deskripsi = document.getElementById("edit-bulk-description");

        if (!tombol || !modal || !container || !form) return;

        function tutup() {
            modal.hidden = true;
        }

        tombol.addEventListener("click", function() {
            var terpilih = Array.from(
                document.querySelectorAll(".row-check:checked")
            );

            if (!terpilih.length) {
                alert("Pilih minimal satu anggota terlebih dahulu.");
                return;
            }

            container.replaceChildren();
            deskripsi.textContent =
                terpilih.length + " anggota dipilih. Ubah nama dan kelas masing-masing.";


            terpilih.forEach(function(checkbox) {
                var row = checkbox.closest("tr");
                var btn = row && row.querySelector("[data-edit-single]");

                if (!btn) return;

                var id = checkbox.value;
                var nama = btn.dataset.nama || "";
                var kelas = btn.dataset.kelas || "";
                var tanggal = btn.dataset.tanggal || "";
                var waktu = btn.dataset.waktu || "";
                var absensiId = btn.dataset.absensiId || "";
                var kategori = btn.dataset.kategori || "Web";

                var item = document.createElement("section");
                item.className = "bulk-edit-item";

                var heading = document.createElement("h3");
                heading.textContent = nama + " — " + kelas;
                item.appendChild(heading);

                var grid = document.createElement("div");
                grid.className = "bulk-edit-grid";

                function tambahField(labelText, fieldName, value, type, maxLength) {
                    var field = document.createElement("div");
                    field.className = "field";

                    var label = document.createElement("label");
                    label.textContent = labelText;

                    var input = document.createElement("input");
                    input.type = type;
                    input.name = "anggota[" + id + "][" + fieldName + "]";
                    input.value = value;
                    input.required = type === "text";
                    if (maxLength) input.maxLength = maxLength;
                    if (type === "time") input.step = "1";

                    label.htmlFor = "bulk-" + id + "-" + fieldName;
                    input.id = label.htmlFor;

                    field.appendChild(label);
                    field.appendChild(input);
                    grid.appendChild(field);
                }

                // Empat data utama yang bisa diedit.
                tambahField("Nama", "nama", nama, "text", 100);
                tambahField("Kelas", "kelas", kelas, "text", 30);
                tambahField("Tanggal terakhir absen", "tanggal", tanggal, "date");
                tambahField("Waktu terakhir absen", "waktu", waktu, "time");

                // Kirim ID riwayat terakhir supaya catatan yang benar diperbarui.
                var hidden = document.createElement("input");
                hidden.type = "hidden";
                hidden.name = "anggota[" + id + "][absensi_id]";
                hidden.value = absensiId;
                item.appendChild(hidden);

                // Kategori diperlukan hanya untuk membuat absensi baru.
                var kategoriField = document.createElement("div");
                kategoriField.className = "field";

                var kategoriLabel = document.createElement("label");
                kategoriLabel.textContent = "Kategori absensi";
                kategoriLabel.htmlFor = "bulk-" + id + "-kategori";

                var select = document.createElement("select");
                select.name = "anggota[" + id + "][kategori]";
                select.id = kategoriLabel.htmlFor;

                ["Web", "Desktop", "Robotik"].forEach(function(kat) {
                    var option = document.createElement("option");
                    option.value = kat;
                    option.textContent = kat;
                    option.selected = kat === kategori;
                    select.appendChild(option);
                });

                kategoriField.appendChild(kategoriLabel);
                kategoriField.appendChild(select);
                grid.appendChild(kategoriField);

                // Jika sudah pernah absen, kategori tidak perlu diubah.
                if (absensiId) {
                    kategoriField.hidden = true;
                }

                item.appendChild(grid);
                container.appendChild(item);
            });


            modal.hidden = false;

            var firstInput = container.querySelector("input");
            if (firstInput) firstInput.focus();

            if (window.lucide) lucide.createIcons();
        });

        document.getElementById("edit-bulk-close")
            .addEventListener("click", tutup);

        document.getElementById("edit-bulk-cancel")
            .addEventListener("click", tutup);

        modal.addEventListener("click", function(event) {
            if (event.target === modal) tutup();
        });

        form.addEventListener("submit", function(event) {
            var inputs = Array.from(container.querySelectorAll("input[required]"));

            if (inputs.some(function(input) {
                    return !input.value.trim();
                })) {
                event.preventDefault();
                alert("Nama dan kelas semua anggota wajib diisi.");
            }
        });
    })();

    /* Tombol Escape untuk menutup popup edit */
    document.addEventListener("keydown", function(event) {
        if (event.key !== "Escape") return;

        [
            "edit-single-modal",
            "edit-bulk-modal",
            "edit-history-modal"
        ].forEach(function(id) {
            var modal = document.getElementById(id);
            if (modal && !modal.hidden) modal.hidden = true;
        });
    });

    // Riwayat Anggota
    document.querySelectorAll("[data-history]").forEach(function(b) {
        b.addEventListener("click", function() {
            var d = b.closest("tr").nextElementSibling;

            if (!d || !d.hasAttribute("data-detail")) return;

            var open = d.classList.toggle("is-hidden") === false;

            b.setAttribute("aria-expanded", open ? "true" : "false");

            b.innerHTML = open ?
                '<i data-lucide="x"></i>' :
                '<i data-lucide="history"></i>';

            lucide.createIcons();
        });
    });


    (function() {
        var modal = document.getElementById("edit-history-modal");
        var form = document.getElementById("edit-history-form");

        if (!modal || !form) return;

        var idInput = document.getElementById("history-absensi-id");
        var tanggalInput = document.getElementById("history-tanggal");
        var waktuInput = document.getElementById("history-waktu");
        var kategoriInput = document.getElementById("history-kategori");

        function tutup() {
            modal.hidden = true;
        }

        document.querySelectorAll("[data-edit-history]").forEach(function(btn) {
            btn.addEventListener("click", function() {
                idInput.value = btn.dataset.id || "";
                tanggalInput.value = btn.dataset.tanggal || "";
                waktuInput.value = btn.dataset.waktu || "";
                kategoriInput.value = btn.dataset.kategori || "";

                modal.hidden = false;
                tanggalInput.focus();
            });
        });

        document.getElementById("edit-history-close")
            .addEventListener("click", tutup);

        document.getElementById("edit-history-cancel")
            .addEventListener("click", tutup);

        modal.addEventListener("click", function(event) {
            if (event.target === modal) tutup();
        });
    })();

    /* ---------- Popup tambah anggota ---------- */
(function() {
    var modal = document.getElementById("add-member-modal");
    var openBtn = document.getElementById("open-add-modal");
    var closeBtn = document.getElementById("close-add-modal");
    var cancelBtn = document.getElementById("cancel-add-modal");
    var namaInput = document.getElementById("add-nama");

    if (!modal || !openBtn) return;

    function buka() {
        modal.hidden = false;
        namaInput.focus();
    }

    function tutup() {
        modal.hidden = true;
    }

    openBtn.addEventListener("click", buka);
    closeBtn.addEventListener("click", tutup);
    cancelBtn.addEventListener("click", tutup);

    modal.addEventListener("click", function(event) {
        if (event.target === modal) tutup();
    });
})();
</script>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>