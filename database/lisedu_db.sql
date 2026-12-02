-- ==============================================================
-- DATABASE LISEDU - LEARNING MANAGEMENT SYSTEM
-- Sesuai Desain Google Stitch & Spesifikasi Arsitektur LisEdu
-- ==============================================================

CREATE DATABASE IF NOT EXISTS `lisedu_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `lisedu_db`;

-- --------------------------------------------------------
-- 1. Tabel users (Autentikasi & Akun Multi-Role)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `pengumpulan_tugas`;
DROP TABLE IF EXISTS `riwayat_akademik`;
DROP TABLE IF EXISTS `peserta_kelas`;
DROP TABLE IF EXISTS `aktivitas_pembelajaran`;
DROP TABLE IF EXISTS `materi_pembelajaran`;
DROP TABLE IF EXISTS `kelas`;
DROP TABLE IF EXISTS `mata_kuliah`;
DROP TABLE IF EXISTS `kategori`;
DROP TABLE IF EXISTS `mahasiswa`;
DROP TABLE IF EXISTS `dosen`;
DROP TABLE IF EXISTS `pengaturan`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(60) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'dosen', 'mahasiswa') NOT NULL,
  `nama_lengkap` VARCHAR(150) NOT NULL,
  `foto` VARCHAR(255) DEFAULT 'default-avatar.png',
  `remember_token` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- 2. Tabel kategori (Kategori Mata Kuliah / Bidang Ilmu)
-- --------------------------------------------------------
CREATE TABLE `kategori` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_kategori` VARCHAR(100) NOT NULL,
  `deskripsi` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- 3. Tabel dosen
-- --------------------------------------------------------
CREATE TABLE `dosen` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `nidn` VARCHAR(30) NOT NULL UNIQUE,
  `nama_dosen` VARCHAR(150) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `no_hp` VARCHAR(25) NULL,
  `prodi` VARCHAR(100) NOT NULL DEFAULT 'Teknik Informatika',
  `status_dosen` ENUM('Aktif', 'Cuti', 'Tugas Belajar') DEFAULT 'Aktif',
  `foto` VARCHAR(255) DEFAULT 'default-avatar.png',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_dosen_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- 4. Tabel mata_kuliah
-- --------------------------------------------------------
CREATE TABLE `mata_kuliah` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_mk` VARCHAR(20) NOT NULL UNIQUE,
  `nama_mk` VARCHAR(150) NOT NULL,
  `sks` INT NOT NULL DEFAULT 3,
  `semester` INT NOT NULL DEFAULT 1,
  `id_kategori` INT NULL,
  `deskripsi` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_mk_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- 5. Tabel kelas
-- --------------------------------------------------------
CREATE TABLE `kelas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_kelas` VARCHAR(30) NOT NULL UNIQUE,
  `nama_kelas` VARCHAR(100) NOT NULL,
  `prodi` VARCHAR(100) NOT NULL DEFAULT 'Teknik Informatika',
  `semester` INT NOT NULL DEFAULT 1,
  `tahun_akademik` VARCHAR(30) NOT NULL DEFAULT '2024/2025 Genap',
  `id_dosen_pengampu` INT NULL,
  `id_mk` INT NULL,
  `hari` VARCHAR(20) DEFAULT 'Senin',
  `jam_mulai` TIME DEFAULT '08:00:00',
  `jam_selesai` TIME DEFAULT '10:30:00',
  `ruangan` VARCHAR(100) DEFAULT 'Ruang Lab Rekayasa 302',
  `kuota` INT DEFAULT 45,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_kelas_dosen` FOREIGN KEY (`id_dosen_pengampu`) REFERENCES `dosen` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_kelas_mk` FOREIGN KEY (`id_mk`) REFERENCES `mata_kuliah` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- 6. Tabel mahasiswa
-- --------------------------------------------------------
CREATE TABLE `mahasiswa` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `nim` VARCHAR(30) NOT NULL UNIQUE,
  `nama_lengkap` VARCHAR(150) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `jenis_kelamin` ENUM('L', 'P') DEFAULT 'P',
  `prodi` VARCHAR(100) NOT NULL DEFAULT 'Teknik Informatika',
  `semester_aktif` INT NOT NULL DEFAULT 4,
  `id_kelas_aktif` INT NULL,
  `status_mahasiswa` ENUM('Aktif', 'Cuti', 'Lulus', 'Non-Aktif') DEFAULT 'Aktif',
  `ipk` DECIMAL(3,2) DEFAULT 3.84,
  `foto` VARCHAR(255) DEFAULT 'default-avatar.png',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_mhs_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_mhs_kelas` FOREIGN KEY (`id_kelas_aktif`) REFERENCES `kelas` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- 7. Tabel peserta_kelas (Mapping Mahasiswa ke Kelas Aktif)
-- --------------------------------------------------------
CREATE TABLE `peserta_kelas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `id_kelas` INT NOT NULL,
  `id_mahasiswa` INT NOT NULL,
  `status_kehadiran` ENUM('Aktif', 'Drop', 'Selesai') DEFAULT 'Aktif',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_peserta_kelas` (`id_kelas`, `id_mahasiswa`),
  CONSTRAINT `fk_peserta_kelas` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_peserta_mhs` FOREIGN KEY (`id_mahasiswa`) REFERENCES `mahasiswa` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- 8. Tabel riwayat_akademik (Histori Semester & Perjalanan Kelas)
-- Disimpan secara terpisah, tidak tertimpa saat naik kelas
-- --------------------------------------------------------
CREATE TABLE `riwayat_akademik` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `id_mahasiswa` INT NOT NULL,
  `semester` INT NOT NULL,
  `tahun_akademik` VARCHAR(30) NOT NULL,
  `id_kelas` INT NULL,
  `nama_kelas` VARCHAR(50) NOT NULL,
  `id_mk` INT NULL,
  `nama_mk` VARCHAR(150) NOT NULL,
  `sks` INT DEFAULT 3,
  `id_dosen` INT NULL,
  `nama_dosen` VARCHAR(150) NULL,
  `nilai_angka` DECIMAL(5,2) DEFAULT 85.00,
  `nilai_huruf` VARCHAR(3) DEFAULT 'A',
  `status` ENUM('Lulus', 'Sedang Ditempuh', 'Mengulang', 'Batal') DEFAULT 'Lulus',
  `catatan` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_riwayat_mhs` FOREIGN KEY (`id_mahasiswa`) REFERENCES `mahasiswa` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_riwayat_kelas` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_riwayat_mk` FOREIGN KEY (`id_mk`) REFERENCES `mata_kuliah` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_riwayat_dosen` FOREIGN KEY (`id_dosen`) REFERENCES `dosen` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- 9. Tabel materi_pembelajaran
-- --------------------------------------------------------
CREATE TABLE `materi_pembelajaran` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `id_kelas` INT NULL,
  `id_mk` INT NOT NULL,
  `id_dosen` INT NOT NULL,
  `judul_materi` VARCHAR(200) NOT NULL,
  `deskripsi` TEXT NULL,
  `tipe_file` ENUM('pdf', 'pptx', 'video_link', 'doc', 'zip') DEFAULT 'pdf',
  `file_path` VARCHAR(255) NULL,
  `link_eksternal` VARCHAR(255) NULL,
  `ukuran_file` VARCHAR(30) DEFAULT '4.2 MB',
  `status` ENUM('publik', 'draft') DEFAULT 'publik',
  `diunduh_count` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_materi_kelas` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_materi_mk` FOREIGN KEY (`id_mk`) REFERENCES `mata_kuliah` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_materi_dosen` FOREIGN KEY (`id_dosen`) REFERENCES `dosen` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- 10. Tabel aktivitas_pembelajaran (Tugas, Kuis, Presensi)
-- --------------------------------------------------------
CREATE TABLE `aktivitas_pembelajaran` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `id_kelas` INT NOT NULL,
  `id_mk` INT NOT NULL,
  `id_dosen` INT NOT NULL,
  `tipe_aktivitas` ENUM('tugas', 'kuis', 'presensi', 'pengumuman') DEFAULT 'tugas',
  `judul` VARCHAR(200) NOT NULL,
  `deskripsi` TEXT NULL,
  `deadline` DATETIME NULL,
  `bobot` INT DEFAULT 15,
  `status` ENUM('aktif', 'selesai', 'draft') DEFAULT 'aktif',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_aktivitas_kelas` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_aktivitas_mk` FOREIGN KEY (`id_mk`) REFERENCES `mata_kuliah` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_aktivitas_dosen` FOREIGN KEY (`id_dosen`) REFERENCES `dosen` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- 11. Tabel pengumpulan_tugas (Submission Tugas & Evaluasi)
-- --------------------------------------------------------
CREATE TABLE `pengumpulan_tugas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `id_aktivitas` INT NOT NULL,
  `id_mahasiswa` INT NOT NULL,
  `file_jawaban` VARCHAR(255) NULL,
  `catatan_mahasiswa` TEXT NULL,
  `nilai` DECIMAL(5,2) NULL,
  `feedback_dosen` TEXT NULL,
  `status_pengumpulan` ENUM('Menunggu Dinilai', 'Sudah Dinilai', 'Terlambat') DEFAULT 'Menunggu Dinilai',
  `submitted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_submit_aktivitas` FOREIGN KEY (`id_aktivitas`) REFERENCES `aktivitas_pembelajaran` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_submit_mhs` FOREIGN KEY (`id_mahasiswa`) REFERENCES `mahasiswa` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- 12. Tabel pengaturan
-- --------------------------------------------------------
CREATE TABLE `pengaturan` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `setting_key` VARCHAR(50) NOT NULL UNIQUE,
  `setting_value` TEXT NULL,
  `deskripsi` VARCHAR(255) NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==============================================================
-- SEED DATA (Kredensial Sesuai Desain Stitch & LisEdu LMS)
-- Password Default untuk Semua Akun Demo: password123
-- Menggunakan hash bcrypt $2y$10$...
-- ==============================================================

-- 1. Users Demo
-- password123 -> $2y$10$w85v9T2X3u0X9p/jW4v7se20j6s8W.F2Q7fP6p/a8DkR1oE6Y7O3O (or verified via PHP)
INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `nama_lengkap`, `foto`) VALUES
(1, 'admin', 'admin@lisedu.ac.id', '$2y$10$w85v9T2X3u0X9p/jW4v7se20j6s8W.F2Q7fP6p/a8DkR1oE6Y7O3O', 'admin', 'Admin Utama', 'admin.png'),
(2, 'dr.sarah', 'dr.sarah@lisedu.ac.id', '$2y$10$w85v9T2X3u0X9p/jW4v7se20j6s8W.F2Q7fP6p/a8DkR1oE6Y7O3O', 'dosen', 'Dr. Sarah Oktaviani, M.Cs.', 'sarah.png'),
(3, 'hendra', 'hendra@lisedu.ac.id', '$2y$10$w85v9T2X3u0X9p/jW4v7se20j6s8W.F2Q7fP6p/a8DkR1oE6Y7O3O', 'dosen', 'Dr. Hendra Saputra, M.T.', 'hendra.png'),
(4, 'retno', 'retno@lisedu.ac.id', '$2y$10$w85v9T2X3u0X9p/jW4v7se20j6s8W.F2Q7fP6p/a8DkR1oE6Y7O3O', 'dosen', 'Prof. Retno Wahyuni, Ph.D.', 'retno.png'),
(5, 'fajar', 'fajar@lisedu.ac.id', '$2y$10$w85v9T2X3u0X9p/jW4v7se20j6s8W.F2Q7fP6p/a8DkR1oE6Y7O3O', 'dosen', 'Fajar Nugraha, S.Kom., M.Cs.', 'fajar.png'),
(6, 'siti', 'siti@lisedu.ac.id', '$2y$10$w85v9T2X3u0X9p/jW4v7se20j6s8W.F2Q7fP6p/a8DkR1oE6Y7O3O', 'dosen', 'Siti Nurhaliza, M.Ds.', 'siti.png'),
(7, '2024010488', 'nadia@student.lisedu.ac.id', '$2y$10$w85v9T2X3u0X9p/jW4v7se20j6s8W.F2Q7fP6p/a8DkR1oE6Y7O3O', 'mahasiswa', 'Nadia Aurelia Putri', 'nadia.png'),
(8, '2024010489', 'dimas@student.lisedu.ac.id', '$2y$10$w85v9T2X3u0X9p/jW4v7se20j6s8W.F2Q7fP6p/a8DkR1oE6Y7O3O', 'mahasiswa', 'Dimas Pratama', 'dimas.png'),
(9, '2024010490', 'anisa@student.lisedu.ac.id', '$2y$10$w85v9T2X3u0X9p/jW4v7se20j6s8W.F2Q7fP6p/a8DkR1oE6Y7O3O', 'mahasiswa', 'Anisa Rahmawati', 'anisa.png');

-- 2. Kategori Data
INSERT INTO `kategori` (`id`, `nama_kategori`, `deskripsi`) VALUES
(1, 'Rekayasa Perangkat Lunak', 'Bidang keilmuan analisis, perancangan, dan pengembangan sistem perangkat lunak modern'),
(2, 'Sistem Basis Data', 'Pengelolaan struktur data, relasional, indexing query, dan arsitektur database skala besar'),
(3, 'Pemrograman Komputer', 'Bahasa pemrograman berorientasi objek, web fullstack, dan algoritma terapan'),
(4, 'Desain & Antarmuka', 'Interaksi manusia dan komputer, pengalaman pengguna (UX), dan antarmuka visual (UI)');

-- 3. Data Dosen
INSERT INTO `dosen` (`id`, `user_id`, `nidn`, `nama_dosen`, `email`, `no_hp`, `prodi`, `status_dosen`, `foto`) VALUES
(1, 2, '0412088500', 'Dr. Sarah Oktaviani, M.Cs.', 'dr.sarah@lisedu.ac.id', '081234567890', 'Teknik Informatika', 'Aktif', 'sarah.png'),
(2, 3, '0412088501', 'Dr. Hendra Saputra, M.T.', 'hendra@lisedu.ac.id', '081234567891', 'Teknik Informatika', 'Aktif', 'hendra.png'),
(3, 4, '0412088502', 'Prof. Retno Wahyuni, Ph.D.', 'retno@lisedu.ac.id', '081234567892', 'Teknik Informatika', 'Aktif', 'retno.png'),
(4, 5, '0412088503', 'Fajar Nugraha, S.Kom., M.Cs.', 'fajar@lisedu.ac.id', '081234567893', 'Teknik Informatika', 'Aktif', 'fajar.png'),
(5, 6, '0412088504', 'Siti Nurhaliza, M.Ds.', 'siti@lisedu.ac.id', '081234567894', 'Teknik Informatika', 'Aktif', 'siti.png');

-- 4. Mata Kuliah
INSERT INTO `mata_kuliah` (`id`, `kode_mk`, `nama_mk`, `sks`, `semester`, `id_kategori`, `deskripsi`) VALUES
(1, 'TIF401', 'Rekayasa Perangkat Lunak', 3, 4, 1, 'Mempelajari metodologi SDLC, agile development, clean architecture, MVP, MVVM, dan pengujian sistem.'),
(2, 'TIF402', 'Basis Data Lanjut', 3, 4, 2, 'Mempelajari normalisasi lanjutan, indexing, query optimization, relasional modeling, dan manajemen transaksi.'),
(3, 'TIF403', 'Pemrograman Web Lanjut', 3, 4, 3, 'Pengembangan aplikasi web berbasis arsitektur client-server, RESTful API, keamanan, dan deployment.'),
(4, 'TIF404', 'Interaksi Manusia & Komputer', 3, 4, 4, 'Prinsip desain antarmuka, usability testing, heuristik evaluasi, dan modern glassmorphic aesthetics.'),
(5, 'TIF301', 'Pemrograman Berorientasi Objek', 3, 3, 3, 'Konsep enkapsulasi, pewarisan, polimorfisme, dan interface dalam bahasa berorientasi objek.'),
(6, 'TIF201', 'Struktur Data & Algoritma', 3, 2, 3, 'Representasi array, linked list, tree, graph, serta analisis kompleksitas waktu Big-O.'),
(7, 'TIF101', 'Dasar Pemrograman', 3, 1, 3, 'Logika pemrograman dasar, tipe data, struktur kontrol alur, fungsi, dan algoritma prosedural.');

-- 5. Data Kelas
INSERT INTO `kelas` (`id`, `kode_kelas`, `nama_kelas`, `prodi`, `semester`, `tahun_akademik`, `id_dosen_pengampu`, `id_mk`, `hari`, `jam_mulai`, `jam_selesai`, `ruangan`, `kuota`) VALUES
(1, 'TI-04', 'TI-04 Teori & Lab (RPL)', 'Teknik Informatika', 4, '2024/2025 Genap', 2, 1, 'Senin', '08:00:00', '10:30:00', 'Ruang Lab Rekayasa 302', 45),
(2, 'TI-04-BD', 'TI-04 Basis Data Lanjut', 'Teknik Informatika', 4, '2024/2025 Genap', 3, 2, 'Kamis', '13:00:00', '15:30:00', 'Ruang Teori 104', 40),
(3, 'TI-04-PW', 'TI-04 Pemrograman Web Lanjut', 'Teknik Informatika', 4, '2024/2025 Genap', 4, 3, 'Rabu', '10:00:00', '12:30:00', 'Ruang Lab Komputasi B', 40),
(4, 'TI-04-IMK', 'TI-04 Interaksi Manusia & Komputer', 'Teknik Informatika', 4, '2024/2025 Genap', 5, 4, 'Selasa', '08:00:00', '10:30:00', 'Studio Multimedia 2', 35),
(5, 'TI-02', 'TI-02 Lab Komputasi A (PBO)', 'Teknik Informatika', 3, '2024/2025 Ganjil', 2, 5, 'Jumat', '09:00:00', '11:30:00', 'Lab Komputasi A', 38),
(6, 'SI-01', 'SI-01 Analisis Sistem Informasi', 'Sistem Informasi', 4, '2024/2025 Genap', 1, 1, 'Selasa', '13:00:00', '15:30:00', 'Ruang Teori 201', 40);

-- 6. Data Mahasiswa
INSERT INTO `mahasiswa` (`id`, `user_id`, `nim`, `nama_lengkap`, `email`, `jenis_kelamin`, `prodi`, `semester_aktif`, `id_kelas_aktif`, `status_mahasiswa`, `ipk`, `foto`) VALUES
(1, 7, '2024010488', 'Nadia Aurelia Putri', 'nadia@student.lisedu.ac.id', 'P', 'Teknik Informatika', 4, 1, 'Aktif', 3.84, 'nadia.png'),
(2, 8, '2024010489', 'Dimas Pratama', 'dimas@student.lisedu.ac.id', 'L', 'Teknik Informatika', 4, 1, 'Aktif', 3.65, 'dimas.png'),
(3, 9, '2024010490', 'Anisa Rahmawati', 'anisa@student.lisedu.ac.id', 'P', 'Teknik Informatika', 4, 1, 'Aktif', 3.78, 'anisa.png');

-- 7. Peserta Kelas
INSERT INTO `peserta_kelas` (`id_kelas`, `id_mahasiswa`, `status_kehadiran`) VALUES
(1, 1, 'Aktif'),
(1, 2, 'Aktif'),
(1, 3, 'Aktif'),
(2, 1, 'Aktif'),
(3, 1, 'Aktif'),
(4, 1, 'Aktif');

-- 8. Riwayat Akademik Mahasiswa (Terpisah & Permanen)
-- Histori Nadia Aurelia Putri (Semester 1 s/d Semester 4)
INSERT INTO `riwayat_akademik` (`id_mahasiswa`, `semester`, `tahun_akademik`, `id_kelas`, `nama_kelas`, `id_mk`, `nama_mk`, `sks`, `id_dosen`, `nama_dosen`, `nilai_angka`, `nilai_huruf`, `status`, `catatan`) VALUES
(1, 1, '2022/2023 Ganjil', NULL, 'TI-01', 7, 'Dasar Pemrograman', 3, 2, 'Dr. Hendra Saputra, M.T.', 88.00, 'A', 'Lulus', 'Tercatat lulus dengan predikat istimewa'),
(1, 1, '2022/2023 Ganjil', NULL, 'TI-01', NULL, 'Kalkulus 1', 3, NULL, 'Dosen Matematika Dasar', 84.00, 'A-', 'Lulus', 'Lulus'),
(1, 1, '2022/2023 Ganjil', NULL, 'TI-01', NULL, 'Pengantar Teknologi Informasi', 2, NULL, 'Dosen PTI', 90.00, 'A', 'Lulus', 'Lulus'),
(1, 2, '2022/2023 Genap', NULL, 'TI-02', 6, 'Struktur Data & Algoritma', 3, 4, 'Fajar Nugraha, S.Kom., M.Cs.', 86.50, 'A', 'Lulus', 'Lulus praktikum dan teori'),
(1, 2, '2022/2023 Genap', NULL, 'TI-02', NULL, 'Sistem Operasi', 3, NULL, 'Dosen Sistem Operasi', 85.00, 'A', 'Lulus', 'Lulus'),
(1, 2, '2022/2023 Genap', NULL, 'TI-02', NULL, 'Arsitektur Komputer', 3, NULL, 'Dosen Arsitektur', 82.00, 'B+', 'Lulus', 'Lulus'),
(1, 3, '2023/2024 Ganjil', 5, 'TI-03', 5, 'Pemrograman Berorientasi Objek', 3, 2, 'Dr. Hendra Saputra, M.T.', 90.00, 'A', 'Lulus', 'Tugas akhir aplikasi desktop selesai sempurna'),
(1, 3, '2023/2024 Ganjil', NULL, 'TI-03', NULL, 'Desain Web Dasar', 3, 5, 'Siti Nurhaliza, M.Ds.', 89.00, 'A', 'Lulus', 'Lulus'),
(1, 3, '2023/2024 Ganjil', NULL, 'TI-03', NULL, 'Aljabar Linier & Matriks', 3, NULL, 'Dosen Aljabar', 83.50, 'A-', 'Lulus', 'Lulus'),
(1, 4, '2024/2025 Genap', 1, 'TI-04 Teori & Lab (RPL)', 1, 'Rekayasa Perangkat Lunak', 3, 2, 'Dr. Hendra Saputra, M.T.', 0.00, '-', 'Sedang Ditempuh', 'Kelas aktif Semester 4 berjalan'),
(1, 4, '2024/2025 Genap', 2, 'TI-04 Basis Data Lanjut', 2, 'Basis Data Lanjut', 3, 3, 'Prof. Retno Wahyuni, Ph.D.', 0.00, '-', 'Sedang Ditempuh', 'Kelas aktif Semester 4 berjalan'),
(1, 4, '2024/2025 Genap', 3, 'TI-04 Pemrograman Web Lanjut', 3, 'Pemrograman Web Lanjut', 3, 4, 'Fajar Nugraha, S.Kom., M.Cs.', 0.00, '-', 'Sedang Ditempuh', 'Kelas aktif Semester 4 berjalan'),
(1, 4, '2024/2025 Genap', 4, 'TI-04 Interaksi Manusia & Komputer', 4, 'Interaksi Manusia & Komputer', 3, 5, 'Siti Nurhaliza, M.Ds.', 0.00, '-', 'Sedang Ditempuh', 'Kelas aktif Semester 4 berjalan');

-- 9. Materi Pembelajaran
INSERT INTO `materi_pembelajaran` (`id`, `id_kelas`, `id_mk`, `id_dosen`, `judul_materi`, `deskripsi`, `tipe_file`, `file_path`, `link_eksternal`, `ukuran_file`, `status`, `diunduh_count`) VALUES
(1, 1, 1, 2, 'Clean Architecture & Design Pattern MVP & MVVM', 'Modul Pertemuan 07: Pembahasan mendalam arsitektur perangkat lunak bersih, separation of concerns, pattern MVP dan MVVM pada aplikasi modern.', 'pdf', 'uploads/materi/modul_07_clean_architecture.pdf', NULL, '4.2 MB', 'publik', 142),
(2, 2, 2, 3, 'Relational Modeling with MySQL', 'Rekaman Kuliah Sesi 6: Normalisasi Boyce-Codd, skema relasional, pemodelan ERD fisik dan indexing strategis di MySQL.', 'video_link', NULL, 'https://youtube.com/watch?v=sample-video-lisedu', '1j 42m', 'publik', 98),
(3, 1, 1, 2, 'Desain Pattern & SOLID Principles', 'Modul Pertemuan 08: Implementasi praktis Single Responsibility, Open-Closed, Liskov, Interface Segregation, dan Dependency Inversion.', 'pdf', 'uploads/materi/modul_08_solid.pdf', NULL, '3.8 MB', 'publik', 64),
(4, 3, 3, 4, 'Modern RESTful API Development in PHP', 'Modul panduan pembuatan API berbasis PHP native dengan token JWT dan output JSON standar.', 'pdf', 'uploads/materi/modul_api_php.pdf', NULL, '2.9 MB', 'publik', 52);

-- 10. Aktivitas Pembelajaran
INSERT INTO `aktivitas_pembelajaran` (`id`, `id_kelas`, `id_mk`, `id_dosen`, `tipe_aktivitas`, `judul`, `deskripsi`, `deadline`, `bobot`, `status`) VALUES
(1, 2, 2, 3, 'tugas', 'Tugas 03: Normalisasi Database LisEdu', 'Lakukan dekomposisi tabel hingga bentuk normal ketiga (3NF) dari studi kasus transaksi akademik kampus LisEdu.', DATE_ADD(NOW(), INTERVAL 1 DAY), 15, 'aktif'),
(2, 1, 1, 2, 'kuis', 'Kuis 02: Software Architecture & Design Patterns', 'Evaluasi pemahaman materi pertemuan 5 sampai 7. Format pilihan ganda dan studi kasus singkat.', DATE_ADD(NOW(), INTERVAL 3 DAY), 10, 'aktif'),
(3, 1, 1, 2, 'presensi', 'Presensi Sesi Kuliah Pertemuan 8 - Rekayasa Perangkat Lunak', 'Scan QR Code atau konfirmasi presensi kehadiran ruang lab rekayasa 302.', NOW(), 5, 'aktif');

-- 11. Pengumpulan Tugas (Sample Submission Nadia)
INSERT INTO `pengumpulan_tugas` (`id`, `id_aktivitas`, `id_mahasiswa`, `file_jawaban`, `catatan_mahasiswa`, `nilai`, `feedback_dosen`, `status_pengumpulan`, `submitted_at`) VALUES
(1, 1, 1, 'uploads/tugas/tugas_03_nadia.pdf', 'Laporan normalisasi 1NF, 2NF, sampai 3NF untuk studi kasus sistem LisEdu sudah dilampirkan.', 92.50, 'Analisis normalisasi sangat komprehensif dan tepat.', 'Sudah Dinilai', NOW());

-- 12. Pengaturan Default Sistem
INSERT INTO `pengaturan` (`setting_key`, `setting_value`, `deskripsi`) VALUES
('nama_instansi', 'LisEdu LMS Platform', 'Nama resmi sistem pembelajaran akademik'),
('tahun_akademik_aktif', '2024/2025 Genap', 'Periode tahun ajaran yang sedang aktif'),
('semester_aktif', 'Genap', 'Semester aktif saat ini'),
('email_kontak', 'support@lisedu.ac.id', 'Email bantuan dan administrasi akademik'),
('kuota_default_kelas', '45', 'Kapasitas baku mahasiswa per kelas');

