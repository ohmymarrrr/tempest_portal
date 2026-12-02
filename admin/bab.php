<?php
require_once '../includes/auth.php'; require_once '../includes/layout.php';
wajib_login('admin');
$bid = (int)($_GET['buku_id'] ?? $_POST['buku_id'] ?? 0);
$b = db_one("SELECT * FROM buku WHERE id=? AND jenis='virtual'", 'i', [$bid]);
if (!$b) redirect('admin/buku.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (($_POST['aksi'] ?? '') === 'hapus') {
            db_exec('DELETE FROM bab WHERE id=? AND buku_id=?', 'ii', [(int)$_POST['id'], $bid]);
            flash('Bab dihapus.');
        } elseif (trim($_POST['judul'] ?? '') !== '' && trim($_POST['isi'] ?? '') !== '') {
            $v = [(int)$_POST['urutan'], trim($_POST['judul']), $_POST['isi']];
            if (!empty($_POST['id'])) {
                db_exec('UPDATE bab SET urutan=?,judul=?,isi=? WHERE id=? AND buku_id=?', 'issii', array_merge($v, [(int)$_POST['id'], $bid]));
            } else {
                db_exec('INSERT INTO bab(urutan,judul,isi,buku_id) VALUES(?,?,?,?)', 'issi', array_merge($v, [$bid]));
            }
            flash('Bab disimpan.');
        } else { flash('Judul dan isi bab wajib diisi.', 'err'); }
    } catch (mysqli_sql_exception $ex) { flash('Nomor bab sudah dipakai.', 'err'); }
    redirect('admin/bab.php?buku_id=' . $bid);
}
$bab = db_all('SELECT id,urutan,judul FROM bab WHERE buku_id=? ORDER BY urutan', 'i', [$bid]);
$edit = isset($_GET['edit']) ? db_one('SELECT * FROM bab WHERE id=? AND buku_id=?', 'ii', [(int)$_GET['edit'], $bid]) : null;
$next = (int)db_one('SELECT COALESCE(MAX(urutan),0)+1 n FROM bab WHERE buku_id=?', 'i', [$bid])['n'];
mulai('Bab Buku', 'admin', 'buku');
?>
<div class="hd"><h1>Bab: <?= e($b['judul']) ?></h1><a class="btn2" href="buku.php">Kembali ke Data Buku</a></div>
<div class="r2">
<div class="card"><h2>Daftar bab</h2>
  <?php foreach ($bab as $x): ?>
    <div class="li"><span>Bab <?= $x['urutan'] ?>: <?= e($x['judul']) ?></span>
    <span><a class="btn2" href="?buku_id=<?= $bid ?>&edit=<?= $x['id'] ?>">Ubah</a>
    <?= tombol('bab.php', ['aksi' => 'hapus', 'id' => $x['id'], 'buku_id' => $bid], 'Hapus', 'Hapus bab ini?') ?></span></div>
  <?php endforeach; if (!$bab): ?><p class="sub">Belum ada bab.</p><?php endif; ?>
</div>
<form class="card" method="post"><?= csrf() ?><h2><?= $edit ? 'Ubah bab' : 'Tambah bab' ?></h2>
  <input type="hidden" name="buku_id" value="<?= $bid ?>"><input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">
  <label class="lb">Nomor bab<input class="in" type="number" name="urutan" min="1" value="<?= e($edit['urutan'] ?? $next) ?>" required></label>
  <label class="lb">Judul bab<input class="in" name="judul" value="<?= e($edit['judul'] ?? '') ?>" required></label>
  <label class="lb">Isi bab<textarea class="in" name="isi" rows="10" style="padding:12px" required><?= e($edit['isi'] ?? '') ?></textarea></label>
  <button class="btn">Simpan Bab</button>
</form></div>
<?php selesai();
