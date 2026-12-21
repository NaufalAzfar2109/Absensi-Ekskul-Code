-- Database Absensi Ekskul CODE
-- Impor melalui phpMyAdmin (tab Import) atau jalankan di tab SQL.
CREATE TABLE IF NOT EXISTS `anggota` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `kelas` VARCHAR(30) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_anggota_nama` (`nama`),
  KEY `idx_anggota_kelas` (`kelas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admin` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL, -- hasil password_hash()
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Riwayat absensi. Nama & kelas disimpan langsung (tidak berelasi ke tabel anggota)
-- sehingga riwayat tidak berubah saat data anggota diedit/dihapus.
-- nama_norm & kelas_norm = versi ternormalisasi (huruf kecil, spasi rapi), diisi oleh PHP,
-- dipakai untuk mencegah absensi ganda (identitas + kategori + tanggal yang sama).
CREATE TABLE IF NOT EXISTS `absensi` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `kelas` VARCHAR(30) NOT NULL,
  `kategori` ENUM('Web','Desktop') NOT NULL,
  `tanggal` DATE NOT NULL,
  `waktu` TIME NOT NULL,
  `nama_norm` VARCHAR(100) NOT NULL,
  `kelas_norm` VARCHAR(30) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_absen_harian` (`nama_norm`, `kelas_norm`, `kategori`, `tanggal`),
  KEY `idx_absensi_tanggal_kategori` (`tanggal`, `kategori`),
  KEY `idx_absensi_nama` (`nama`),
  KEY `idx_absensi_kelas` (`kelas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
