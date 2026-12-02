<?php
require_once '../includes/auth.php'; require_once '../includes/layout.php';
wajib_login('anggota');
$uid = $_SESSION['user']['id'];
$q = trim($_GET['q'] ?? ''); $jenis = $_GET['jenis'] ?? ''; $kat = (int)($_GET['kat'] ?? 0);
$sql = 'SELECT b.*,k.nama kategori FROM buku b LEFT JOIN kategori k ON k.id=b.kategori_id WHERE (b.judul LIKE ? OR b.pengarang LIKE ?)';
$t = 'ss'; $p = ["%$q%", "%$q%"];
if (in_array($jenis, ['fisik', 'virtual'], true)) { $sql .= ' AND b.jenis=?'; $t .= 's'; $p[] = $jenis; }
if ($kat) { $sql .= ' AND b.kategori_id=?'; $t .= 'i'; $p[] = $kat; }
$buku = db_all($sql . ' ORDER BY b.id DESC', $t, $p);
$kats = db_all('SELECT * FROM kategori ORDER BY nama');
$link = fn($o) => '?' . http_build_query(array_filter(array_merge(['q' => $q, 'jenis' => $jenis, 'kat' => $kat], $o)));
mulai('Katalog Buku', 'anggota', 'katalog');
?>
<h1>Katalog Buku</h1><p class="sub">Pinjam buku fisik atau baca buku virtual langsung di aplikasi.</p>
<form method="get"><input type="hidden" name="jenis" value="<?= e($jenis) ?>"><input type="hidden" name="kat" value="<?= $kat ?>">
  <label class="lb"><span style="position:absolute;left:-9999px">Cari buku</span><input class="in" type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul atau pengarang" style="margin-bottom:0"></label></form>
<div class="chips">
  <a class="chip<?= !$jenis && !$kat ? ' on' : '' ?>" style="text-decoration:none" href="katalog.php">Semua</a>
  <a class="chip<?= $jenis === 'fisik' ? ' on' : '' ?>" style="text-decoration:none" href="<?= $link(['jenis' => 'fisik']) ?>">Fisik</a>
  <a class="chip<?= $jenis === 'virtual' ? ' on' : '' ?>" style="text-decoration:none" href="<?= $link(['jenis' => 'virtual']) ?>">Virtual</a>
  <?php foreach ($kats as $k): ?><a class="chip<?= $kat == $k['id'] ? ' on' : '' ?>" style="text-decoration:none" href="<?= $link(['kat' => $k['id']]) ?>"><?= e($k['nama']) ?></a><?php endforeach; ?>
</div>
<div class="cat">
<?php foreach ($buku as $b): ?>
  <div class="card bk"><?= sampul($b) ?>
    <div><h3><a href="detail.php?id=<?= $b['id'] ?>"><?= e($b['judul']) ?></a></h3><p><?= e($b['pengarang']) ?></p>
    <p><?= $b['jenis'] === 'virtual' ? '<span class="tag ok">Virtual</span>' : '<span class="tag wait">Fisik</span> Stok ' . (int)$b['stok'] ?></p>
    <a class="btn2" href="detail.php?id=<?= $b['id'] ?>">Lihat detail</a></div></div>
<?php endforeach; if (!$buku): ?><p class="sub">Buku tidak ditemukan. Coba kata kunci lain.</p><?php endif; ?>
</div>
<?php selesai();
