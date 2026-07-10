-- =============================================
-- Database: Sistem Manajemen Magang
-- =============================================

CREATE DATABASE IF NOT EXISTS db_magang;
USE db_magang;

-- =============================================
-- Tabel Admin
-- =============================================
CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    foto VARCHAR(255) DEFAULT 'default.png',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- Tabel Peserta (User)
-- =============================================
CREATE TABLE IF NOT EXISTS peserta (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    no_hp VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    instansi VARCHAR(150) NOT NULL,
    jurusan VARCHAR(100) NOT NULL,
    jenjang ENUM('SMK', 'Kuliah') NOT NULL,
    tgl_daftar DATE NOT NULL,
    tgl_selesai DATE NOT NULL,
    proposal_magang VARCHAR(255) DEFAULT NULL,
    file_lainnya VARCHAR(255) DEFAULT NULL,
    status ENUM('menunggu', 'disetujui', 'ditolak') DEFAULT 'menunggu',
    foto VARCHAR(255) DEFAULT 'default.png',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- Tabel Absensi
-- =============================================
CREATE TABLE IF NOT EXISTS absensi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_peserta INT NOT NULL,
    tanggal DATE NOT NULL,
    status ENUM('hadir', 'sakit', 'izin', 'tanpa_keterangan') NOT NULL DEFAULT 'hadir',
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_peserta) REFERENCES peserta(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- Tabel Laporan
-- =============================================
CREATE TABLE IF NOT EXISTS laporan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_peserta INT NOT NULL,
    judul VARCHAR(255) NOT NULL,
    kategori_jenjang ENUM('SMK', 'Kuliah') NOT NULL,
    tgl_mulai DATE NOT NULL,
    tgl_selesai DATE NOT NULL,
    file_laporan VARCHAR(255) DEFAULT NULL,
    status ENUM('valid', 'invalid', 'menunggu') DEFAULT 'menunggu',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_peserta) REFERENCES peserta(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- Tabel Aktivitas Log
-- =============================================
CREATE TABLE IF NOT EXISTS aktivitas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    tipe_user ENUM('admin', 'peserta') NOT NULL,
    deskripsi TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- Data Default Admin
-- =============================================
INSERT INTO admin (nama, email, password) VALUES
('Administrator', 'admin@magang.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
-- Password default: password

-- =============================================
-- Data Contoh Peserta
-- =============================================
INSERT INTO peserta (nama, no_hp, email, password, instansi, jurusan, jenjang, tgl_daftar, tgl_selesai, status) VALUES
('Budi Santoso', '081234567890', 'budi@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'SMK Negeri 1 Jakarta', 'Rekayasa Perangkat Lunak', 'SMK', '2026-01-15', '2026-04-15', 'disetujui'),
('Siti Nurhaliza', '081298765432', 'siti@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Universitas Indonesia', 'Teknik Informatika', 'Kuliah', '2026-02-01', '2026-05-01', 'disetujui'),
('Ahmad Rizki', '081311223344', 'ahmad@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'SMK Negeri 2 Bandung', 'Teknik Komputer Jaringan', 'SMK', '2026-02-10', '2026-05-10', 'menunggu');
-- Password semua peserta: password

-- =============================================
-- Data Contoh Absensi
-- =============================================
INSERT INTO absensi (id_peserta, tanggal, status, keterangan) VALUES
(1, '2026-02-16', 'hadir', NULL),
(1, '2026-02-17', 'hadir', NULL),
(1, '2026-02-18', 'sakit', 'Demam'),
(2, '2026-02-16', 'hadir', NULL),
(2, '2026-02-17', 'izin', 'Keperluan keluarga'),
(2, '2026-02-18', 'hadir', NULL);

-- =============================================
-- Data Contoh Laporan
-- =============================================
INSERT INTO laporan (id_peserta, judul, kategori_jenjang, tgl_mulai, tgl_selesai, status) VALUES
(1, 'Laporan Mingguan - Minggu 1', 'SMK', '2026-01-15', '2026-01-22', 'valid'),
(2, 'Laporan Progress Proyek Web', 'Kuliah', '2026-02-01', '2026-02-15', 'menunggu');

-- =============================================
-- Data Contoh Aktivitas
-- =============================================
INSERT INTO aktivitas (id_user, tipe_user, deskripsi) VALUES
(1, 'admin', 'Menyetujui pendaftaran peserta Budi Santoso'),
(1, 'admin', 'Menyetujui pendaftaran peserta Siti Nurhaliza'),
(1, 'peserta', 'Melakukan absensi kehadiran'),
(2, 'peserta', 'Mengupload laporan progress');
