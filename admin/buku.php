<?php
require_once '../includes/auth.php'; require_once '../includes/layout.php';
wajib_login('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['aksi'] ?? '';
    try {
        if ($a === 'hapus_buku') {
            $b = db_one('SELECT sampul FROM buku WHERE id=?', 'i', [(int)$_POST['id']]);
            db_exec('DELETE FROM buku WHERE id=?', 'i', [(int)$_POST['id']]);
            if ($b && $b['sampul']) @unlink(__DIR__ . '/../uploads/' . basename($b['sampul']));
            flash('Buku dihapus.');
        } elseif ($a === 'tambah_kat' && trim($_POST['nama'] ?? '') !== '') {
            db_exec('INSERT INTO kategori(nama) VALUES(?)', 's', [trim($_POST['nama'])]);
            flash('Kategori ditambahkan.');
        } elseif ($a === 'ubah_kat' && trim($_POST['nama'] ?? '') !== '') {
            db_exec('UPDATE kategori SET nama=? WHERE id=?', 'si', [trim($_POST['nama']), (int)$_POST['id']]);
            flash('Kategori diperbarui.');
        } elseif ($a === 'hapus_kat') {
            db_exec('DELETE FROM kategori WHERE id=?', 'i', [(int)$_POST['id']]);
            flash('Kategori dihapus.');
        }
    } catch (mysqli_sql_exception $ex) {
        flash($a === 'hapus_buku' ? 'Buku tidak bisa dihapus karena sudah punya riwayat peminjaman.' : 'Nama kategori sudah ada.', 'err');
    }
    redirect('admin/buku.php');
}
$q = trim($_GET['q'] ?? ''); $jenis = $_GET['jenis'] ?? '';
$sql = 'SELECT b.*,k.nama kategori FROM buku b LEFT JOIN kategori k ON k.id=b.kategori_id WHERE (b.judul LIKE ? OR b.pengarang LIKE ? OR b.isbn LIKE ?)';
$t = 'sss'; $p = ["%$q%", "%$q%", "%$q%"];
if (in_array($jenis, ['fisik', 'virtual'], true)) { $sql .= ' AND b.jenis=?'; $t .= 's'; $p[] = $jenis; }
$buku = db_all($sql . ' ORDER BY b.id DESC', $t, $p);
$kats = db_all('SELECT * FROM kategori ORDER BY nama');
mulai('Data Buku', 'admin', 'buku');
?>
<div class="hd"><h1>Data Buku</h1><a class="btn" href="buku_form.php">+ Tambah Buku</a></div>
<div class="r2">
<div class="card">
  <div class="chips" style="margin:0 0 12px">
    <?php foreach ([''=>'Semua','fisik'=>'Fisik','virtual'=>'Virtual'] as $k=>$l): ?>
      <a class="chip<?= $jenis===$k?' on':'' ?>" style="text-decoration:none" href="?jenis=<?= $k ?>&q=<?= urlencode($q) ?>"><?= $l ?></a>
    <?php endforeach; ?>
  </div>
  <form method="get"><input type="hidden" name="jenis" value="<?= e($jenis) ?>">
    <label class="lb">Cari buku<input class="in" type="search" name="q" value="<?= e($q) ?>" placeholder="Judul, pengarang, atau ISBN"></label></form>
  <div class="tw"><table><tr><th>Judul</th><th>Kategori</th><th>Jenis</th><th>Stok</th><th>Aksi</th></tr>
  <?php foreach ($buku as $b): ?>
    <tr><td><?= e($b['judul']) ?></td><td><?= e($b['kategori'] ?? '-') ?></td><td><?= e(ucfirst($b['jenis'])) ?></td>
    <td><?= $b['jenis'] === 'fisik' ? (int)$b['stok'] : '-' ?></td>
    <td><a class="btn2" href="buku_form.php?id=<?= $b['id'] ?>">Ubah</a>
      <?php if ($b['jenis'] === 'virtual'): ?><a class="btn2" href="bab.php?buku_id=<?= $b['id'] ?>">Bab</a><?php endif; ?>
      <?= tombol('buku.php', ['aksi' => 'hapus_buku', 'id' => $b['id']], 'Hapus', 'Hapus buku ini?') ?></td></tr>
  <?php endforeach; if (!$buku): ?><tr><td colspan="5">Tidak ada buku.</td></tr><?php endif; ?>
  </table></div>
</div>
<div class="card"><h2>Kategori</h2>
  <?php foreach ($kats as $k): ?>
    <div class="li"><form method="post" style="display:flex;gap:6px;flex:1"><?= csrf() ?>
      <input type="hidden" name="aksi" value="ubah_kat"><input type="hidden" name="id" value="<?= $k['id'] ?>">
      <label style="flex:1"><span style="position:absolute;left:-9999px">Nama kategori</span><input class="in" name="nama" value="<?= e($k['nama']) ?>" style="margin:0"></label>
      <button class="btn2">Simpan</button></form>
      <?= tombol('buku.php', ['aksi' => 'hapus_kat', 'id' => $k['id']], 'Hapus', 'Hapus kategori ini?') ?></div>
  <?php endforeach; ?>
  <form method="post" style="margin-top:16px"><?= csrf() ?><input type="hidden" name="aksi" value="tambah_kat">
    <label class="lb">Kategori baru<input class="in" name="nama" required></label><button class="btn">Tambah Kategori</button></form>
</div>
</div>
<?php selesai();
