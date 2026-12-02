<?php
require_once 'config/koneksi.php';
require_once 'includes/layout.php';
$err = ''; $ok = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $nama = trim($_POST['nama'] ?? ''); $email = trim($_POST['email'] ?? ''); $user = trim($_POST['username'] ?? '');
    $pw = $_POST['password'] ?? '';
    if ($nama === '' || $user === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Lengkapi nama, username, dan email yang valid.';
    elseif (strlen($pw) < 6) $err = 'Kata sandi minimal 6 karakter.';
    elseif ($pw !== ($_POST['konfirmasi'] ?? '')) $err = 'Konfirmasi kata sandi tidak sama.';
    elseif (db_one('SELECT id FROM users WHERE email=? OR username=?', 'ss', [$email, $user])) $err = 'Email atau username sudah dipakai.';
    else {
        db_exec("INSERT INTO users(nama,email,username,password,role,status) VALUES(?,?,?,?,'anggota','menunggu')", 'ssss',
                [$nama, $email, $user, password_hash($pw, PASSWORD_DEFAULT)]);
        $ok = true;
    }
}
kepala('Daftar');
?>
<div style="display:flex;align-items:center;justify-content:center;min-height:100vh;padding:32px;box-sizing:border-box">
<form class="card" method="post" style="width:100%;max-width:440px;padding:32px">
  <h1>Daftar Akun</h1><p class="sub">Akun aktif setelah disetujui admin.</p>
  <?php if ($ok): ?><div class="alert ok" role="status">Pendaftaran berhasil. Tunggu persetujuan admin, lalu <a href="<?= url('login.php') ?>">masuk</a>.</div><?php endif; ?>
  <?php if ($err): ?><div class="alert err" role="alert"><?= e($err) ?></div><?php endif; ?>
  <?= csrf() ?>
  <label class="lb">Nama lengkap<input class="in" name="nama" required></label>
  <label class="lb">Email<input class="in" type="email" name="email" required></label>
  <label class="lb">Username<input class="in" name="username" required></label>
  <label class="lb">Kata sandi<input class="in" type="password" name="password" required></label>
  <label class="lb">Konfirmasi kata sandi<input class="in" type="password" name="konfirmasi" required></label>
  <button class="btn" style="width:100%;justify-content:center">Daftar</button>
  <p style="font-size:13px;text-align:center;margin:18px 0 0;color:#6B5555">Sudah punya akun? <a href="<?= url('login.php') ?>">Masuk</a></p>
</form></div></body></html>
