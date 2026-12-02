<?php
require_once '../includes/auth.php'; require_once '../includes/layout.php';
wajib_login('anggota');
$uid = $_SESSION['user']['id']; $id = (int)($_GET['id'] ?? 0);
$b = db_one('SELECT b.*,k.nama kategori FROM buku b LEFT JOIN kategori k ON k.id=b.kategori_id WHERE b.id=?', 'i', [$id]);
if (!$b) redirect('user/katalog.php');
$fav = db_one('SELECT 1 x FROM favorit WHERE user_id=? AND buku_id=?', 'ii', [$uid, $id]);
$aktif = db_one("SELECT id FROM peminjaman WHERE user_id=? AND buku_id=? AND status IN('menunggu','dipinjam')", 'ii', [$uid, $id]);
$bab = $b['jenis'] === 'virtual' ? db_all('SELECT urutan,judul FROM bab WHERE buku_id=? ORDER BY urutan', 'i', [$id]) : [];
mulai($b['judul'], 'anggota', 'katalog');
?>
<p class="sub" style="margin-bottom:12px"><a href="katalog.php">&larr; Kembali ke katalog</a></p>
<div class="card bk" style="gap:28px;flex-wrap:wrap"><?= sampul($b, 'cv lg') ?>
<div style="flex:1;min-width:280px"><h1><?= e($b['judul']) ?></h1><p style="font-size:15px"><?= e($b['pengarang']) ?></p>
  <p><?= $b['jenis'] === 'virtual' ? '<span class="tag ok">Virtual</span>' : '<span class="tag wait">Fisik</span> ' . ($b['stok'] > 0 ? '<span class="tag ok">Tersedia, stok ' . (int)$b['stok'] . '</span>' : '<span class="tag late">Stok habis</span>') ?></p>
  <div class="lbl" style="line-height:1.8">Penerbit: <?= e($b['penerbit'] ?: '-') ?> &middot; Tahun: <?= e($b['tahun'] ?: '-') ?> &middot; ISBN: <?= e($b['isbn'] ?: '-') ?> &middot; Kategori: <?= e($b['kategori'] ?? '-') ?></div>
  <p style="font-size:14px;margin:16px 0"><?= nl2br(e($b['sinopsis'])) ?></p>
  <?php if ($aktif): ?>
    <?= $b['jenis'] === 'virtual' ? '<a class="btn" href="baca.php?id=' . $id . '">Lanjut Baca</a> ' : '<span class="tag wait">Pengajuan Anda sedang diproses</span> ' ?>
  <?php else: ?>
    <?= tombol('pinjam.php', ['buku_id' => $id], $b['jenis'] === 'virtual' ? 'Pinjam dan Baca' : 'Ajukan Pinjam', '', 'btn') ?>
  <?php endif; ?>
  <?= tombol('favorit.php', ['aksi' => 'toggle', 'buku_id' => $id, 'back' => 'detail'], $fav ? 'Hapus dari Favorit' : 'Tambah ke Favorit') ?>
  <p class="sub" style="margin:16px 0 0">Maksimal <?= setting('max_pinjam') ?> buku dengan masa pinjam <?= setting('lama_pinjam') ?> hari. Denda belum lunas menghalangi peminjaman baru.</p>
</div></div>
<?php if ($bab): ?><div class="card" style="margin-top:16px"><h2>Daftar bab</h2>
  <?php foreach ($bab as $x): ?><div class="li">Bab <?= $x['urutan'] ?>: <?= e($x['judul']) ?></div><?php endforeach; ?></div><?php endif; ?>
<?php selesai();
