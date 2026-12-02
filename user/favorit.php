<?php
require_once '../includes/auth.php'; require_once '../includes/layout.php';
wajib_login('anggota');
$uid = $_SESSION['user']['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bid = (int)($_POST['buku_id'] ?? 0);
    if (db_one('SELECT id FROM buku WHERE id=?', 'i', [$bid])) {
        if (db_exec('DELETE FROM favorit WHERE user_id=? AND buku_id=?', 'ii', [$uid, $bid]) === 0) {
            db_exec('INSERT INTO favorit(user_id,buku_id) VALUES(?,?)', 'ii', [$uid, $bid]);
            flash('Ditambahkan ke favorit.');
        } else { flash('Dihapus dari favorit.'); }
    }
    redirect(($_POST['back'] ?? '') === 'detail' ? 'user/detail.php?id=' . $bid : 'user/favorit.php');
}
$buku = db_all('SELECT b.* FROM favorit f JOIN buku b ON b.id=f.buku_id WHERE f.user_id=? ORDER BY b.judul', 'i', [$uid]);
mulai('Favorit', 'anggota', 'favorit');
?>
<h1>Favorit</h1><p class="sub">Buku yang Anda simpan.</p>
<div class="cat">
<?php foreach ($buku as $b): ?>
  <div class="card bk"><?= sampul($b) ?><div><h3><a href="detail.php?id=<?= $b['id'] ?>"><?= e($b['judul']) ?></a></h3><p><?= e($b['pengarang']) ?></p>
  <p><?= $b['jenis'] === 'virtual' ? '<span class="tag ok">Virtual</span>' : '<span class="tag wait">Fisik</span>' ?></p>
  <a class="btn" href="detail.php?id=<?= $b['id'] ?>"><?= $b['jenis'] === 'virtual' ? 'Pinjam / Baca' : 'Pinjam' ?></a>
  <?= tombol('favorit.php', ['buku_id' => $b['id']], 'Hapus') ?></div></div>
<?php endforeach; if (!$buku): ?><p class="sub">Belum ada favorit. Buka detail buku lalu pilih Tambah ke Favorit.</p><?php endif; ?>
</div>
<?php selesai();
