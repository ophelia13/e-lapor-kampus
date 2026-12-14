CREATE DATABASE IF NOT EXISTS db_keluh_kesah CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_keluh_kesah;

-- 1. Tabel users (Menyimpan akun Admin dan Mahasiswa/User)
CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap VARCHAR(100) NOT NULL,
    nim_nip VARCHAR(30) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Tabel kategori (Mengelompokkan keluh kesah publik & privat)
CREATE TABLE kategori (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL,
    sifat ENUM('publik', 'privat') NOT NULL DEFAULT 'publik',
    keterangan VARCHAR(255) NULL
) ENGINE=InnoDB;

-- 3. Tabel keluh_kesah (Berelasi dengan users dan kategori)
CREATE TABLE keluh_kesah (
    id_keluhan INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    id_kategori INT NOT NULL,
    judul VARCHAR(150) NOT NULL,
    isi_keluhan TEXT NOT NULL,
    is_anonim TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('Menunggu', 'Disetujui', 'Ditolak') NOT NULL DEFAULT 'Menunggu',
    alasan_penolakan TEXT NULL,
    tanggal_kirim DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_keluhan_user FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_keluhan_kategori FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 4. Tabel tanggapan (Berelasi dengan keluh_kesah dan users sebagai admin)
CREATE TABLE tanggapan (
    id_tanggapan INT AUTO_INCREMENT PRIMARY KEY,
    id_keluhan INT NOT NULL,
    id_admin INT NOT NULL,
    isi_tanggapan TEXT NOT NULL,
    tanggal_tanggapan DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tanggapan_keluhan FOREIGN KEY (id_keluhan) REFERENCES keluh_kesah(id_keluhan) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_tanggapan_admin FOREIGN KEY (id_admin) REFERENCES users(id_user) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ==========================================================
-- DATA AWAL (SEED DATA) UNTUK PENGUJIAN & DEMO UAS
-- Password default untuk semua akun di bawah adalah: password
-- ==========================================================

INSERT INTO users (nama_lengkap, nim_nip, email, password, role) VALUES
('Admin Kemahasiswaan', '198501012010011001', 'admin@kampus.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Budi Santoso', '230101001', 'budi@mahasiswa.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('Siti Aminah', '230101002', 'siti@mahasiswa.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user');

INSERT INTO kategori (nama_kategori, sifat, keterangan) VALUES
('Lingkungan Kampus', 'publik', 'Keluhan seputar kebersihan, ketertiban, parkir, dan kenyamanan area umum kampus'),
('Dalam Kelas', 'publik', 'Keluhan terkait suasana belajar, dinamika perkuliahan, dan ketertiban di ruang kelas'),
('Organisasi', 'publik', 'Aspirasi dan keluhan seputar kegiatan himpunan, UKM, maupun kepanitiaan kampus'),
('Pribadi', 'privat', 'Keluhan personal mahasiswa yang bersifat tertutup (hanya dilihat pelapor dan admin)');

INSERT INTO keluh_kesah (id_user, id_kategori, judul, isi_keluhan, is_anonim, status) VALUES
(2, 1, 'Parkir Motor Menutup Jalur Pejalan Kaki', 'Beberapa hari terakhir banyak motor diparkir melewati garis batas di depan gedung B sehingga mahasiswa kesulitan lewat.', 0, 'Disetujui'),
(3, 2, 'Suara Obrolan Cukup Mengganggu Saat Perkuliahan', 'Mohon kesadarannya untuk tidak mengobrol keras di baris belakang ketika dosen sedang menjelaskan materi kuliah pagi.', 1, 'Disetujui'),
(3, 4, 'Kesulitan Mengatur Jadwal Praktikum dan Kepanitiaan', 'Saya merasa kewalahan membagi waktu antara laporan praktikum mingguan dan rapat panitia acara kampus, mohon arahan konseling.', 0, 'Menunggu');

INSERT INTO tanggapan (id_keluhan, id_admin, isi_tanggapan) VALUES
(1, 1, 'Terima kasih atas masukannya. Petugas keamanan kampus sudah diarahkan untuk menertibkan area parkir gedung B mulai besok pagi.');