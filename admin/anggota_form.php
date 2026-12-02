<?php
require_once '../includes/auth.php'; require_once '../includes/layout.php';
wajib_login('admin');
$id = (int)($_GET['id'] ?? 0);
$u = $id ? db_one("SELECT * FROM users WHERE id=? AND role='anggota'", 'i', [$id]) : null;
if ($id && !$u) redirect('admin/anggota.php');
$d = $u ?? ['nama' => '', 'email' => '', 'username' => '', 'status' => 'aktif'];
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['nama', 'email', 'username'] as $f) $d[$f] = trim($_POST[$f] ?? '');
    $d['status'] = in_array($_POST['status'] ?? '', ['aktif', 'menunggu', 'nonaktif'], true) ? $_POST['status'] : 'aktif';
    $pw = $_POST['password'] ?? '';
    if ($d['nama'] === '' || $d['username'] === '' || !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $err = 'Nama, username, dan email valid wajib diisi.';
    elseif (!$id && strlen($pw) < 6) $err = 'Kata sandi minimal 6 karakter.';
    elseif ($pw !== '' && strlen($pw) < 6) $err = 'Kata sandi minimal 6 karakter.';
    elseif (db_one('SELECT id FROM users WHERE (email=? OR username=?) AND id<>?', 'ssi', [$d['email'], $d['username'], $id])) $err = 'Email atau username sudah dipakai.';
    else {
        if ($id) {
            db_exec('UPDATE users SET nama=?,email=?,username=?,status=? WHERE id=?', 'ssssi', [$d['nama'], $d['email'], $d['username'], $d['status'], $id]);
            if ($pw !== '') db_exec('UPDATE users SET password=? WHERE id=?', 'si', [password_hash($pw, PASSWORD_DEFAULT), $id]);
        } else {
            db_exec("INSERT INTO users(nama,email,username,password,role,status) VALUES(?,?,?,?,'anggota',?)", 'sssss',
                    [$d['nama'], $d['email'], $d['username'], password_hash($pw, PASSWORD_DEFAULT), $d['status']]);
        }
        flash('Data anggota disimpan.');
        redirect('admin/anggota.php');
    }
}
mulai($id ? 'Ubah Anggota' : 'Tambah Anggota', 'admin', 'anggota');
?>
<h1><?= $id ? 'Ubah Anggota' : 'Tambah Anggota' ?></h1><p class="sub">&nbsp;</p>
<?php if ($err): ?><div class="alert err" role="alert"><?= e($err) ?></div><?php endif; ?>
<form class="card" method="post" style="max-width:640px"><?= csrf() ?>
<div class="fg">
  <label>Nama lengkap<input class="in" name="nama" value="<?= e($d['nama']) ?>" required></label>
  <label>Email<input class="in" type="email" name="email" value="<?= e($d['email']) ?>" required></label>
  <label>Username<input class="in" name="username" value="<?= e($d['username']) ?>" required></label>
  <label>Kata sandi<?= $id ? ' (kosongkan jika tidak diubah)' : '' ?><input class="in" type="password" name="password"></label>
  <label>Status<select class="in" name="status"><?php foreach (['aktif', 'menunggu', 'nonaktif'] as $s): ?><option value="<?= $s ?>"<?= $d['status'] === $s ? ' selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></label>
</div>
<button class="btn">Simpan</button> <a class="btn2" href="anggota.php">Batal</a></form>
<?php selesai();
