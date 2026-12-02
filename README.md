# Tempest Portal - Aplikasi Perpustakaan (PHP native + MySQLi)

## Instalasi (XAMPP)
1. Salin folder ini ke `C:\xampp\htdocs\tempest_portal`.
2. Jalankan Apache dan MySQL di XAMPP.
3. Buka phpMyAdmin, tab Import, pilih `database.sql`, lalu jalankan.
4. Cek `config/koneksi.php` (host, user, password, dan `BASE` = nama folder).
5. Buka http://localhost/tempest_portal/

## Akun contoh
- Admin: `admin` / `admin123`
- Anggota: `rani` atau `dimas` / `anggota123`; `sinta` / `anggota123` masih menunggu persetujuan.
Ganti kata sandi admin setelah login pertama.

## Struktur
- `config/koneksi.php`: koneksi, sesi, fungsi bantu (prepared statement, CSRF, flash)
- `includes/`: otorisasi per peran dan layout sidebar tetap
- `admin/`: dashboard, buku, kategori, bab, anggota, peminjaman, pengembalian, denda, laporan
- `user/`: katalog, detail, pinjam, peminjaman saya, baca virtual, favorit, profil, notifikasi
- `uploads/`: sampul buku; `assets/img/testarosa.jpg`: gambar halaman login (opsional)

## Aturan bisnis
- Buku fisik: diajukan anggota, disetujui admin, stok berkurang saat disetujui.
- Buku virtual: langsung dipinjam, dibaca per bab, dikembalikan otomatis saat jatuh tempo.
- Batas pinjam, lama pinjam, dan tarif denda diatur di Pengembalian & Denda.
- Denda dibuat otomatis saat buku fisik dikembalikan terlambat; denda belum lunas memblokir peminjaman baru.
