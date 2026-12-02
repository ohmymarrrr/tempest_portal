<?php
require_once '../includes/auth.php'; require_once '../includes/layout.php';
wajib_login('anggota');
$uid = $_SESSION['user']['id']; $bid = (int)($_GET['id'] ?? 0);
$pm = db_one("SELECT p.*,b.judul,DATEDIFF(p.jatuh_tempo,CURDATE()) sisa FROM peminjaman p JOIN buku b ON b.id=p.buku_id
  WHERE p.user_id=? AND p.buku_id=? AND b.jenis='virtual' AND p.status='dipinjam' AND p.jatuh_tempo>=CURDATE()", 'ii', [$uid, $bid]);
if (!$pm) { flash('Pinjam buku virtual ini terlebih dahulu untuk membacanya.', 'err'); redirect('user/detail.php?id=' . $bid); }
$bab = db_all('SELECT * FROM bab WHERE buku_id=? ORDER BY urutan', 'i', [$bid]);
$i = 0;
foreach ($bab as $k => $x) if ($x['urutan'] == ($_GET['b'] ?? $bab[0]['urutan'] ?? 0)) $i = $k;
$cur = $bab[$i] ?? null;
kepala($pm['judul']);
?>
<div style="min-height:100vh;background:#FBF6EE">
<header style="background:#7A1426;color:#fff;padding:14px 32px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
  <a href="detail.php?id=<?= $bid ?>" style="color:#F6E7C1">&larr; Kembali</a>
  <strong style="font-family:'Playfair Display',serif"><?= e($pm['judul']) ?></strong>
  <span style="font-size:13px;color:#F6E7C1"><?= $cur ? 'Bab ' . ($i + 1) . ' dari ' . count($bab) . ' &middot; ' : '' ?>sisa <?= (int)$pm['sisa'] ?> hari</span></header>
<article class="card" style="max-width:720px;margin:32px auto;padding:40px;line-height:1.8;font-size:16px">
<?php if ($cur): ?>
  <h2 style="font-size:26px;color:#7A1426">Bab <?= $cur['urutan'] ?>: <?= e($cur['judul']) ?></h2>
  <?= nl2br(e($cur['isi'])) ?>
<?php else: ?><p>Isi buku ini belum ditambahkan admin.</p><?php endif; ?>
<div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-top:32px">
  <?= $i > 0 ? '<a class="btn2" href="?id=' . $bid . '&b=' . $bab[$i - 1]['urutan'] . '">&larr; Bab sebelumnya</a>' : '<span></span>' ?>
  <?= tombol('peminjaman_saya.php', ['id' => $pm['id'], 'aksi' => 'kembalikan'], 'Kembalikan Buku', 'Kembalikan buku ini?') ?>
  <?= $i < count($bab) - 1 ? '<a class="btn" href="?id=' . $bid . '&b=' . $bab[$i + 1]['urutan'] . '">Bab berikutnya &rarr;</a>' : '<span></span>' ?>
</div></article></div></body></html>
