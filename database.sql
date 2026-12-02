CREATE DATABASE IF NOT EXISTS tempest_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tempest_portal;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS notifikasi, favorit, denda, peminjaman, bab, buku, kategori, pengaturan, users;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','anggota') NOT NULL DEFAULT 'anggota',
  status ENUM('aktif','menunggu','nonaktif') NOT NULL DEFAULT 'menunggu',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE kategori (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE buku (
  id INT AUTO_INCREMENT PRIMARY KEY,
  judul VARCHAR(200) NOT NULL,
  pengarang VARCHAR(120) NOT NULL,
  penerbit VARCHAR(120) DEFAULT NULL,
  tahun YEAR DEFAULT NULL,
  isbn VARCHAR(30) DEFAULT NULL,
  kategori_id INT DEFAULT NULL,
  jenis ENUM('fisik','virtual') NOT NULL DEFAULT 'fisik',
  stok INT NOT NULL DEFAULT 0,
  sinopsis TEXT,
  sampul VARCHAR(120) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE bab (
  id INT AUTO_INCREMENT PRIMARY KEY,
  buku_id INT NOT NULL,
  urutan INT NOT NULL,
  judul VARCHAR(150) NOT NULL,
  isi MEDIUMTEXT NOT NULL,
  UNIQUE KEY uq_bab (buku_id, urutan),
  FOREIGN KEY (buku_id) REFERENCES buku(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE peminjaman (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  buku_id INT NOT NULL,
  tgl_pengajuan TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  tgl_pinjam DATE DEFAULT NULL,
  jatuh_tempo DATE DEFAULT NULL,
  tgl_kembali DATE DEFAULT NULL,
  status ENUM('menunggu','dipinjam','dikembalikan','ditolak','dibatalkan') NOT NULL DEFAULT 'menunggu',
  perpanjangan TINYINT NOT NULL DEFAULT 0,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (buku_id) REFERENCES buku(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE denda (
  id INT AUTO_INCREMENT PRIMARY KEY,
  peminjaman_id INT NOT NULL UNIQUE,
  jumlah INT NOT NULL,
  status ENUM('belum','lunas') NOT NULL DEFAULT 'belum',
  tgl_bayar DATE DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (peminjaman_id) REFERENCES peminjaman(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE favorit (
  user_id INT NOT NULL,
  buku_id INT NOT NULL,
  PRIMARY KEY (user_id, buku_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (buku_id) REFERENCES buku(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifikasi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  pesan VARCHAR(255) NOT NULL,
  dibaca TINYINT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pengaturan (
  kunci VARCHAR(40) PRIMARY KEY,
  nilai VARCHAR(40) NOT NULL
) ENGINE=InnoDB;

INSERT INTO pengaturan VALUES ('max_pinjam','3'),('lama_pinjam','7'),('tarif_denda','2000');

-- Akun contoh: admin / admin123 ; rani, dimas, sinta / anggota123
INSERT INTO users (nama,email,username,password,role,status) VALUES
('Administrator','admin@tempest.local','admin','$2y$10$s13AJ14Fo4ZNUr8UpAKP1.BnNSASgpZs.fgSX1nAVbXl.AnHUgqvu','admin','aktif'),
('Rani Aulia','rani@email.com','rani','$2y$10$iNS52huNlMhnyw3NEwGiPODRaqvutE3pG0MdEA9W/TDiIrV8r5G5e','anggota','aktif'),
('Dimas Pratama','dimas@email.com','dimas','$2y$10$iNS52huNlMhnyw3NEwGiPODRaqvutE3pG0MdEA9W/TDiIrV8r5G5e','anggota','aktif'),
('Sinta Maharani','sinta@email.com','sinta','$2y$10$iNS52huNlMhnyw3NEwGiPODRaqvutE3pG0MdEA9W/TDiIrV8r5G5e','anggota','menunggu');

INSERT INTO kategori (nama) VALUES ('Fantasi'),('Fiksi'),('Sejarah'),('Sains');

INSERT INTO buku (judul,pengarang,penerbit,tahun,isbn,kategori_id,jenis,stok,sinopsis) VALUES
('Bayangan di Menara Timur','Aksara Dewi','Aksara Timur',2022,'978-000-0000-01-1',1,'virtual',0,'Seorang gadis menerima surat tanpa nama yang membawanya ke sebuah menara berkabut.'),
('Kota di Balik Kabut','Raka Wibisono','Aksara Timur',2021,'978-000-0000-02-2',2,'fisik',3,'Seorang arsiparis menemukan peta kota yang tak pernah tercatat.'),
('Sungai yang Lupa Arah','Maya Lestari','Pustaka Nusa',2020,'978-000-0000-03-3',2,'fisik',1,'Sebuah sungai berpindah alur setiap musim, dan desa di tepinya harus ikut berpindah.'),
('Catatan Seorang Penjaga Api','Bagas Hartono','Pustaka Nusa',2019,'978-000-0000-04-4',3,'virtual',0,'Catatan harian seorang penjaga mercusuar tentang kapal yang lewat dan yang tak pernah tiba.'),
('Dasar-Dasar Astronomi Amatir','Lina Kusuma','Cahaya Ilmu',2023,'978-000-0000-05-5',4,'fisik',5,'Panduan mengamati langit malam hanya dengan teropong sederhana.'),
('Peta Samudra Terakhir','Joko Santoso','Cahaya Ilmu',2018,'978-000-0000-06-6',1,'virtual',0,'Petualangan pelaut muda mencari samudra yang hilang dari semua peta.');

INSERT INTO bab (buku_id,urutan,judul,isi) VALUES
(1,1,'Menara Timur','Pagi itu menara tampak lebih tinggi dari biasanya. Kabut menggantung di anak tangga terakhir, menunggu seseorang berani melangkah.'),
(1,2,'Surat Tanpa Nama','Laras menggenggam surat itu erat-erat. Tulisan tangan di baliknya berkata singkat: datanglah sebelum lonceng ketiga.'),
(1,3,'Gerbang Kabut','Gerbang itu terbuka tanpa suara. Di baliknya, lorong panjang menyimpan jejak kaki yang belum kering.'),
(4,1,'Malam Pertama','Lampu mercusuar menyala tepat saat matahari tenggelam. Aku mencatat setiap kapal yang lewat di buku bersampul kulit.'),
(4,2,'Kapal Tanpa Nama','Malam kedua, sebuah kapal lewat tanpa lampu. Aku menunggu sampai fajar, tetapi ia tak pernah muncul di dermaga.'),
(6,1,'Peta yang Kosong','Bima membentangkan peta terakhir milik kakeknya. Bagian tengahnya kosong, hanya ada satu garis tinta yang memudar.');

INSERT INTO peminjaman (user_id,buku_id,tgl_pinjam,jatuh_tempo,status) VALUES
(2,2,DATE_SUB(CURDATE(),INTERVAL 3 DAY),DATE_ADD(CURDATE(),INTERVAL 4 DAY),'dipinjam'),
(3,1,CURDATE(),DATE_ADD(CURDATE(),INTERVAL 7 DAY),'dipinjam');
INSERT INTO peminjaman (user_id,buku_id,status) VALUES (2,3,'menunggu');
UPDATE buku SET stok=2 WHERE id=2;
