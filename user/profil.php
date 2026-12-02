<?php
require_once '../includes/auth.php'; require_once '../includes/layout.php';
wajib_login('anggota');
$uid = $_SESSION['user']['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['aksi'] ?? '';
    if ($a === 'profil') {
        $nama = trim($_POST['nama'] ?? ''); $email = trim($_POST['email'] ?? '');
        if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) flash('Nama dan email valid wajib diisi.', 'err');
        elseif (db_one('SELECT id FROM users WHERE email=? AND id<>?', 'si', [$email, $uid])) flash('Email sudah dipakai akun lain.', 'err');
        else {
            db_exec('UPDATE users SET nama=?,email=? WHERE id=?', 'ssi', [$nama, $email, $uid]);
            $_SESSION['user']['nama'] = $nama; flash('Profil disimpan.');
        }
    } elseif ($a === 'sandi') {
        $u = db_one('SELECT password FROM users WHERE id=?', 'i', [$uid]);
        $baru = $_POST['baru'] ?? '';
        if (!password_verify($_POST['lama'] ?? '', $u['password'])) flash('Kata sandi lama salah.', 'err');
        elseif (strlen($baru) < 6) flash('Kata sandi baru minimal 6 karakter.', 'err');
        elseif ($baru !== ($_POST['konfirmasi'] ?? '')) flash('Konfirmasi kata sandi tidak sama.', 'err');
        else { db_exec('UPDATE users SET password=? WHERE id=?', 'si', [password_hash($baru, PASSWORD_DEFAULT), $uid]); flash('Kata sandi diubah.'); }
    } elseif ($a === 'baca_notif') {
        db_exec('UPDATE notifikasi SET dibaca=1 WHERE user_id=?', 'i', [$uid]); flash('Semua notifikasi ditandai dibaca.');
    }
    redirect('user/profil.php');
}
$u = db_one('SELECT nama,email,username FROM users WHERE id=?', 'i', [$uid]);
$nt = db_all('SELECT * FROM notifikasi WHERE user_id=? ORDER BY id DESC LIMIT 10', 'i', [$uid]);
// Pengingat jatuh tempo (3 hari ke depan) dibuat sekali per hari per buku.
foreach (db_all("SELECT p.id,b.judul FROM peminjaman p JOIN buku b ON b.id=p.buku_id WHERE p.user_id=? AND p.status='dipinjam' AND p.jatuh_tempo BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)", 'i', [$uid]) as $r) {
    $msg = 'Pengingat: "' . $r['judul'] . '" segera jatuh tempo.';
    if (!db_one('SELECT id FROM notifikasi WHERE user_id=? AND pesan=? AND DATE(created_at)=CURDATE()', 'is', [$uid, $msg])) {
        notif($uid, $msg);
        array_unshift($nt, ['pesan' => $msg, 'dibaca' => 0, 'created_at' => date('Y-m-d H:i:s')]);
    }
}
mulai('Profil', 'anggota', 'profil');
?>
<h1>Profil</h1><p class="sub">Kelola data akun dan lihat notifikasi. Username: <?= e($u['username']) ?></p>
<div class="r2"><div style="display:grid;gap:16px">
<form class="card" method="post"><?= csrf() ?><input type="hidden" name="aksi" value="profil"><h2>Data profil</h2>
  <div class="fg"><label>Nama lengkap<input class="in" name="nama" value="<?= e($u['nama']) ?>" required></label>
  <label>Email<input class="in" type="email" name="email" value="<?= e($u['email']) ?>" required></label></div><button class="btn">Simpan</button></form>
<form class="card" method="post"><?= csrf() ?><input type="hidden" name="aksi" value="sandi"><h2>Ubah kata sandi</h2>
  <div class="fg"><label>Kata sandi lama<input class="in" type="password" name="lama" required></label>
  <label>Kata sandi baru<input class="in" type="password" name="baru" required></label>
  <label>Konfirmasi kata sandi baru<input class="in" type="password" name="konfirmasi" required></label></div><button class="btn">Ubah Kata Sandi</button></form>
</div>
<div class="card"><div class="hd"><h2 style="margin:0">Notifikasi</h2><?= tombol('profil.php', ['aksi' => 'baca_notif'], 'Tandai dibaca') ?></div>
<?php foreach ($nt as $n): ?><div class="li" style="display:block"><span style="<?= $n['dibaca'] ? '' : 'font-weight:600' ?>"><?= e($n['pesan']) ?></span><br><span class="lbl"><?= tgl($n['created_at']) ?></span></div>
<?php endforeach; if (!$nt): ?><p class="sub">Belum ada notifikasi.</p><?php endif; ?></div></div>
<?php selesai();
