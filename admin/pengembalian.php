<?php
require_once '../includes/auth.php'; require_once '../includes/layout.php';
wajib_login('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['aksi'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($a === 'kembali') {
        $p = db_one("SELECT p.*,b.jenis,b.judul,GREATEST(0,DATEDIFF(CURDATE(),p.jatuh_tempo)) hari FROM peminjaman p JOIN buku b ON b.id=p.buku_id WHERE p.id=? AND p.status='dipinjam'", 'i', [$id]);
        if ($p) {
            db_exec("UPDATE peminjaman SET status='dikembalikan', tgl_kembali=CURDATE() WHERE id=?", 'i', [$id]);
            if ($p['jenis'] === 'fisik') db_exec('UPDATE buku SET stok=stok+1 WHERE id=?', 'i', [$p['buku_id']]);
            if ($p['hari'] > 0) {
                $jumlah = $p['hari'] * setting('tarif_denda');
                db_exec('INSERT INTO denda(peminjaman_id,jumlah) VALUES(?,?)', 'ii', [$id, $jumlah]);
                notif($p['user_id'], 'Buku "' . $p['judul'] . '" dikembalikan terlambat. Denda ' . rupiah($jumlah) . '.');
                flash('Pengembalian dicatat. Denda ' . rupiah($jumlah) . ' dibuat.');
            } else { flash('Pengembalian dicatat.'); }
        }
    } elseif ($a === 'bayar') {
        db_exec("UPDATE denda SET status='lunas', tgl_bayar=CURDATE() WHERE id=? AND status='belum'", 'i', [$id]);
        flash('Pembayaran denda dicatat.');
    } elseif ($a === 'pengaturan') {
        foreach (['max_pinjam', 'lama_pinjam', 'tarif_denda'] as $k) {
            db_exec('UPDATE pengaturan SET nilai=? WHERE kunci=?', 'is', [max(0, (int)($_POST[$k] ?? 0)), $k]);
        }
        flash('Pengaturan disimpan.');
    }
    redirect('admin/pengembalian.php');
}
$list = db_all("SELECT p.id,u.nama,b.judul,p.jatuh_tempo,GREATEST(0,DATEDIFF(CURDATE(),p.jatuh_tempo)) hari FROM peminjaman p
  JOIN users u ON u.id=p.user_id JOIN buku b ON b.id=p.buku_id WHERE p.status='dipinjam' ORDER BY p.jatuh_tempo");
$denda = db_all("SELECT d.id,d.jumlah,u.nama,b.judul FROM denda d JOIN peminjaman p ON p.id=d.peminjaman_id
  JOIN users u ON u.id=p.user_id JOIN buku b ON b.id=p.buku_id WHERE d.status='belum' ORDER BY d.id");
$tarif = setting('tarif_denda');
mulai('Pengembalian & Denda', 'admin', 'pengembalian');
?>
<h1>Pengembalian &amp; Denda</h1><p class="sub">Denda dihitung otomatis: hari terlambat &times; tarif per hari.</p>
<div class="r2"><div style="display:grid;gap:16px">
<div class="card"><h2>Buku belum kembali</h2><div class="tw"><table><tr><th>Anggota</th><th>Buku</th><th>Jatuh tempo</th><th>Terlambat</th><th>Denda</th><th>Aksi</th></tr>
<?php foreach ($list as $p): ?>
  <tr><td><?= e($p['nama']) ?></td><td><?= e($p['judul']) ?></td><td><?= tgl($p['jatuh_tempo']) ?></td><td><?= $p['hari'] ? $p['hari'] . ' hari' : '-' ?></td><td><?= rupiah($p['hari'] * $tarif) ?></td>
  <td><?= tombol('pengembalian.php', ['id' => $p['id'], 'aksi' => 'kembali'], 'Catat Kembali') ?></td></tr>
<?php endforeach; if (!$list): ?><tr><td colspan="6">Tidak ada peminjaman aktif.</td></tr><?php endif; ?></table></div></div>
<div class="card"><h2>Denda belum lunas</h2><div class="tw"><table><tr><th>Anggota</th><th>Buku</th><th>Jumlah</th><th>Aksi</th></tr>
<?php foreach ($denda as $d): ?>
  <tr><td><?= e($d['nama']) ?></td><td><?= e($d['judul']) ?></td><td><?= rupiah($d['jumlah']) ?></td><td><?= tombol('pengembalian.php', ['id' => $d['id'], 'aksi' => 'bayar'], 'Catat Pembayaran', 'Tandai denda ini lunas?') ?></td></tr>
<?php endforeach; if (!$denda): ?><tr><td colspan="4">Tidak ada denda.</td></tr><?php endif; ?></table></div></div>
</div>
<form class="card" method="post"><?= csrf() ?><input type="hidden" name="aksi" value="pengaturan"><h2>Aturan peminjaman</h2>
  <label class="lb">Maksimal buku per anggota<input class="in" type="number" min="1" name="max_pinjam" value="<?= setting('max_pinjam') ?>"></label>
  <label class="lb">Lama pinjam (hari)<input class="in" type="number" min="1" name="lama_pinjam" value="<?= setting('lama_pinjam') ?>"></label>
  <label class="lb">Tarif denda per hari (Rp)<input class="in" type="number" min="0" name="tarif_denda" value="<?= $tarif ?>"></label>
  <button class="btn" style="width:100%;justify-content:center">Simpan Aturan</button></form></div>
<?php selesai();
