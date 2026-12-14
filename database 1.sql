-- =====================================================================
-- SPK Pemilihan Platform Belajar Coding untuk Pemula (Metode SAW)
-- Mata Kuliah SPK EAF602433 - Kelompok 5, Kelas A PTI
-- Universitas Negeri Gorontalo 2026
--
-- Cara pakai (XAMPP/lokal): phpMyAdmin > Import > pilih file ini.
-- Hosting gratis (mis. InfinityFree): buat database lewat panel, hapus
-- 2 baris CREATE DATABASE & USE di bawah, lalu import ke database tersebut.
--
-- Catatan data:
--  * Bobot: kuesioner 37 responden (mahasiswa TI semester 1-5), 3 desimal, total = 1.000
--  * Nilai Xij: DATA SIMULASI dari rubrik penilaian 1-5 (bukan kuesioner per platform)
--  * Hasil yang diharapkan: freeCodeCamp 0.840 > Dicoding 0.790 > Codecademy 0.693
--                           > W3Schools 0.541 > Coursera 0.481
-- =====================================================================

CREATE DATABASE IF NOT EXISTS spk_platform_coding CHARACTER SET utf8mb4;
USE spk_platform_coding;

DROP TABLE IF EXISTS hasil_saw, nilai_alternatif, bobot, kriteria, alternatif;

-- ---------- STRUKTUR TABEL ----------
CREATE TABLE alternatif (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(10) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  deskripsi TEXT
);

CREATE TABLE kriteria (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(10) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  jenis ENUM('benefit','cost') NOT NULL,
  definisi TEXT,
  skala VARCHAR(20) DEFAULT '1-5'
);

CREATE TABLE bobot (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kriteria_id INT NOT NULL UNIQUE,
  nilai DECIMAL(6,4) NOT NULL,
  FOREIGN KEY (kriteria_id) REFERENCES kriteria(id) ON DELETE CASCADE
);

CREATE TABLE nilai_alternatif (
  id INT AUTO_INCREMENT PRIMARY KEY,
  alternatif_id INT NOT NULL,
  kriteria_id INT NOT NULL,
  nilai DECIMAL(4,1) NOT NULL,
  UNIQUE KEY uq (alternatif_id, kriteria_id),
  FOREIGN KEY (alternatif_id) REFERENCES alternatif(id) ON DELETE CASCADE,
  FOREIGN KEY (kriteria_id) REFERENCES kriteria(id) ON DELETE CASCADE
);

CREATE TABLE hasil_saw (
  id INT AUTO_INCREMENT PRIMARY KEY,
  alternatif_id INT NOT NULL,
  nilai_v DECIMAL(8,4) NOT NULL,
  peringkat INT NOT NULL,
  dihitung_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (alternatif_id) REFERENCES alternatif(id) ON DELETE CASCADE
);

-- ---------- DATA AWAL ----------
INSERT INTO alternatif (kode, nama, deskripsi) VALUES
('A1','Dicoding','Bahasa Indonesia, jenjang kelas berurutan dari dasar web hingga React, ada code review dan sertifikat; campuran gratis/berlangganan'),
('A2','freeCodeCamp','Gratis penuh termasuk sertifikat, kurikulum bertahap HTML/CSS-JavaScript, tantangan interaktif dan 5 proyek wajib per sertifikasi'),
('A3','Codecademy','Editor interaktif di browser, jalur belajar terstruktur; materi lengkap hanya di paket berbayar (Plus/Pro)'),
('A4','W3Schools','Tutorial, editor "Try it Yourself", latihan dan kuis gratis; berfungsi sebagai referensi tanpa jenjang'),
('A5','Coursera','Dikembangkan universitas dan perusahaan; kursus berbayar (pratinjau modul pertama gratis); tidak khusus pemula koding');

INSERT INTO kriteria (kode, nama, jenis, definisi, skala) VALUES
('C1','Biaya','cost','Biaya yang harus dikeluarkan pemula untuk belajar materi dasar','1-5'),
('C2','Kelengkapan materi','benefit','Cakupan topik dasar pemrograman untuk pemula dan kesinambungan jenjangnya','1-5'),
('C3','Kemudahan penggunaan','benefit','Kemudahan akses dan navigasi, termasuk bahasa pengantar dan alur belajar','1-5'),
('C4','Kualitas pembelajaran','benefit','Kejelasan penyampaian materi, struktur kurikulum, dan dukungan belajar','1-5'),
('C5','Ketersediaan latihan praktik','benefit','Fasilitas praktik langsung: editor interaktif, kuis, proyek','1-5');

INSERT INTO bobot (kriteria_id, nilai) VALUES (1,0.194),(2,0.205),(3,0.202),(4,0.199),(5,0.200);

-- DATA SIMULASI (alternatif_id, kriteria_id, nilai)
INSERT INTO nilai_alternatif (alternatif_id, kriteria_id, nilai) VALUES
(1,1,3),(1,2,4),(1,3,5),(1,4,5),(1,5,4),
(2,1,1),(2,2,5),(2,3,3),(2,4,3),(2,5,5),
(3,1,4),(3,2,4),(3,3,4),(3,4,4),(3,5,4),
(4,1,2),(4,2,3),(4,3,4),(4,4,2),(4,5,2),
(5,1,5),(5,2,2),(5,3,2),(5,4,4),(5,5,3);
