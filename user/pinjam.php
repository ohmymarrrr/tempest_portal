<?php
require_once '../includes/auth.php';
wajib_login('anggota');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('user/katalog.php');
$uid = $_SESSION['user']['id']; $bid = (int)($_POST['buku_id'] ?? 0);
$b = db_one('SELECT * FROM buku WHERE id=?', 'i', [$bid]);
if (!$b) redirect('user/katalog.php');
$jumlahAktif = db_one("SELECT COUNT(*) n FROM peminjaman WHERE user_id=? AND status IN('menunggu','dipinjam')", 'i', [$uid])['n'];
$sama = db_one("SELECT id FROM peminjaman WHERE user_id=? AND buku_id=? AND status IN('menunggu','dipinjam')", 'ii', [$uid, $bid]);
$dendaBelum = db_one("SELECT COUNT(*) n FROM denda d JOIN peminjaman p ON p.id=d.peminjaman_id WHERE p.user_id=? AND d.status='belum'", 'i', [$uid])['n'];
if ($dendaBelum > 0) flash('Lunasi denda Anda terlebih dahulu sebelum meminjam.', 'err');
elseif ($sama) flash('Anda sudah meminjam atau mengajukan buku ini.', 'err');
elseif ($jumlahAktif >= setting('max_pinjam')) flash('Batas maksimal peminjaman (' . setting('max_pinjam') . ' buku) tercapai.', 'err');
elseif ($b['jenis'] === 'fisik' && $b['stok'] < 1) flash('Stok buku habis.', 'err');
elseif ($b['jenis'] === 'virtual') {
    db_exec("INSERT INTO peminjaman(user_id,buku_id,status,tgl_pinjam,jatuh_tempo) VALUES(?,?,'dipinjam',CURDATE(),DATE_ADD(CURDATE(),INTERVAL ? DAY))", 'iii', [$uid, $bid, setting('lama_pinjam')]);
    flash('Buku virtual berhasil dipinjam. Selamat membaca.');
    redirect('user/baca.php?id=' . $bid);
} else {
    db_exec("INSERT INTO peminjaman(user_id,buku_id,status) VALUES(?,?,'menunggu')", 'ii', [$uid, $bid]);
    flash('Pengajuan terkirim. Tunggu persetujuan admin.');
    redirect('user/peminjaman_saya.php');
}
redirect('user/detail.php?id=' . $bid);
