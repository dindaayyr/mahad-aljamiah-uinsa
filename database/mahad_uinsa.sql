-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Nov 26, 2026 at 04:45 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `mahad_uinsa`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_trail`
--

CREATE TABLE `audit_trail` (
  `id_audit` int(10) UNSIGNED NOT NULL,
  `id_pengguna` int(10) UNSIGNED DEFAULT NULL,
  `aktor` enum('PENGURUS','SISTEM','MAHASANTRI') NOT NULL DEFAULT 'SISTEM',
  `aksi` varchar(80) NOT NULL,
  `objek` varchar(120) DEFAULT NULL,
  `nama_tabel` varchar(60) NOT NULL,
  `id_record` int(10) UNSIGNED DEFAULT NULL,
  `detail` text NOT NULL,
  `nilai_lama` text DEFAULT NULL,
  `nilai_baru` text DEFAULT NULL,
  `waktu` datetime NOT NULL,
  `id_rekaman` bigint(20) DEFAULT NULL,
  `alamat_ip` varchar(45) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_trail`
--

INSERT INTO `audit_trail` (`id_audit`, `id_pengguna`, `aktor`, `aksi`, `objek`, `nama_tabel`, `id_record`, `detail`, `nilai_lama`, `nilai_baru`, `waktu`, `id_rekaman`, `alamat_ip`) VALUES
(1, 1, 'PENGURUS', 'Seed sistem', 'Database mahad_uinsa', 'periode_pendaftaran', 1, 'Inisialisasi data awal Gelombang I TA 2026/2027', NULL, 'DIBUKA', '2026-07-01 08:00:00', 1, NULL),
(2, 6, 'SISTEM', 'Pembatalan otomatis', NULL, 'pendaftaran', NULL, 'Pendaftar REG-2026-40986 (Edinda Ayunisa Rahma) dibatalkan otomatis: Belum melunasi tagihan hingga batas waktu H-3 sebelum gelombang ditutup. Slot dilepas.', '{\n    \"status_pendaftaran\": \"TERDAFTAR\"\n}', '{\n    \"status_pendaftaran\": \"Dibatalkan\",\n    \"nominal_hangus\": 0\n}', '2026-11-26 15:43:59', 5, '::1');

-- --------------------------------------------------------

--
-- Table structure for table `berkas_pendaftaran`
--

CREATE TABLE `berkas_pendaftaran` (
  `id_berkas` int(10) UNSIGNED NOT NULL,
  `id_pendaftaran` int(10) UNSIGNED NOT NULL,
  `jenis_berkas` enum('PASFOTO_3X4','BUKTI_UKT') NOT NULL,
  `nama_file` varchar(180) NOT NULL,
  `path_file` varchar(255) NOT NULL,
  `format_file` varchar(15) NOT NULL,
  `ukuran_kb` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status_validasi` enum('MENUNGGU','TERVALIDASI','DITOLAK') NOT NULL DEFAULT 'TERVALIDASI',
  `waktu_unggah` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `berkas_pendaftaran`
--

INSERT INTO `berkas_pendaftaran` (`id_berkas`, `id_pendaftaran`, `jenis_berkas`, `nama_file`, `path_file`, `format_file`, `ukuran_kb`, `status_validasi`, `waktu_unggah`) VALUES
(1, 1, 'PASFOTO_3X4', 'rayhan_pasfoto.jpg', 'assets/uploads/pasfoto/sample_pasfoto.jpg', 'jpg', 145, 'TERVALIDASI', '2026-07-05 09:04:00'),
(2, 1, 'BUKTI_UKT', 'rayhan_ukt.pdf', 'assets/uploads/berkas_ukt/sample_ukt.pdf', 'pdf', 320, 'TERVALIDASI', '2026-07-05 09:04:00'),
(3, 2, 'PASFOTO_3X4', 'ahmad_pasfoto.jpg', 'assets/uploads/pasfoto/sample_pasfoto.jpg', 'jpg', 160, 'TERVALIDASI', '2026-07-06 10:04:00'),
(4, 2, 'BUKTI_UKT', 'ahmad_ukt.pdf', 'assets/uploads/berkas_ukt/sample_ukt.pdf', 'pdf', 290, 'TERVALIDASI', '2026-07-06 10:04:00'),
(9, 5, 'PASFOTO_3X4', 'cd6c9922afd231eb2c3f255ba279a943.jpg', 'writable/uploads/pendaftaran/1/pasfoto_6b08516dd5ef71.46267856.jpg', 'JPG', 60, 'TERVALIDASI', '2026-11-26 15:39:10'),
(10, 5, 'BUKTI_UKT', 'CV Edinda.pdf', 'writable/uploads/pendaftaran/1/bukti_ukt_6b08517d5d18b8.52031797.pdf', 'PDF', 164, 'TERVALIDASI', '2026-11-26 15:39:10');

-- --------------------------------------------------------

--
-- Table structure for table `checkin`
--

CREATE TABLE `checkin` (
  `id_checkin` int(10) UNSIGNED NOT NULL,
  `id_pendaftaran` int(10) UNSIGNED NOT NULL,
  `id_pengurus` int(10) UNSIGNED NOT NULL,
  `dok_bukti_pendaftaran` tinyint(1) NOT NULL DEFAULT 0,
  `dok_surat_pernyataan` tinyint(1) NOT NULL DEFAULT 0,
  `dok_bukti_pembayaran` tinyint(1) NOT NULL DEFAULT 0,
  `dok_pasfoto` tinyint(1) NOT NULL DEFAULT 0,
  `waktu_checkin` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `checkin`
--

INSERT INTO `checkin` (`id_checkin`, `id_pendaftaran`, `id_pengurus`, `dok_bukti_pendaftaran`, `dok_surat_pernyataan`, `dok_bukti_pembayaran`, `dok_pasfoto`, `waktu_checkin`) VALUES
(1, 1, 1, 1, 1, 1, 1, '2026-07-10 08:30:00');

-- --------------------------------------------------------

--
-- Table structure for table `data_orang_tua`
--

CREATE TABLE `data_orang_tua` (
  `id_ortu` int(10) UNSIGNED NOT NULL,
  `id_pendaftaran` int(10) UNSIGNED NOT NULL,
  `nama_ayah` varchar(120) NOT NULL,
  `pekerjaan_ayah` varchar(100) NOT NULL,
  `nama_ibu` varchar(120) NOT NULL,
  `pekerjaan_ibu` varchar(100) NOT NULL,
  `alamat_orang_tua` varchar(255) NOT NULL,
  `sama_dengan_alamat_mahasantri` tinyint(1) NOT NULL DEFAULT 1,
  `no_whatsapp_wali` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `data_orang_tua`
--

INSERT INTO `data_orang_tua` (`id_ortu`, `id_pendaftaran`, `nama_ayah`, `pekerjaan_ayah`, `nama_ibu`, `pekerjaan_ibu`, `alamat_orang_tua`, `sama_dengan_alamat_mahasantri`, `no_whatsapp_wali`) VALUES
(1, 1, 'Budi Santoso', 'Wiraswasta', 'Siti Aminah', 'Guru', 'Jl. Ketintang Baru No. 12, Surabaya', 1, '081234567801'),
(2, 2, 'Hidayatullah', 'Karyawan Swasta', 'Nurul Hasanah', 'Ibu Rumah Tangga', 'Jl. Pahlawan No. 45, Sidoarjo', 1, '081234567802'),
(5, 5, 'edi', 'karyawan swasta', 'marhama', 'irt', 'krian', 1, '0898765435');

-- --------------------------------------------------------

--
-- Table structure for table `draf_formulir`
--

CREATE TABLE `draf_formulir` (
  `id_draf` int(10) UNSIGNED NOT NULL,
  `id_pengguna` int(10) UNSIGNED NOT NULL,
  `id_periode` int(10) UNSIGNED NOT NULL,
  `jalur_pendaftaran` enum('BARU','LAMA') NOT NULL DEFAULT 'BARU',
  `langkah_terakhir` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `data_draf` longtext NOT NULL,
  `diperbarui_pada` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gedung`
--

CREATE TABLE `gedung` (
  `id_gedung` int(10) UNSIGNED NOT NULL,
  `kode_gedung` varchar(20) NOT NULL,
  `nama_gedung` varchar(100) NOT NULL,
  `jenis_asrama` enum('PUTRA','PUTRI') NOT NULL,
  `jumlah_lantai` tinyint(3) UNSIGNED NOT NULL DEFAULT 4,
  `kapasitas_total` int(10) UNSIGNED NOT NULL DEFAULT 100
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `gedung`
--

INSERT INTO `gedung` (`id_gedung`, `kode_gedung`, `nama_gedung`, `jenis_asrama`, `jumlah_lantai`, `kapasitas_total`) VALUES
(3, 'GD-A', 'Gedung A', 'PUTRA', 3, 90),
(4, 'GD-B', 'Gedung B', 'PUTRA', 4, 80),
(5, 'GD-C', 'Gedung C', 'PUTRI', 3, 90),
(6, 'GD-D', 'Gedung D', 'PUTRI', 4, 80);

-- --------------------------------------------------------

--
-- Table structure for table `kamar`
--

CREATE TABLE `kamar` (
  `id_kamar` int(10) UNSIGNED NOT NULL,
  `id_gedung` int(10) UNSIGNED NOT NULL,
  `nomor_kamar` varchar(25) NOT NULL,
  `lantai` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `kapasitas` tinyint(3) UNSIGNED NOT NULL DEFAULT 4
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kamar`
--

INSERT INTO `kamar` (`id_kamar`, `id_gedung`, `nomor_kamar`, `lantai`, `kapasitas`) VALUES
(5, 3, 'A-101', 1, 8),
(6, 3, 'A-102', 1, 8),
(7, 3, 'A-103', 1, 8),
(8, 4, 'B-101', 1, 8),
(9, 5, 'C-101', 1, 8),
(10, 5, 'C-102', 1, 8),
(11, 6, 'D-101', 1, 8);

-- --------------------------------------------------------

--
-- Table structure for table `kemampuan_mahasantri`
--

CREATE TABLE `kemampuan_mahasantri` (
  `id_kemampuan` int(10) UNSIGNED NOT NULL,
  `id_pendaftaran` int(10) UNSIGNED NOT NULL,
  `bahasa_arab` varchar(30) NOT NULL,
  `bahasa_inggris` varchar(30) NOT NULL,
  `baca_alquran` enum('SANGAT_BAIK','BAIK','CUKUP','KURANG','SANGAT_KURANG') NOT NULL DEFAULT 'BAIK',
  `hafalan_alquran` varchar(60) NOT NULL,
  `prestasi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kemampuan_mahasantri`
--

INSERT INTO `kemampuan_mahasantri` (`id_kemampuan`, `id_pendaftaran`, `bahasa_arab`, `bahasa_inggris`, `baca_alquran`, `hafalan_alquran`, `prestasi`) VALUES
(1, 1, 'Menengah', 'Menengah', 'BAIK', '2 Juz', 'Juara 2 Lomba Karya Tulis Ilmiah'),
(2, 2, 'Mahir', 'Menengah', 'SANGAT_BAIK', '5 Juz', 'Khatam Al-Qur\'an & Tahfidz'),
(5, 5, 'Kurang', 'Baik', 'BAIK', 'Juz 30', 'baik');

-- --------------------------------------------------------

--
-- Table structure for table `kuota`
--

CREATE TABLE `kuota` (
  `id_kuota` int(10) UNSIGNED NOT NULL,
  `id_periode` int(10) UNSIGNED NOT NULL,
  `kategori_pendaftar` varchar(16) NOT NULL,
  `jenis_asrama` varchar(10) NOT NULL,
  `jumlah_kuota` smallint(6) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kuota`
--

INSERT INTO `kuota` (`id_kuota`, `id_periode`, `kategori_pendaftar`, `jenis_asrama`, `jumlah_kuota`) VALUES
(1, 1, 'BARU', 'PUTRA', 150),
(2, 1, 'BARU', 'PUTRI', 150),
(3, 1, 'LAMA', 'PUTRA', 20),
(4, 1, 'LAMA', 'PUTRI', 20),
(5, 2, 'BARU', 'PUTRA', 150),
(6, 2, 'BARU', 'PUTRI', 150),
(7, 2, 'LAMA', 'PUTRA', 20),
(8, 2, 'LAMA', 'PUTRI', 20);

-- --------------------------------------------------------

--
-- Table structure for table `log_callback_gateway`
--

CREATE TABLE `log_callback_gateway` (
  `id_callback` bigint(20) UNSIGNED NOT NULL,
  `nomor_va` varchar(24) NOT NULL,
  `referensi_transaksi` varchar(100) NOT NULL,
  `nominal` decimal(12,2) NOT NULL,
  `waktu_transaksi` datetime NOT NULL,
  `signature` varchar(255) NOT NULL,
  `signature_valid` tinyint(1) NOT NULL DEFAULT 0,
  `payload` text NOT NULL,
  `status_proses` varchar(20) NOT NULL DEFAULT 'DITERIMA',
  `keterangan` varchar(255) DEFAULT NULL,
  `waktu_terima` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `log_callback_gateway`
--

INSERT INTO `log_callback_gateway` (`id_callback`, `nomor_va`, `referensi_transaksi`, `nominal`, `waktu_transaksi`, `signature`, `signature_valid`, `payload`, `status_proses`, `keterangan`, `waktu_terima`) VALUES
(1, '9880070203260110', 'TRX-2026-07-0412', 5000000.00, '2026-07-07 10:28:00', 'sha256_valid_token_001', 1, '{\"va\":\"9880070203260110\",\"amount\":5000000}', 'DIPROSES', 'DP Tahap 1 terverifikasi', '2026-11-26 19:41:04'),
(2, '9880070203260288', 'TRX-2026-06-0288', 5000000.00, '2026-06-27 11:15:00', 'sha256_valid_token_002', 1, '{\"va\":\"9880070203260288\",\"amount\":5000000}', 'DIPROSES', 'DP Tahap 1 terverifikasi', '2026-11-26 19:41:04'),
(3, '9880070203260288', 'TRX-2026-07-0391', 3000000.00, '2026-07-07 09:47:00', 'sha256_valid_token_003', 1, '{\"va\":\"9880070203260288\",\"amount\":3000000}', 'DIPROSES', 'Pelunasan Tahap 2 terverifikasi', '2026-11-26 19:41:04'),
(4, '9880070203260214', 'TRX-2026-06-0214', 5000000.00, '2026-06-28 15:10:00', 'sha256_valid_token_004', 1, '{\"va\":\"9880070203260214\",\"amount\":5000000}', 'DIPROSES', 'DP Tahap 1 terverifikasi', '2026-11-26 19:41:04');

-- --------------------------------------------------------

--
-- Table structure for table `mahasantri`
--

CREATE TABLE `mahasantri` (
  `id_mahasantri` int(10) UNSIGNED NOT NULL,
  `id_pengguna` int(10) UNSIGNED NOT NULL,
  `nim` varchar(25) DEFAULT NULL,
  `nama_lengkap` varchar(120) NOT NULL,
  `tempat_lahir` varchar(80) NOT NULL,
  `tgl_lahir` date NOT NULL,
  `alamat_domisili` varchar(255) NOT NULL,
  `no_whatsapp` varchar(20) NOT NULL,
  `fakultas` varchar(100) NOT NULL,
  `program_studi` varchar(100) NOT NULL,
  `jalur_masuk` varchar(50) NOT NULL,
  `semester` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `pernah_mukim` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `mahasantri`
--

INSERT INTO `mahasantri` (`id_mahasantri`, `id_pengguna`, `nim`, `nama_lengkap`, `tempat_lahir`, `tgl_lahir`, `alamat_domisili`, `no_whatsapp`, `fakultas`, `program_studi`, `jalur_masuk`, `semester`, `pernah_mukim`) VALUES
(1, 2, NULL, 'RAYHAN PRATAMA', 'Surabaya', '2007-08-14', 'Jl. Ketintang Baru No. 12, Surabaya', '081234567891', 'Sains dan Teknologi', 'Sistem Informasi', 'SNBT', 1, 0),
(2, 3, '06040124088', 'AHMAD SYARIF HIDAYATULLAH', 'Sidoarjo', '2005-04-21', 'Jl. Pahlawan No. 45, Sidoarjo', '081234567892', 'Adab dan Humaniora', 'Sejarah Peradaban Islam', 'Reguler (Lama)', 3, 0),
(3, 6, '09876545678', 'Edinda Ayunisa Rahma', 'sidoarjo', '2007-03-23', 'krian', '0899876543', 'fst', 'sistem informasi', 'SNBT', 1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `version` varchar(255) NOT NULL,
  `class` varchar(255) NOT NULL,
  `group` varchar(255) NOT NULL,
  `namespace` varchar(255) NOT NULL,
  `time` int(11) NOT NULL,
  `batch` int(11) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `version`, `class`, `group`, `namespace`, `time`, `batch`) VALUES
(1, '2026-11-26-000001', 'App\\Database\\Migrations\\CreateMahadSchema', 'default', 'App', 1795704169, 1),
(2, '2026-11-26-000002', 'App\\Database\\Migrations\\RestorePendaftaranColumns', 'default', 'App', 1795707397, 2),
(3, '2026-11-26-000003', 'App\\Database\\Migrations\\RestoreVirtualAccountErrorColumn', 'default', 'App', 1795707484, 3),
(4, '2026-11-26-000004', 'App\\Database\\Migrations\\NormalizeAuditTrailColumns', 'default', 'App', 1795707781, 4);

-- --------------------------------------------------------

--
-- Table structure for table `notifikasi_email`
--

CREATE TABLE `notifikasi_email` (
  `id_notifikasi` int(10) UNSIGNED NOT NULL,
  `id_pengguna` int(10) UNSIGNED DEFAULT NULL,
  `id_pendaftaran` int(10) UNSIGNED DEFAULT NULL,
  `jenis_notifikasi` varchar(40) NOT NULL,
  `kanal` varchar(30) NOT NULL DEFAULT 'EMAIL_APP',
  `email_tujuan` varchar(100) NOT NULL,
  `subjek` varchar(180) NOT NULL,
  `isi_pesan` text NOT NULL,
  `status_kirim` enum('PENDING','TERKIRIM','GAGAL') NOT NULL DEFAULT 'TERKIRIM',
  `sudah_dibaca` tinyint(1) NOT NULL DEFAULT 0,
  `waktu_dibuat` datetime NOT NULL,
  `waktu_kirim` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pembatalan`
--

CREATE TABLE `pembatalan` (
  `id_pembatalan` int(10) UNSIGNED NOT NULL,
  `id_pendaftaran` int(10) UNSIGNED NOT NULL,
  `id_pengguna` int(10) UNSIGNED DEFAULT NULL,
  `pemicu` enum('MAHASANTRI','SISTEM_24JAM','SISTEM_H3') NOT NULL DEFAULT 'MAHASANTRI',
  `alasan` varchar(255) NOT NULL,
  `waktu_peringatan_1` datetime DEFAULT NULL,
  `waktu_konfirmasi_final` datetime DEFAULT NULL,
  `waktu_pembatalan` datetime NOT NULL,
  `total_dibayar` decimal(12,2) NOT NULL DEFAULT 0.00,
  `nominal_hangus` decimal(12,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pembatalan`
--

INSERT INTO `pembatalan` (`id_pembatalan`, `id_pendaftaran`, `id_pengguna`, `pemicu`, `alasan`, `waktu_peringatan_1`, `waktu_konfirmasi_final`, `waktu_pembatalan`, `total_dibayar`, `nominal_hangus`) VALUES
(1, 5, 6, 'SISTEM_H3', 'Belum melunasi tagihan hingga batas waktu H-3 sebelum gelombang ditutup', '2026-11-26 15:43:59', '2026-11-26 15:43:59', '2026-11-26 15:43:59', 0.00, 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id_pembayaran` int(10) UNSIGNED NOT NULL,
  `id_va` int(10) UNSIGNED NOT NULL,
  `referensi_transaksi` varchar(60) NOT NULL,
  `jenis_pembayaran` enum('DP_TENTATIF','PELUNASAN','LUNAS_PENUH') NOT NULL,
  `kanal_pembayaran` varchar(60) NOT NULL DEFAULT 'BTN Virtual Account',
  `nominal` decimal(12,2) NOT NULL,
  `status_pembayaran` enum('MENUNGGU','TERVERIFIKASI','GAGAL') NOT NULL DEFAULT 'TERVERIFIKASI',
  `waktu_bayar` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pembayaran`
--

INSERT INTO `pembayaran` (`id_pembayaran`, `id_va`, `referensi_transaksi`, `jenis_pembayaran`, `kanal_pembayaran`, `nominal`, `status_pembayaran`, `waktu_bayar`) VALUES
(1, 1, 'TRX-BTN-20260705-001', 'LUNAS_PENUH', 'BTN Mobile Banking', 8000000.00, 'TERVERIFIKASI', '2026-07-05 09:30:00'),
(2, 2, 'TRX-BTN-20260706-002', 'DP_TENTATIF', 'BTN Mobile Banking', 5000000.00, 'TERVERIFIKASI', '2026-07-06 10:20:00');

-- --------------------------------------------------------

--
-- Table structure for table `pendaftaran`
--

CREATE TABLE `pendaftaran` (
  `id_pendaftaran` int(10) UNSIGNED NOT NULL,
  `nomor_registrasi` varchar(30) NOT NULL,
  `id_mahasantri` int(10) UNSIGNED NOT NULL,
  `id_periode` int(10) UNSIGNED NOT NULL,
  `kategori_pendaftar` enum('BARU','LAMA') NOT NULL,
  `jenis_asrama` enum('PUTRA','PUTRI') NOT NULL,
  `status_beasiswa` enum('BEASISWA','NON_BEASISWA') NOT NULL DEFAULT 'NON_BEASISWA',
  `setuju_pernyataan` tinyint(1) NOT NULL DEFAULT 1,
  `total_tagihan` decimal(12,2) NOT NULL DEFAULT 8000000.00,
  `status_pendaftaran` enum('TERDAFTAR','SLOT_TENTATIF','LUNAS','MUKIM_RESMI','TIDAK_MUKIM','DIBATALKAN') NOT NULL DEFAULT 'TERDAFTAR',
  `alasan_tidak_mukim` varchar(60) DEFAULT NULL,
  `waktu_daftar` datetime NOT NULL,
  `batas_pembayaran_pertama` datetime NOT NULL,
  `waktu_slot_tentatif` datetime DEFAULT NULL,
  `waktu_lunas` datetime DEFAULT NULL,
  `waktu_mukim_resmi` datetime DEFAULT NULL,
  `waktu_tidak_mukim` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pendaftaran`
--

INSERT INTO `pendaftaran` (`id_pendaftaran`, `nomor_registrasi`, `id_mahasantri`, `id_periode`, `kategori_pendaftar`, `jenis_asrama`, `status_beasiswa`, `setuju_pernyataan`, `total_tagihan`, `status_pendaftaran`, `alasan_tidak_mukim`, `waktu_daftar`, `batas_pembayaran_pertama`, `waktu_slot_tentatif`, `waktu_lunas`, `waktu_mukim_resmi`, `waktu_tidak_mukim`) VALUES
(1, 'REG-2026-10001', 1, 1, 'BARU', 'PUTRA', 'NON_BEASISWA', 1, 8000000.00, 'MUKIM_RESMI', NULL, '2026-07-05 09:05:00', '2026-07-06 09:05:00', '2026-07-05 09:30:00', '2026-07-05 09:30:00', '2026-07-05 09:30:00', NULL),
(2, 'REG-2026-10002', 2, 1, 'LAMA', 'PUTRA', 'NON_BEASISWA', 1, 8000000.00, 'SLOT_TENTATIF', NULL, '2026-07-06 10:05:00', '2026-07-07 10:05:00', '2026-07-06 10:20:00', NULL, NULL, NULL),
(5, 'REG-2026-40986', 3, 1, 'BARU', 'PUTRI', 'NON_BEASISWA', 1, 8000000.00, 'DIBATALKAN', NULL, '2026-11-26 15:39:10', '2026-11-27 15:39:10', NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `penempatan_kamar`
--

CREATE TABLE `penempatan_kamar` (
  `id_penempatan` int(10) UNSIGNED NOT NULL,
  `id_pendaftaran` int(10) UNSIGNED NOT NULL,
  `id_kamar` int(10) UNSIGNED NOT NULL,
  `id_pengurus` int(10) UNSIGNED NOT NULL,
  `tgl_masuk` date NOT NULL,
  `tgl_keluar` date DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `penempatan_kamar`
--

INSERT INTO `penempatan_kamar` (`id_penempatan`, `id_pendaftaran`, `id_kamar`, `id_pengurus`, `tgl_masuk`, `tgl_keluar`, `keterangan`) VALUES
(1, 1, 5, 1, '2026-07-10', NULL, 'Penempatan awal Gelombang I');

-- --------------------------------------------------------

--
-- Table structure for table `pengguna`
--

CREATE TABLE `pengguna` (
  `id_pengguna` int(10) UNSIGNED NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `peran` enum('MAHASANTRI','PENGURUS') NOT NULL DEFAULT 'MAHASANTRI',
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `login_terakhir` datetime DEFAULT NULL,
  `dibuat_pada` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengguna`
--

INSERT INTO `pengguna` (`id_pengguna`, `email`, `password_hash`, `peran`, `status_aktif`, `login_terakhir`, `dibuat_pada`) VALUES
(1, 'pengurus@mahad.uinsa.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'PENGURUS', 1, NULL, '2026-07-01 08:00:00'),
(2, 'rayhan@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'MAHASANTRI', 1, NULL, '2026-07-05 09:00:00'),
(3, 'ahmad.syarif@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'MAHASANTRI', 1, NULL, '2026-07-06 10:00:00'),
(6, 'dinda@gmail.com', '$2y$10$IlbKmhEsJGjowsk9oUXQHe/tVSfJl4FOs243ufh0ZN505IL/t/s7e', 'MAHASANTRI', 1, NULL, '2026-11-26 15:39:10');

-- --------------------------------------------------------

--
-- Table structure for table `pengurus`
--

CREATE TABLE `pengurus` (
  `id_pengurus` int(10) UNSIGNED NOT NULL,
  `id_pengguna` int(10) UNSIGNED NOT NULL,
  `nip_nidn` varchar(30) DEFAULT NULL,
  `nama_lengkap` varchar(120) NOT NULL,
  `jabatan` varchar(80) NOT NULL,
  `no_whatsapp` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengurus`
--

INSERT INTO `pengurus` (`id_pengurus`, `id_pengguna`, `nip_nidn`, `nama_lengkap`, `jabatan`, `no_whatsapp`) VALUES
(1, 1, '198805122015031002', 'Bahtiyar Rifa\'i, M.Pd.I', 'Koordinator Asrama Putra', '085731581321');

-- --------------------------------------------------------

--
-- Table structure for table `periode_pendaftaran`
--

CREATE TABLE `periode_pendaftaran` (
  `id_periode` int(10) UNSIGNED NOT NULL,
  `nama_periode` varchar(100) NOT NULL,
  `tahun_ajaran` varchar(20) NOT NULL,
  `gelombang_ke` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `tgl_buka` date NOT NULL,
  `tgl_tutup` date NOT NULL,
  `tgl_buka_pembayaran` date NOT NULL,
  `tgl_tutup_pembayaran` date NOT NULL,
  `tgl_tenggat_pelunasan` date NOT NULL,
  `biaya_total` decimal(12,2) NOT NULL DEFAULT 8000000.00,
  `biaya_dp_minimal` decimal(12,2) NOT NULL DEFAULT 5000000.00,
  `kuota_maks_lama` int(10) UNSIGNED NOT NULL DEFAULT 40,
  `link_grup_wa` varchar(255) DEFAULT NULL,
  `status_periode` enum('BELUM_DIBUKA','DIBUKA','DITUTUP') NOT NULL DEFAULT 'DIBUKA'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `periode_pendaftaran`
--

INSERT INTO `periode_pendaftaran` (`id_periode`, `nama_periode`, `tahun_ajaran`, `gelombang_ke`, `tgl_buka`, `tgl_tutup`, `tgl_buka_pembayaran`, `tgl_tutup_pembayaran`, `tgl_tenggat_pelunasan`, `biaya_total`, `biaya_dp_minimal`, `kuota_maks_lama`, `link_grup_wa`, `status_periode`) VALUES
(1, 'Gelombang I - TA 2026/2027', '2026/2027', 1, '2026-06-22', '2026-07-22', '2026-06-22', '2026-07-22', '2026-07-19', 8000000.00, 5000000.00, 40, 'https://chat.whatsapp.com/mahad-uinsa-2026', 'DITUTUP'),
(2, 'Gelombang II - TA 2026/2027', '2026/2027', 2, '2026-07-29', '2026-08-06', '2026-07-29', '2026-08-06', '2026-08-03', 8000000.00, 5000000.00, 40, 'https://chat.whatsapp.com/mahad-uinsa-2026-g2', 'DITUTUP');

-- --------------------------------------------------------

--
-- Table structure for table `token_reset_password`
--

CREATE TABLE `token_reset_password` (
  `id_token` int(10) UNSIGNED NOT NULL,
  `id_pengguna` int(10) UNSIGNED NOT NULL,
  `token_hash` varchar(255) NOT NULL,
  `waktu_kedaluwarsa` datetime NOT NULL,
  `waktu_digunakan` datetime DEFAULT NULL,
  `dibuat_pada` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `virtual_account`
--

CREATE TABLE `virtual_account` (
  `id_va` int(10) UNSIGNED NOT NULL,
  `id_pendaftaran` int(10) UNSIGNED NOT NULL,
  `bank` varchar(30) NOT NULL DEFAULT 'BTN',
  `nomor_va` varchar(30) NOT NULL,
  `status_va` enum('AKTIF','NONAKTIF','KEDALUWARSA') NOT NULL DEFAULT 'AKTIF',
  `referensi_gateway` varchar(100) DEFAULT NULL,
  `waktu_terbit` datetime NOT NULL,
  `pesan_error` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `virtual_account`
--

INSERT INTO `virtual_account` (`id_va`, `id_pendaftaran`, `bank`, `nomor_va`, `status_va`, `referensi_gateway`, `waktu_terbit`, `pesan_error`) VALUES
(1, 1, 'BTN', '900126000010001', 'AKTIF', NULL, '2026-07-05 09:05:00', NULL),
(2, 2, 'BTN', '900126000010002', 'AKTIF', NULL, '2026-07-06 10:05:00', NULL),
(3, 5, 'BTN', '9880070286269955', 'NONAKTIF', 'GW-BTN-65297DCE', '2026-11-26 15:39:11', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_trail`
--
ALTER TABLE `audit_trail`
  ADD PRIMARY KEY (`id_audit`),
  ADD KEY `idx_audit_pengguna` (`id_pengguna`);

--
-- Indexes for table `berkas_pendaftaran`
--
ALTER TABLE `berkas_pendaftaran`
  ADD PRIMARY KEY (`id_berkas`),
  ADD KEY `idx_berkas_pendaftaran` (`id_pendaftaran`);

--
-- Indexes for table `checkin`
--
ALTER TABLE `checkin`
  ADD PRIMARY KEY (`id_checkin`),
  ADD UNIQUE KEY `uq_checkin_pendaftaran` (`id_pendaftaran`),
  ADD KEY `idx_checkin_pengurus` (`id_pengurus`);

--
-- Indexes for table `data_orang_tua`
--
ALTER TABLE `data_orang_tua`
  ADD PRIMARY KEY (`id_ortu`),
  ADD UNIQUE KEY `uq_ortu_pendaftaran` (`id_pendaftaran`);

--
-- Indexes for table `draf_formulir`
--
ALTER TABLE `draf_formulir`
  ADD PRIMARY KEY (`id_draf`),
  ADD KEY `idx_draf_pengguna` (`id_pengguna`),
  ADD KEY `idx_draf_periode` (`id_periode`);

--
-- Indexes for table `gedung`
--
ALTER TABLE `gedung`
  ADD PRIMARY KEY (`id_gedung`),
  ADD UNIQUE KEY `uq_gedung_kode` (`kode_gedung`);

--
-- Indexes for table `kamar`
--
ALTER TABLE `kamar`
  ADD PRIMARY KEY (`id_kamar`),
  ADD KEY `idx_kamar_gedung` (`id_gedung`);

--
-- Indexes for table `kemampuan_mahasantri`
--
ALTER TABLE `kemampuan_mahasantri`
  ADD PRIMARY KEY (`id_kemampuan`),
  ADD UNIQUE KEY `uq_kemampuan_pendaftaran` (`id_pendaftaran`);

--
-- Indexes for table `kuota`
--
ALTER TABLE `kuota`
  ADD PRIMARY KEY (`id_kuota`),
  ADD UNIQUE KEY `uq_kuota_periode_kategori_asrama` (`id_periode`,`kategori_pendaftar`,`jenis_asrama`);

--
-- Indexes for table `log_callback_gateway`
--
ALTER TABLE `log_callback_gateway`
  ADD PRIMARY KEY (`id_callback`),
  ADD KEY `idx_callback_nomor_va` (`nomor_va`),
  ADD KEY `idx_callback_ref` (`referensi_transaksi`);

--
-- Indexes for table `mahasantri`
--
ALTER TABLE `mahasantri`
  ADD PRIMARY KEY (`id_mahasantri`),
  ADD KEY `idx_mahasantri_pengguna` (`id_pengguna`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifikasi_email`
--
ALTER TABLE `notifikasi_email`
  ADD PRIMARY KEY (`id_notifikasi`),
  ADD KEY `idx_notif_pengguna` (`id_pengguna`),
  ADD KEY `idx_notif_pendaftaran` (`id_pendaftaran`);

--
-- Indexes for table `pembatalan`
--
ALTER TABLE `pembatalan`
  ADD PRIMARY KEY (`id_pembatalan`),
  ADD UNIQUE KEY `uq_batal_pendaftaran` (`id_pendaftaran`),
  ADD KEY `idx_batal_pengguna` (`id_pengguna`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD UNIQUE KEY `uq_bayar_referensi` (`referensi_transaksi`),
  ADD KEY `idx_bayar_va` (`id_va`);

--
-- Indexes for table `pendaftaran`
--
ALTER TABLE `pendaftaran`
  ADD PRIMARY KEY (`id_pendaftaran`),
  ADD UNIQUE KEY `uq_pendaftaran_noreg` (`nomor_registrasi`),
  ADD KEY `idx_pendaftaran_mahasantri` (`id_mahasantri`),
  ADD KEY `idx_pendaftaran_periode` (`id_periode`);

--
-- Indexes for table `penempatan_kamar`
--
ALTER TABLE `penempatan_kamar`
  ADD PRIMARY KEY (`id_penempatan`),
  ADD UNIQUE KEY `uq_penempatan_pendaftaran` (`id_pendaftaran`),
  ADD KEY `idx_penempatan_kamar` (`id_kamar`),
  ADD KEY `idx_penempatan_pengurus` (`id_pengurus`);

--
-- Indexes for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id_pengguna`),
  ADD UNIQUE KEY `uq_pengguna_email` (`email`);

--
-- Indexes for table `pengurus`
--
ALTER TABLE `pengurus`
  ADD PRIMARY KEY (`id_pengurus`),
  ADD KEY `idx_pengurus_pengguna` (`id_pengguna`);

--
-- Indexes for table `periode_pendaftaran`
--
ALTER TABLE `periode_pendaftaran`
  ADD PRIMARY KEY (`id_periode`);

--
-- Indexes for table `token_reset_password`
--
ALTER TABLE `token_reset_password`
  ADD PRIMARY KEY (`id_token`),
  ADD KEY `idx_token_pengguna` (`id_pengguna`);

--
-- Indexes for table `virtual_account`
--
ALTER TABLE `virtual_account`
  ADD PRIMARY KEY (`id_va`),
  ADD UNIQUE KEY `uq_va_pendaftaran` (`id_pendaftaran`),
  ADD UNIQUE KEY `uq_va_nomor` (`nomor_va`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_trail`
--
ALTER TABLE `audit_trail`
  MODIFY `id_audit` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `berkas_pendaftaran`
--
ALTER TABLE `berkas_pendaftaran`
  MODIFY `id_berkas` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `checkin`
--
ALTER TABLE `checkin`
  MODIFY `id_checkin` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `data_orang_tua`
--
ALTER TABLE `data_orang_tua`
  MODIFY `id_ortu` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `draf_formulir`
--
ALTER TABLE `draf_formulir`
  MODIFY `id_draf` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gedung`
--
ALTER TABLE `gedung`
  MODIFY `id_gedung` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `kamar`
--
ALTER TABLE `kamar`
  MODIFY `id_kamar` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `kemampuan_mahasantri`
--
ALTER TABLE `kemampuan_mahasantri`
  MODIFY `id_kemampuan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `kuota`
--
ALTER TABLE `kuota`
  MODIFY `id_kuota` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `log_callback_gateway`
--
ALTER TABLE `log_callback_gateway`
  MODIFY `id_callback` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `mahasantri`
--
ALTER TABLE `mahasantri`
  MODIFY `id_mahasantri` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `notifikasi_email`
--
ALTER TABLE `notifikasi_email`
  MODIFY `id_notifikasi` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pembatalan`
--
ALTER TABLE `pembatalan`
  MODIFY `id_pembatalan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id_pembayaran` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `pendaftaran`
--
ALTER TABLE `pendaftaran`
  MODIFY `id_pendaftaran` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `penempatan_kamar`
--
ALTER TABLE `penempatan_kamar`
  MODIFY `id_penempatan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id_pengguna` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `pengurus`
--
ALTER TABLE `pengurus`
  MODIFY `id_pengurus` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `periode_pendaftaran`
--
ALTER TABLE `periode_pendaftaran`
  MODIFY `id_periode` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `token_reset_password`
--
ALTER TABLE `token_reset_password`
  MODIFY `id_token` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `virtual_account`
--
ALTER TABLE `virtual_account`
  MODIFY `id_va` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_trail`
--
ALTER TABLE `audit_trail`
  ADD CONSTRAINT `fk_audit_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `berkas_pendaftaran`
--
ALTER TABLE `berkas_pendaftaran`
  ADD CONSTRAINT `fk_berkas_pendaftaran` FOREIGN KEY (`id_pendaftaran`) REFERENCES `pendaftaran` (`id_pendaftaran`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `checkin`
--
ALTER TABLE `checkin`
  ADD CONSTRAINT `fk_checkin_pendaftaran` FOREIGN KEY (`id_pendaftaran`) REFERENCES `pendaftaran` (`id_pendaftaran`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_checkin_pengurus` FOREIGN KEY (`id_pengurus`) REFERENCES `pengurus` (`id_pengurus`) ON UPDATE CASCADE;

--
-- Constraints for table `data_orang_tua`
--
ALTER TABLE `data_orang_tua`
  ADD CONSTRAINT `fk_ortu_pendaftaran` FOREIGN KEY (`id_pendaftaran`) REFERENCES `pendaftaran` (`id_pendaftaran`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `draf_formulir`
--
ALTER TABLE `draf_formulir`
  ADD CONSTRAINT `fk_draf_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_draf_periode` FOREIGN KEY (`id_periode`) REFERENCES `periode_pendaftaran` (`id_periode`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `kamar`
--
ALTER TABLE `kamar`
  ADD CONSTRAINT `fk_kamar_gedung` FOREIGN KEY (`id_gedung`) REFERENCES `gedung` (`id_gedung`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `kemampuan_mahasantri`
--
ALTER TABLE `kemampuan_mahasantri`
  ADD CONSTRAINT `fk_kemampuan_pendaftaran` FOREIGN KEY (`id_pendaftaran`) REFERENCES `pendaftaran` (`id_pendaftaran`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `kuota`
--
ALTER TABLE `kuota`
  ADD CONSTRAINT `fk_kuota_periode` FOREIGN KEY (`id_periode`) REFERENCES `periode_pendaftaran` (`id_periode`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `mahasantri`
--
ALTER TABLE `mahasantri`
  ADD CONSTRAINT `fk_mahasantri_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `notifikasi_email`
--
ALTER TABLE `notifikasi_email`
  ADD CONSTRAINT `fk_notif_pendaftaran` FOREIGN KEY (`id_pendaftaran`) REFERENCES `pendaftaran` (`id_pendaftaran`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_notif_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `pembatalan`
--
ALTER TABLE `pembatalan`
  ADD CONSTRAINT `fk_batal_pendaftaran` FOREIGN KEY (`id_pendaftaran`) REFERENCES `pendaftaran` (`id_pendaftaran`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_batal_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `fk_bayar_va` FOREIGN KEY (`id_va`) REFERENCES `virtual_account` (`id_va`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pendaftaran`
--
ALTER TABLE `pendaftaran`
  ADD CONSTRAINT `fk_daftar_mahasantri` FOREIGN KEY (`id_mahasantri`) REFERENCES `mahasantri` (`id_mahasantri`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_daftar_periode` FOREIGN KEY (`id_periode`) REFERENCES `periode_pendaftaran` (`id_periode`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `penempatan_kamar`
--
ALTER TABLE `penempatan_kamar`
  ADD CONSTRAINT `fk_penempatan_kamar` FOREIGN KEY (`id_kamar`) REFERENCES `kamar` (`id_kamar`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_penempatan_pendaftaran` FOREIGN KEY (`id_pendaftaran`) REFERENCES `pendaftaran` (`id_pendaftaran`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_penempatan_pengurus` FOREIGN KEY (`id_pengurus`) REFERENCES `pengurus` (`id_pengurus`) ON UPDATE CASCADE;

--
-- Constraints for table `pengurus`
--
ALTER TABLE `pengurus`
  ADD CONSTRAINT `fk_pengurus_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `token_reset_password`
--
ALTER TABLE `token_reset_password`
  ADD CONSTRAINT `fk_token_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `virtual_account`
--
ALTER TABLE `virtual_account`
  ADD CONSTRAINT `fk_va_pendaftaran` FOREIGN KEY (`id_pendaftaran`) REFERENCES `pendaftaran` (`id_pendaftaran`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
