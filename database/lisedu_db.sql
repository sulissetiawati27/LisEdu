-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 03 Des 2026 pada 11.01
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `lisedu_db`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `aktivitas_pembelajaran`
--

CREATE TABLE `aktivitas_pembelajaran` (
  `id` int(11) NOT NULL,
  `id_kelas` int(11) NOT NULL,
  `id_mk` int(11) NOT NULL,
  `id_dosen` int(11) NOT NULL,
  `tipe_aktivitas` enum('tugas','kuis','presensi','pengumuman') DEFAULT 'tugas',
  `judul` varchar(200) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `deadline` datetime DEFAULT NULL,
  `bobot` int(11) DEFAULT 15,
  `status` enum('aktif','selesai','draft') DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `aktivitas_pembelajaran`
--

INSERT INTO `aktivitas_pembelajaran` (`id`, `id_kelas`, `id_mk`, `id_dosen`, `tipe_aktivitas`, `judul`, `deskripsi`, `deadline`, `bobot`, `status`, `created_at`) VALUES
(1, 2, 2, 3, 'tugas', 'Tugas 03: Normalisasi Database LisEdu', 'Lakukan dekomposisi tabel hingga bentuk normal ketiga (3NF) dari studi kasus transaksi akademik kampus LisEdu.', '2026-11-12 22:48:50', 15, 'aktif', '2026-11-11 15:48:50'),
(2, 1, 1, 2, 'kuis', 'Kuis 02: Software Architecture & Design Patterns', 'Evaluasi pemahaman materi pertemuan 5 sampai 7. Format pilihan ganda dan studi kasus singkat.', '2026-11-14 22:48:50', 10, 'aktif', '2026-11-11 15:48:50'),
(3, 1, 1, 2, 'presensi', 'Presensi Sesi Kuliah Pertemuan 8 - Rekayasa Perangkat Lunak', 'Scan QR Code atau konfirmasi presensi kehadiran ruang lab rekayasa 302.', '2026-11-11 22:48:50', 5, 'aktif', '2026-11-11 15:48:50');

-- --------------------------------------------------------

--
-- Struktur dari tabel `dosen`
--

CREATE TABLE `dosen` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `nidn` varchar(30) NOT NULL,
  `nama_dosen` varchar(150) NOT NULL,
  `email` varchar(100) NOT NULL,
  `no_hp` varchar(25) DEFAULT NULL,
  `prodi` varchar(100) NOT NULL DEFAULT 'Teknik Informatika',
  `status_dosen` enum('Aktif','Cuti','Tugas Belajar') DEFAULT 'Aktif',
  `foto` varchar(255) DEFAULT 'default-avatar.png',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `dosen`
--

INSERT INTO `dosen` (`id`, `user_id`, `nidn`, `nama_dosen`, `email`, `no_hp`, `prodi`, `status_dosen`, `foto`, `created_at`) VALUES
(1, 2, '0412088500', 'Dr. Sarah Oktaviani, M.Cs.', 'dr.sarah@lisedu.ac.id', '081234567890', 'Teknik Informatika', 'Aktif', 'sarah.png', '2026-11-11 15:48:50'),
(2, 3, '0412088501', 'Dr. Hendra Saputra, M.T.', 'hendra@lisedu.ac.id', '081234567891', 'Teknik Informatika', 'Aktif', 'hendra.png', '2026-11-11 15:48:50'),
(3, 4, '0412088502', 'Prof. Retno Wahyuni, Ph.D.', 'retno@lisedu.ac.id', '081234567892', 'Teknik Informatika', 'Aktif', 'retno.png', '2026-11-11 15:48:50'),
(4, 5, '0412088503', 'Fajar Nugraha, S.Kom., M.Cs.', 'fajar@lisedu.ac.id', '081234567893', 'Teknik Informatika', 'Aktif', 'fajar.png', '2026-11-11 15:48:50'),
(5, 6, '0412088504', 'Siti Nurhaliza, M.Ds.', 'siti@lisedu.ac.id', '081234567894', 'Teknik Informatika', 'Aktif', 'siti.png', '2026-11-11 15:48:50'),
(6, 11, '0412088505', 'Adrian Sahputra, S.Kom. M.Kom', 'adrian@lisedu.ac.id', '081234567895', 'Teknik Informatika', 'Aktif', 'default-avatar.png', '2026-12-02 23:54:56');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kategori`
--

CREATE TABLE `kategori` (
  `id` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `kategori`
--

INSERT INTO `kategori` (`id`, `nama_kategori`, `deskripsi`, `created_at`) VALUES
(1, 'Rekayasa Perangkat Lunak', 'Bidang keilmuan analisis, perancangan, dan pengembangan sistem perangkat lunak modern', '2026-11-11 15:48:50'),
(2, 'Sistem Basis Data', 'Pengelolaan struktur data, relasional, indexing query, dan arsitektur database skala besar', '2026-11-11 15:48:50'),
(3, 'Pemrograman Komputer', 'Bahasa pemrograman berorientasi objek, web fullstack, dan algoritma terapan', '2026-11-11 15:48:50'),
(4, 'Desain & Antarmuka', 'Interaksi manusia dan komputer, pengalaman pengguna (UX), dan antarmuka visual (UI)', '2026-11-11 15:48:50'),
(7, 'Jaringan Komputer', 'Konsep jaringan, protokol komunikasi, konfigurasi perangkat jaringan, dan administrasi jaringan', '2026-12-02 23:25:22'),
(11, 'Manajemen Proyek dan Bisnis TI', 'Perencanaan, estimasi, dan pengelolaan proyek TI, serta kewirausahaan berbasis teknologi', '2026-12-02 23:42:30');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kelas`
--

CREATE TABLE `kelas` (
  `id` int(11) NOT NULL,
  `kode_kelas` varchar(30) NOT NULL,
  `nama_kelas` varchar(100) NOT NULL,
  `prodi` varchar(100) NOT NULL DEFAULT 'Teknik Informatika',
  `semester` int(11) NOT NULL DEFAULT 1,
  `tahun_akademik` varchar(30) NOT NULL DEFAULT '2024/2025 Genap',
  `id_dosen_pengampu` int(11) DEFAULT NULL,
  `id_mk` int(11) DEFAULT NULL,
  `hari` varchar(20) DEFAULT 'Senin',
  `jam_mulai` time DEFAULT '08:00:00',
  `jam_selesai` time DEFAULT '10:30:00',
  `ruangan` varchar(100) DEFAULT 'Ruang Lab Rekayasa 302',
  `kuota` int(11) DEFAULT 45,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `kelas`
--

INSERT INTO `kelas` (`id`, `kode_kelas`, `nama_kelas`, `prodi`, `semester`, `tahun_akademik`, `id_dosen_pengampu`, `id_mk`, `hari`, `jam_mulai`, `jam_selesai`, `ruangan`, `kuota`, `created_at`) VALUES
(1, 'TI-04', 'TI-04 Teori & Lab (RPL)', 'Teknik Informatika', 4, '2024/2025 Genap', 2, 1, 'Senin', '08:00:00', '10:30:00', 'Ruang Lab Rekayasa 302', 45, '2026-11-11 15:48:50'),
(2, 'TI-04-BD', 'TI-04 Basis Data Lanjut', 'Teknik Informatika', 4, '2024/2025 Genap', 3, 2, 'Kamis', '13:00:00', '15:30:00', 'Ruang Teori 104', 40, '2026-11-11 15:48:50'),
(3, 'TI-04-PW', 'TI-04 Pemrograman Web Lanjut', 'Teknik Informatika', 4, '2024/2025 Genap', 4, 3, 'Rabu', '10:00:00', '12:30:00', 'Ruang Lab Komputasi B', 40, '2026-11-11 15:48:50'),
(4, 'TI-04-IMK', 'TI-04 Interaksi Manusia & Komputer', 'Teknik Informatika', 4, '2024/2025 Genap', 5, 4, 'Selasa', '08:00:00', '10:30:00', 'Studio Multimedia 2', 35, '2026-11-11 15:48:50'),
(5, 'TI-02', 'TI-02 Lab Komputasi A (PBO)', 'Teknik Informatika', 3, '2024/2025 Ganjil', 2, 5, 'Jumat', '09:00:00', '11:30:00', 'Lab Komputasi A', 38, '2026-11-11 15:48:50'),
(6, 'SI-01', 'SI-01 Analisis Sistem Informasi', 'Sistem Informasi', 4, '2024/2025 Genap', 1, 1, 'Selasa', '13:00:00', '15:30:00', 'Ruang Teori 201', 40, '2026-11-11 15:48:50'),
(7, 'TI-04-PW-B', 'TI-04 Pemrograman Web B', 'Teknik Informatika', 4, '2024/2025 Genap', 3, 3, 'Senin', '08:00:00', '10:30:00', 'Ruang Lab Rekayasa 302', 45, '2026-12-03 09:47:46');

-- --------------------------------------------------------

--
-- Struktur dari tabel `mahasiswa`
--

CREATE TABLE `mahasiswa` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `nim` varchar(30) NOT NULL,
  `nama_lengkap` varchar(150) NOT NULL,
  `email` varchar(100) NOT NULL,
  `jenis_kelamin` enum('L','P') DEFAULT 'P',
  `prodi` varchar(100) NOT NULL DEFAULT 'Teknik Informatika',
  `semester_aktif` int(11) NOT NULL DEFAULT 4,
  `id_kelas_aktif` int(11) DEFAULT NULL,
  `status_mahasiswa` enum('Aktif','Cuti','Lulus','Non-Aktif') DEFAULT 'Aktif',
  `ipk` decimal(3,2) DEFAULT 3.84,
  `foto` varchar(255) DEFAULT 'default-avatar.png',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `mahasiswa`
--

INSERT INTO `mahasiswa` (`id`, `user_id`, `nim`, `nama_lengkap`, `email`, `jenis_kelamin`, `prodi`, `semester_aktif`, `id_kelas_aktif`, `status_mahasiswa`, `ipk`, `foto`, `created_at`) VALUES
(1, 7, '2024010488', 'Nadia Aurelia Putri', 'nadia@student.lisedu.ac.id', 'P', 'Teknik Informatika', 4, 1, 'Aktif', 3.84, 'nadia.png', '2026-11-11 15:48:50'),
(2, 8, '2024010489', 'Dimas Pratama', 'dimas@student.lisedu.ac.id', 'L', 'Teknik Informatika', 4, 1, 'Aktif', 3.65, 'dimas.png', '2026-11-11 15:48:50'),
(3, 9, '2024010490', 'Anisa Rahmawati', 'anisa@student.lisedu.ac.id', 'P', 'Teknik Informatika', 4, 1, 'Aktif', 3.78, 'anisa.png', '2026-11-11 15:48:50'),
(4, 10, '2024010491', 'Adrian sayang sulis', 'adrian@student.lisedu.ac.id', 'L', 'Teknik Informatika', 4, 1, 'Aktif', 3.50, 'default-avatar.png', '2026-12-02 23:51:53'),
(5, 12, '2024010492', 'Sulis', 'sulis@student.lisedu.co.id', 'P', 'Teknik Informatika', 4, NULL, 'Aktif', 3.50, 'default-avatar.png', '2026-12-03 03:10:36');

-- --------------------------------------------------------

--
-- Struktur dari tabel `mata_kuliah`
--

CREATE TABLE `mata_kuliah` (
  `id` int(11) NOT NULL,
  `kode_mk` varchar(20) NOT NULL,
  `nama_mk` varchar(150) NOT NULL,
  `sks` int(11) NOT NULL DEFAULT 3,
  `semester` int(11) NOT NULL DEFAULT 1,
  `id_kategori` int(11) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `mata_kuliah`
--

INSERT INTO `mata_kuliah` (`id`, `kode_mk`, `nama_mk`, `sks`, `semester`, `id_kategori`, `deskripsi`, `created_at`) VALUES
(1, 'TIF401', 'Rekayasa Perangkat Lunak', 3, 4, 1, 'Mempelajari metodologi SDLC, agile development, clean architecture, MVP, MVVM, dan pengujian sistem.', '2026-11-11 15:48:50'),
(2, 'TIF402', 'Basis Data Lanjut', 3, 4, 2, 'Mempelajari normalisasi lanjutan, indexing, query optimization, relasional modeling, dan manajemen transaksi.', '2026-11-11 15:48:50'),
(3, 'TIF403', 'Pemrograman Web Lanjut', 3, 4, 3, 'Pengembangan aplikasi web berbasis arsitektur client-server, RESTful API, keamanan, dan deployment.', '2026-11-11 15:48:50'),
(4, 'TIF404', 'Interaksi Manusia & Komputer', 3, 4, 4, 'Prinsip desain antarmuka, usability testing, heuristik evaluasi, dan modern glassmorphic aesthetics.', '2026-11-11 15:48:50'),
(5, 'TIF301', 'Pemrograman Berorientasi Objek', 3, 3, 3, 'Konsep enkapsulasi, pewarisan, polimorfisme, dan interface dalam bahasa berorientasi objek.', '2026-11-11 15:48:50'),
(6, 'TIF201', 'Struktur Data & Algoritma', 3, 2, 3, 'Representasi array, linked list, tree, graph, serta analisis kompleksitas waktu Big-O.', '2026-11-11 15:48:50'),
(7, 'TIF101', 'Dasar Pemrograman', 3, 1, 3, 'Logika pemrograman dasar, tipe data, struktur kontrol alur, fungsi, dan algoritma prosedural.', '2026-11-11 15:48:50');

-- --------------------------------------------------------

--
-- Struktur dari tabel `materi_pembelajaran`
--

CREATE TABLE `materi_pembelajaran` (
  `id` int(11) NOT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `id_mk` int(11) NOT NULL,
  `id_dosen` int(11) NOT NULL,
  `judul_materi` varchar(200) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `tipe_file` enum('pdf','pptx','video_link','doc','zip') DEFAULT 'pdf',
  `file_path` varchar(255) DEFAULT NULL,
  `link_eksternal` varchar(255) DEFAULT NULL,
  `ukuran_file` varchar(30) DEFAULT '4.2 MB',
  `status` enum('publik','draft') DEFAULT 'publik',
  `diunduh_count` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `materi_pembelajaran`
--

INSERT INTO `materi_pembelajaran` (`id`, `id_kelas`, `id_mk`, `id_dosen`, `judul_materi`, `deskripsi`, `tipe_file`, `file_path`, `link_eksternal`, `ukuran_file`, `status`, `diunduh_count`, `created_at`) VALUES
(1, 1, 1, 2, 'Clean Architecture & Design Pattern MVP & MVVM', 'Modul Pertemuan 07: Pembahasan mendalam arsitektur perangkat lunak bersih, separation of concerns, pattern MVP dan MVVM pada aplikasi modern.', 'pdf', 'uploads/materi/modul_07_clean_architecture.pdf', NULL, '4.2 MB', 'publik', 142, '2026-11-11 15:48:50'),
(2, 2, 2, 3, 'Relational Modeling with MySQL', 'Rekaman Kuliah Sesi 6: Normalisasi Boyce-Codd, skema relasional, pemodelan ERD fisik dan indexing strategis di MySQL.', 'video_link', NULL, 'https://youtube.com/watch?v=sample-video-lisedu', '1j 42m', 'publik', 98, '2026-11-11 15:48:50'),
(3, 1, 1, 2, 'Desain Pattern & SOLID Principles', 'Modul Pertemuan 08: Implementasi praktis Single Responsibility, Open-Closed, Liskov, Interface Segregation, dan Dependency Inversion.', 'pdf', 'uploads/materi/modul_08_solid.pdf', NULL, '3.8 MB', 'publik', 64, '2026-11-11 15:48:50'),
(4, 3, 3, 4, 'Modern RESTful API Development in PHP', 'Modul panduan pembuatan API berbasis PHP native dengan token JWT dan output JSON standar.', 'pdf', 'uploads/materi/modul_api_php.pdf', NULL, '2.9 MB', 'publik', 52, '2026-11-11 15:48:50');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengaturan`
--

CREATE TABLE `pengaturan` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `deskripsi` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pengaturan`
--

INSERT INTO `pengaturan` (`id`, `setting_key`, `setting_value`, `deskripsi`, `updated_at`) VALUES
(1, 'nama_instansi', 'LisEdu LMS Platform', 'Nama resmi sistem pembelajaran akademik', '2026-11-11 15:48:50'),
(2, 'tahun_akademik_aktif', '2024/2025 Genap', 'Periode tahun ajaran yang sedang aktif', '2026-11-11 15:48:50'),
(3, 'semester_aktif', 'Genap', 'Semester aktif saat ini', '2026-11-11 15:48:50'),
(4, 'email_kontak', 'support@lisedu.ac.id', 'Email bantuan dan administrasi akademik', '2026-11-11 15:48:50'),
(5, 'kuota_default_kelas', '45', 'Kapasitas baku mahasiswa per kelas', '2026-11-11 15:48:50');

-- --------------------------------------------------------

--
-- Struktur dari tabel `peserta_kelas`
--

CREATE TABLE `peserta_kelas` (
  `id` int(11) NOT NULL,
  `id_kelas` int(11) NOT NULL,
  `id_mahasiswa` int(11) NOT NULL,
  `status_kehadiran` enum('Aktif','Drop','Selesai') DEFAULT 'Aktif',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `peserta_kelas`
--

INSERT INTO `peserta_kelas` (`id`, `id_kelas`, `id_mahasiswa`, `status_kehadiran`, `created_at`) VALUES
(1, 1, 1, 'Aktif', '2026-11-11 15:48:50'),
(2, 1, 2, 'Aktif', '2026-11-11 15:48:50'),
(3, 1, 3, 'Aktif', '2026-11-11 15:48:50'),
(4, 2, 1, 'Aktif', '2026-11-11 15:48:50'),
(5, 3, 1, 'Aktif', '2026-11-11 15:48:50'),
(6, 4, 1, 'Aktif', '2026-11-11 15:48:50'),
(7, 1, 4, 'Aktif', '2026-12-02 23:51:53'),
(8, 5, 4, 'Aktif', '2026-12-02 23:59:03');

-- --------------------------------------------------------

--
-- Struktur dari tabel `riwayat_akademik`
--

CREATE TABLE `riwayat_akademik` (
  `id` int(11) NOT NULL,
  `id_mahasiswa` int(11) NOT NULL,
  `semester` int(11) NOT NULL,
  `tahun_akademik` varchar(30) NOT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `nama_kelas` varchar(50) NOT NULL,
  `id_mk` int(11) DEFAULT NULL,
  `nama_mk` varchar(150) NOT NULL,
  `sks` int(11) DEFAULT 3,
  `id_dosen` int(11) DEFAULT NULL,
  `nama_dosen` varchar(150) DEFAULT NULL,
  `nilai_angka` decimal(5,2) DEFAULT 85.00,
  `nilai_huruf` varchar(3) DEFAULT 'A',
  `status` enum('Lulus','Sedang Ditempuh','Mengulang','Batal') DEFAULT 'Lulus',
  `catatan` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `riwayat_akademik`
--

INSERT INTO `riwayat_akademik` (`id`, `id_mahasiswa`, `semester`, `tahun_akademik`, `id_kelas`, `nama_kelas`, `id_mk`, `nama_mk`, `sks`, `id_dosen`, `nama_dosen`, `nilai_angka`, `nilai_huruf`, `status`, `catatan`, `created_at`) VALUES
(1, 1, 1, '2022/2023 Ganjil', NULL, 'TI-01', 7, 'Dasar Pemrograman', 3, 2, 'Dr. Hendra Saputra, M.T.', 88.00, 'A', 'Lulus', 'Tercatat lulus dengan predikat istimewa', '2026-11-11 15:48:50'),
(2, 1, 1, '2022/2023 Ganjil', NULL, 'TI-01', NULL, 'Kalkulus 1', 3, NULL, 'Dosen Matematika Dasar', 84.00, 'A-', 'Lulus', 'Lulus', '2026-11-11 15:48:50'),
(3, 1, 1, '2022/2023 Ganjil', NULL, 'TI-01', NULL, 'Pengantar Teknologi Informasi', 2, NULL, 'Dosen PTI', 90.00, 'A', 'Lulus', 'Lulus', '2026-11-11 15:48:50'),
(4, 1, 2, '2022/2023 Genap', NULL, 'TI-02', 6, 'Struktur Data & Algoritma', 3, 4, 'Fajar Nugraha, S.Kom., M.Cs.', 86.50, 'A', 'Lulus', 'Lulus praktikum dan teori', '2026-11-11 15:48:50'),
(5, 1, 2, '2022/2023 Genap', NULL, 'TI-02', NULL, 'Sistem Operasi', 3, NULL, 'Dosen Sistem Operasi', 85.00, 'A', 'Lulus', 'Lulus', '2026-11-11 15:48:50'),
(6, 1, 2, '2022/2023 Genap', NULL, 'TI-02', NULL, 'Arsitektur Komputer', 3, NULL, 'Dosen Arsitektur', 82.00, 'B+', 'Lulus', 'Lulus', '2026-11-11 15:48:50'),
(7, 1, 3, '2023/2024 Ganjil', 5, 'TI-03', 5, 'Pemrograman Berorientasi Objek', 3, 2, 'Dr. Hendra Saputra, M.T.', 90.00, 'A', 'Lulus', 'Tugas akhir aplikasi desktop selesai sempurna', '2026-11-11 15:48:50'),
(8, 1, 3, '2023/2024 Ganjil', NULL, 'TI-03', NULL, 'Desain Web Dasar', 3, 5, 'Siti Nurhaliza, M.Ds.', 89.00, 'A', 'Lulus', 'Lulus', '2026-11-11 15:48:50'),
(9, 1, 3, '2023/2024 Ganjil', NULL, 'TI-03', NULL, 'Aljabar Linier & Matriks', 3, NULL, 'Dosen Aljabar', 83.50, 'A-', 'Lulus', 'Lulus', '2026-11-11 15:48:50'),
(10, 1, 4, '2024/2025 Genap', 1, 'TI-04 Teori & Lab (RPL)', 1, 'Rekayasa Perangkat Lunak', 3, 2, 'Dr. Hendra Saputra, M.T.', 0.00, '-', 'Sedang Ditempuh', 'Kelas aktif Semester 4 berjalan', '2026-11-11 15:48:50'),
(11, 1, 4, '2024/2025 Genap', 2, 'TI-04 Basis Data Lanjut', 2, 'Basis Data Lanjut', 3, 3, 'Prof. Retno Wahyuni, Ph.D.', 0.00, '-', 'Sedang Ditempuh', 'Kelas aktif Semester 4 berjalan', '2026-11-11 15:48:50'),
(12, 1, 4, '2024/2025 Genap', 3, 'TI-04 Pemrograman Web Lanjut', 3, 'Pemrograman Web Lanjut', 3, 4, 'Fajar Nugraha, S.Kom., M.Cs.', 0.00, '-', 'Sedang Ditempuh', 'Kelas aktif Semester 4 berjalan', '2026-11-11 15:48:50'),
(13, 1, 4, '2024/2025 Genap', 4, 'TI-04 Interaksi Manusia & Komputer', 4, 'Interaksi Manusia & Komputer', 3, 5, 'Siti Nurhaliza, M.Ds.', 0.00, '-', 'Sedang Ditempuh', 'Kelas aktif Semester 4 berjalan', '2026-11-11 15:48:50'),
(14, 4, 4, '2024/2025 Genap', 1, 'TI-04 Teori & Lab (RPL)', 1, 'Rekayasa Perangkat Lunak', 3, 2, NULL, 85.00, 'A', 'Sedang Ditempuh', NULL, '2026-12-02 23:51:53'),
(15, 4, 3, '2024/2025 Ganjil', 5, 'TI-02 Lab Komputasi A (PBO)', 5, 'Pemrograman Berorientasi Objek', 3, 2, NULL, 85.00, 'A', 'Sedang Ditempuh', 'Terdaftar di kelas', '2026-12-02 23:59:03');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(60) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','dosen','mahasiswa') NOT NULL,
  `nama_lengkap` varchar(150) NOT NULL,
  `foto` varchar(255) DEFAULT 'default-avatar.png',
  `remember_token` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `nama_lengkap`, `foto`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin@lisedu.ac.id', '$2y$12$zq.Tx08zt7iJwX/D8j7tc.WbAN4OY.dG1/70sIuiy34gpS9J1OPyW', 'admin', 'Admin Utama', 'admin.png', NULL, '2026-11-11 15:48:50', '2026-12-03 08:33:54'),
(2, 'dr.sarah', 'dr.sarah@lisedu.ac.id', '$2y$12$GzefnspB72DG6hXqUVg.weTRNNxfqT8SIx7vQqZrmsVggL3dACuGu', 'dosen', 'Dr. Sarah Oktaviani, M.Cs.', 'sarah.png', NULL, '2026-11-11 15:48:50', '2026-11-11 16:05:08'),
(3, 'hendra', 'hendra@lisedu.ac.id', '$2y$12$GzefnspB72DG6hXqUVg.weTRNNxfqT8SIx7vQqZrmsVggL3dACuGu', 'dosen', 'Dr. Hendra Saputra, M.T.', 'hendra.png', NULL, '2026-11-11 15:48:50', '2026-11-11 16:05:08'),
(4, 'retno', 'retno@lisedu.ac.id', '$2y$12$GzefnspB72DG6hXqUVg.weTRNNxfqT8SIx7vQqZrmsVggL3dACuGu', 'dosen', 'Prof. Retno Wahyuni, Ph.D.', 'retno.png', NULL, '2026-11-11 15:48:50', '2026-11-11 16:05:08'),
(5, 'fajar', 'fajar@lisedu.ac.id', '$2y$12$GzefnspB72DG6hXqUVg.weTRNNxfqT8SIx7vQqZrmsVggL3dACuGu', 'dosen', 'Fajar Nugraha, S.Kom., M.Cs.', 'fajar.png', NULL, '2026-11-11 15:48:50', '2026-11-11 16:05:08'),
(6, 'siti', 'siti@lisedu.ac.id', '$2y$12$GzefnspB72DG6hXqUVg.weTRNNxfqT8SIx7vQqZrmsVggL3dACuGu', 'dosen', 'Siti Nurhaliza, M.Ds.', 'siti.png', NULL, '2026-11-11 15:48:50', '2026-11-11 16:05:08'),
(7, '2024010488', 'nadia@student.lisedu.ac.id', '$2y$12$GzefnspB72DG6hXqUVg.weTRNNxfqT8SIx7vQqZrmsVggL3dACuGu', 'mahasiswa', 'Nadia Aurelia Putri', 'nadia.png', NULL, '2026-11-11 15:48:50', '2026-11-11 16:05:08'),
(8, '2024010489', 'dimas@student.lisedu.ac.id', '$2y$12$GzefnspB72DG6hXqUVg.weTRNNxfqT8SIx7vQqZrmsVggL3dACuGu', 'mahasiswa', 'Dimas Pratama', 'dimas.png', NULL, '2026-11-11 15:48:50', '2026-11-11 16:05:08'),
(9, '2024010490', 'anisa@student.lisedu.ac.id', '$2y$12$GzefnspB72DG6hXqUVg.weTRNNxfqT8SIx7vQqZrmsVggL3dACuGu', 'mahasiswa', 'Anisa Rahmawati', 'anisa.png', NULL, '2026-11-11 15:48:50', '2026-11-11 16:05:08'),
(10, '2024010491', 'adrian@student.lisedu.ac.id', '$2y$12$61IRN05OnMUIs00WBtqP6eTSvUhMoFSLskAG.qX8X7keRffXH6/QK', 'mahasiswa', 'Adrian sayang sulis', 'default-avatar.png', NULL, '2026-12-02 23:51:53', '2026-12-03 09:51:07'),
(11, '0412088505', 'adrian@lisedu.ac.id', '$2y$10$X2TSNp287xYcuy/bFmoJe.9MeZ0RW..NG0/M56oJF7Lw5sYqbEtAq', 'dosen', 'Adrian Sahputra, S.Kom. M.Kom', 'default-avatar.png', NULL, '2026-12-02 23:54:56', '2026-12-03 07:58:28'),
(12, '2024010492', 'sulis@student.lisedu.co.id', '$2y$12$PdzWhw4sxd8bzD/AKvTmPOgSM1o0wQ/g7cRT9m0h7cm5WY.gbwwcO', 'mahasiswa', 'Sulis', 'default-avatar.png', NULL, '2026-12-03 03:10:36', '2026-12-03 03:11:20');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users_backup_20261111_170508`
--

CREATE TABLE `users_backup_20261111_170508` (
  `id` int(11) NOT NULL DEFAULT 0,
  `username` varchar(60) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','dosen','mahasiswa') NOT NULL,
  `nama_lengkap` varchar(150) NOT NULL,
  `foto` varchar(255) DEFAULT 'default-avatar.png',
  `remember_token` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users_backup_20261111_170508`
--

INSERT INTO `users_backup_20261111_170508` (`id`, `username`, `email`, `password`, `role`, `nama_lengkap`, `foto`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin@lisedu.ac.id', '$2y$10$w85v9T2X3u0X9p/jW4v7se20j6s8W.F2Q7fP6p/a8DkR1oE6Y7O3O', 'admin', 'Admin Utama', 'admin.png', NULL, '2026-11-11 15:48:50', '2026-11-11 15:48:50'),
(2, 'dr.sarah', 'dr.sarah@lisedu.ac.id', '$2y$10$w85v9T2X3u0X9p/jW4v7se20j6s8W.F2Q7fP6p/a8DkR1oE6Y7O3O', 'dosen', 'Dr. Sarah Oktaviani, M.Cs.', 'sarah.png', NULL, '2026-11-11 15:48:50', '2026-11-11 15:48:50'),
(3, 'hendra', 'hendra@lisedu.ac.id', '$2y$10$w85v9T2X3u0X9p/jW4v7se20j6s8W.F2Q7fP6p/a8DkR1oE6Y7O3O', 'dosen', 'Dr. Hendra Saputra, M.T.', 'hendra.png', NULL, '2026-11-11 15:48:50', '2026-11-11 15:48:50'),
(4, 'retno', 'retno@lisedu.ac.id', '$2y$10$w85v9T2X3u0X9p/jW4v7se20j6s8W.F2Q7fP6p/a8DkR1oE6Y7O3O', 'dosen', 'Prof. Retno Wahyuni, Ph.D.', 'retno.png', NULL, '2026-11-11 15:48:50', '2026-11-11 15:48:50'),
(5, 'fajar', 'fajar@lisedu.ac.id', '$2y$10$w85v9T2X3u0X9p/jW4v7se20j6s8W.F2Q7fP6p/a8DkR1oE6Y7O3O', 'dosen', 'Fajar Nugraha, S.Kom., M.Cs.', 'fajar.png', NULL, '2026-11-11 15:48:50', '2026-11-11 15:48:50'),
(6, 'siti', 'siti@lisedu.ac.id', '$2y$10$w85v9T2X3u0X9p/jW4v7se20j6s8W.F2Q7fP6p/a8DkR1oE6Y7O3O', 'dosen', 'Siti Nurhaliza, M.Ds.', 'siti.png', NULL, '2026-11-11 15:48:50', '2026-11-11 15:48:50'),
(7, '2024010488', 'nadia@student.lisedu.ac.id', '$2y$10$w85v9T2X3u0X9p/jW4v7se20j6s8W.F2Q7fP6p/a8DkR1oE6Y7O3O', 'mahasiswa', 'Nadia Aurelia Putri', 'nadia.png', NULL, '2026-11-11 15:48:50', '2026-11-11 15:48:50'),
(8, '2024010489', 'dimas@student.lisedu.ac.id', '$2y$10$w85v9T2X3u0X9p/jW4v7se20j6s8W.F2Q7fP6p/a8DkR1oE6Y7O3O', 'mahasiswa', 'Dimas Pratama', 'dimas.png', NULL, '2026-11-11 15:48:50', '2026-11-11 15:48:50'),
(9, '2024010490', 'anisa@student.lisedu.ac.id', '$2y$10$w85v9T2X3u0X9p/jW4v7se20j6s8W.F2Q7fP6p/a8DkR1oE6Y7O3O', 'mahasiswa', 'Anisa Rahmawati', 'anisa.png', NULL, '2026-11-11 15:48:50', '2026-11-11 15:48:50');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `aktivitas_pembelajaran`
--
ALTER TABLE `aktivitas_pembelajaran`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_aktivitas_kelas` (`id_kelas`),
  ADD KEY `fk_aktivitas_mk` (`id_mk`),
  ADD KEY `fk_aktivitas_dosen` (`id_dosen`);

--
-- Indeks untuk tabel `dosen`
--
ALTER TABLE `dosen`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `nidn` (`nidn`);

--
-- Indeks untuk tabel `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `kelas`
--
ALTER TABLE `kelas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_kelas` (`kode_kelas`),
  ADD KEY `fk_kelas_dosen` (`id_dosen_pengampu`),
  ADD KEY `fk_kelas_mk` (`id_mk`);

--
-- Indeks untuk tabel `mahasiswa`
--
ALTER TABLE `mahasiswa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `nim` (`nim`),
  ADD KEY `fk_mhs_kelas` (`id_kelas_aktif`);

--
-- Indeks untuk tabel `mata_kuliah`
--
ALTER TABLE `mata_kuliah`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_mk` (`kode_mk`),
  ADD KEY `fk_mk_kategori` (`id_kategori`);

--
-- Indeks untuk tabel `materi_pembelajaran`
--
ALTER TABLE `materi_pembelajaran`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_materi_kelas` (`id_kelas`),
  ADD KEY `fk_materi_mk` (`id_mk`),
  ADD KEY `fk_materi_dosen` (`id_dosen`);

--
-- Indeks untuk tabel `pengaturan`
--
ALTER TABLE `pengaturan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indeks untuk tabel `peserta_kelas`
--
ALTER TABLE `peserta_kelas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_peserta_kelas` (`id_kelas`,`id_mahasiswa`),
  ADD KEY `fk_peserta_mhs` (`id_mahasiswa`);

--
-- Indeks untuk tabel `riwayat_akademik`
--
ALTER TABLE `riwayat_akademik`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_riwayat_mhs` (`id_mahasiswa`),
  ADD KEY `fk_riwayat_kelas` (`id_kelas`),
  ADD KEY `fk_riwayat_mk` (`id_mk`),
  ADD KEY `fk_riwayat_dosen` (`id_dosen`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `aktivitas_pembelajaran`
--
ALTER TABLE `aktivitas_pembelajaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `dosen`
--
ALTER TABLE `dosen`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT untuk tabel `kelas`
--
ALTER TABLE `kelas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `mahasiswa`
--
ALTER TABLE `mahasiswa`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `mata_kuliah`
--
ALTER TABLE `mata_kuliah`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `materi_pembelajaran`
--
ALTER TABLE `materi_pembelajaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `pengaturan`
--
ALTER TABLE `pengaturan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `peserta_kelas`
--
ALTER TABLE `peserta_kelas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `riwayat_akademik`
--
ALTER TABLE `riwayat_akademik`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `aktivitas_pembelajaran`
--
ALTER TABLE `aktivitas_pembelajaran`
  ADD CONSTRAINT `fk_aktivitas_dosen` FOREIGN KEY (`id_dosen`) REFERENCES `dosen` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_aktivitas_kelas` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_aktivitas_mk` FOREIGN KEY (`id_mk`) REFERENCES `mata_kuliah` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `dosen`
--
ALTER TABLE `dosen`
  ADD CONSTRAINT `fk_dosen_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `kelas`
--
ALTER TABLE `kelas`
  ADD CONSTRAINT `fk_kelas_dosen` FOREIGN KEY (`id_dosen_pengampu`) REFERENCES `dosen` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_kelas_mk` FOREIGN KEY (`id_mk`) REFERENCES `mata_kuliah` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `mahasiswa`
--
ALTER TABLE `mahasiswa`
  ADD CONSTRAINT `fk_mhs_kelas` FOREIGN KEY (`id_kelas_aktif`) REFERENCES `kelas` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_mhs_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `mata_kuliah`
--
ALTER TABLE `mata_kuliah`
  ADD CONSTRAINT `fk_mk_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `materi_pembelajaran`
--
ALTER TABLE `materi_pembelajaran`
  ADD CONSTRAINT `fk_materi_dosen` FOREIGN KEY (`id_dosen`) REFERENCES `dosen` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_materi_kelas` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_materi_mk` FOREIGN KEY (`id_mk`) REFERENCES `mata_kuliah` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `peserta_kelas`
--
ALTER TABLE `peserta_kelas`
  ADD CONSTRAINT `fk_peserta_kelas` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_peserta_mhs` FOREIGN KEY (`id_mahasiswa`) REFERENCES `mahasiswa` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `riwayat_akademik`
--
ALTER TABLE `riwayat_akademik`
  ADD CONSTRAINT `fk_riwayat_dosen` FOREIGN KEY (`id_dosen`) REFERENCES `dosen` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_riwayat_kelas` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_riwayat_mhs` FOREIGN KEY (`id_mahasiswa`) REFERENCES `mahasiswa` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_riwayat_mk` FOREIGN KEY (`id_mk`) REFERENCES `mata_kuliah` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
