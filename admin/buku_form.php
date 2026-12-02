<?php
require_once '../includes/auth.php'; require_once '../includes/layout.php';
wajib_login('admin');
$id = (int)($_GET['id'] ?? 0);
$b = $id ? db_one('SELECT * FROM buku WHERE id=?', 'i', [$id]) : null;
if ($id && !$b) redirect('admin/buku.php');
$err = '';
$d = $b ?? ['judul'=>'','pengarang'=>'','penerbit'=>'','tahun'=>'','isbn'=>'','kategori_id'=>'','jenis'=>'fisik','stok'=>1,'sinopsis'=>'','sampul'=>null];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['judul','pengarang','penerbit','isbn','sinopsis'] as $f) $d[$f] = trim($_POST[$f] ?? '');
    $d['tahun'] = (int)($_POST['tahun'] ?? 0) ?: null;
    $d['kategori_id'] = (int)($_POST['kategori_id'] ?? 0) ?: null;
    $d['jenis'] = ($_POST['jenis'] ?? '') === 'virtual' ? 'virtual' : 'fisik';
    $d['stok'] = $d['jenis'] === 'virtual' ? 0 : max(0, (int)($_POST['stok'] ?? 0));
    $sampul = $b['sampul'] ?? null;
    if ($d['judul'] === '' || $d['pengarang'] === '') $err = 'Judul dan pengarang wajib diisi.';
    if (!$err && !empty($_FILES['sampul']['name']) && $_FILES['sampul']['error'] === UPLOAD_ERR_OK) {
        $info = @getimagesize($_FILES['sampul']['tmp_name']);
        $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
        if (!$ext || $_FILES['sampul']['size'] > 2 * 1024 * 1024) {
            $err = 'Sampul harus JPG, PNG, atau WEBP maksimal 2 MB.';
        } else {
            $nama = bin2hex(random_bytes(8)) . '.' . $ext;
            move_uploaded_file($_FILES['sampul']['tmp_name'], __DIR__ . '/../uploads/' . $nama);
            if ($sampul) @unlink(__DIR__ . '/../uploads/' . basename($sampul));
            $sampul = $nama;
        }
    }
    if (!$err) {
        $v = [$d['judul'],$d['pengarang'],$d['penerbit'],$d['tahun'],$d['isbn'],$d['kategori_id'],$d['jenis'],$d['stok'],$d['sinopsis'],$sampul];
        if ($id) {
            db_exec('UPDATE buku SET judul=?,pengarang=?,penerbit=?,tahun=?,isbn=?,kategori_id=?,jenis=?,stok=?,sinopsis=?,sampul=? WHERE id=?', 'sssisisissi', array_merge($v, [$id]));
        } else {
            db_exec('INSERT INTO buku(judul,pengarang,penerbit,tahun,isbn,kategori_id,jenis,stok,sinopsis,sampul) VALUES(?,?,?,?,?,?,?,?,?,?)', 'sssisisiss', $v);
            $id = db_id();
        }
        flash('Buku disimpan.');
        redirect($d['jenis'] === 'virtual' ? 'admin/bab.php?buku_id=' . $id : 'admin/buku.php');
    }
}
$kats = db_all('SELECT * FROM kategori ORDER BY nama');
mulai($id ? 'Ubah Buku' : 'Tambah Buku', 'admin', 'buku');
?>
<h1><?= $id ? 'Ubah Buku' : 'Tambah Buku' ?></h1><p class="sub">Untuk buku virtual, isi bab setelah data disimpan.</p>
<?php if ($err): ?><div class="alert err" role="alert"><?= e($err) ?></div><?php endif; ?>
<form class="card" method="post" enctype="multipart/form-data" style="max-width:860px"><?= csrf() ?>
<div class="fg">
  <label>Judul<input class="in" name="judul" value="<?= e($d['judul']) ?>" required></label>
  <label>Pengarang<input class="in" name="pengarang" value="<?= e($d['pengarang']) ?>" required></label>
  <label>Penerbit<input class="in" name="penerbit" value="<?= e($d['penerbit']) ?>"></label>
  <label>Tahun terbit<input class="in" name="tahun" type="number" min="1000" max="2100" value="<?= e($d['tahun']) ?>"></label>
  <label>ISBN<input class="in" name="isbn" value="<?= e($d['isbn']) ?>"></label>
  <label>Kategori<select class="in" name="kategori_id"><option value="">-</option>
    <?php foreach ($kats as $k): ?><option value="<?= $k['id'] ?>"<?= $k['id'] == $d['kategori_id'] ? ' selected' : '' ?>><?= e($k['nama']) ?></option><?php endforeach; ?></select></label>
  <label>Jenis buku<select class="in" name="jenis"><option value="fisik"<?= $d['jenis']==='fisik'?' selected':'' ?>>Fisik</option><option value="virtual"<?= $d['jenis']==='virtual'?' selected':'' ?>>Virtual</option></select></label>
  <label>Jumlah stok (buku fisik)<input class="in" name="stok" type="number" min="0" value="<?= e($d['stok']) ?>"></label>
</div>
<label class="lb">Sinopsis<textarea class="in" name="sinopsis" rows="4" style="padding:12px"><?= e($d['sinopsis']) ?></textarea></label>
<label class="lb">Sampul (JPG, PNG, WEBP, maks. 2 MB)<input class="in" type="file" name="sampul" accept="image/*" style="padding:10px"></label>
<button class="btn">Simpan</button> <a class="btn2" href="buku.php">Batal</a>
</form>
<?php selesai();
