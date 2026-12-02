<?php
require_once 'config/koneksi.php';
if (!empty($_SESSION['user'])) redirect('index.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = trim($_POST['id'] ?? '');
    $u = db_one('SELECT * FROM users WHERE username=? OR email=?', 'ss', [$id, $id]);
    if (!$u || !password_verify($_POST['password'] ?? '', $u['password'])) {
        $err = 'Username/email atau kata sandi salah.';
    } elseif ($u['status'] === 'menunggu') {
        $err = 'Akun Anda masih menunggu persetujuan admin.';
    } elseif ($u['status'] === 'nonaktif') {
        $err = 'Akun Anda dinonaktifkan. Hubungi admin.';
    } else {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $u['id'], 'nama' => $u['nama'], 'role' => $u['role']];
        redirect('index.php');
    }
}
require_once 'includes/layout.php';
kepala('Masuk');
$gambar = file_exists(__DIR__ . '/assets/img/testarosa.jpg');
?>
<div class="wrap" style="display:flex;min-height:100vh">
<section style="flex:1;background:#7A1426;color:#F6E7C1;padding:56px;box-sizing:border-box;display:flex;flex-direction:column;gap:20px;justify-content:center">
  <div style="font-family:'Playfair Display',serif;font-size:48px;color:#fff;line-height:1.1">Tempest Portal</div>
  <p style="margin:0;font-size:16px;max-width:420px">Perpustakaan digital untuk meminjam buku fisik dan membaca buku virtual per bab.</p>
  <?php if ($gambar): ?>
    <img src="<?= url('assets/img/testarosa.jpg') ?>" alt="Ilustrasi Testarosa" style="max-width:460px;width:100%;border-radius:12px;border:2px solid #E6C77A">
  <?php else: ?>
    <div style="border:2px dashed #E6C77A;border-radius:12px;height:240px;display:flex;align-items:center;justify-content:center;font-size:13px;max-width:460px">Letakkan gambar di assets/img/testarosa.jpg</div>
  <?php endif; ?>
</section>
<section style="flex:1;display:flex;align-items:center;justify-content:center;padding:40px;box-sizing:border-box">
<form class="card" method="post" style="width:100%;max-width:400px;padding:32px">
  <h1>Masuk</h1><p class="sub">Gunakan akun admin atau anggota.</p>
  <?php if ($err): ?><div class="alert err" role="alert"><?= e($err) ?></div><?php endif; ?>
  <?= csrf() ?>
  <label class="lb">Username atau email<input class="in" name="id" required autofocus value="<?= e($_POST['id'] ?? '') ?>"></label>
  <label class="lb">Kata sandi<input class="in" type="password" name="password" required></label>
  <button class="btn" style="width:100%;justify-content:center">Masuk</button>
  <p style="font-size:13px;text-align:center;margin:18px 0 0;color:#6B5555">Belum punya akun? <a href="<?= url('register.php') ?>">Daftar</a></p>
</form></section></div></body></html>
