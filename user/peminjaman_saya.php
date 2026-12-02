<?php
require_once '../includes/auth.php'; require_once '../includes/layout.php';
wajib_login('anggota');
$uid = $_SESSION['user']['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0); $a = $_POST['aksi'] ?? '';
    $p = db_one('SELECT p.*,b.jenis FROM peminjaman p JOIN buku b ON b.id=p.buku_id WHERE p.id=? AND p.user_id=?', 'ii', [$id, $uid]);
    if ($p) {
        if ($a === 'perpanjang' && $p['status'] === 'dipinjam' && $p['perpanjangan'] < 1 && $p['jatuh_tempo'] >= date('Y-m-d')) {
            db_exec('UPDATE peminjaman SET jatuh_tempo=DATE_ADD(jatuh_tempo, INTERVAL ? DAY), perpanjangan=perpanjangan+1 WHERE id=?', 'ii', [setting('lama_pinjam'), $id]);
            flash('Peminjaman diperpanjang.');
        } elseif ($a === 'perpanjang') {
            flash('Perpanjangan hanya bisa sekali dan sebelum jatuh tempo.', 'err');
        } elseif ($a === 'batalkan' && $p['status'] === 'menunggu') {
            db_exec("UPDATE peminjaman SET status='dibatalkan' WHERE id=?", 'i', [$id]);
            flash('Pengajuan dibatalkan.');
        } elseif ($a === 'kembalikan' && $p['status'] === 'dipinjam' && $p['jenis'] === 'virtual') {
            db_exec("UPDATE peminjaman SET status='dikembalikan', tgl_kembali=CURDATE() WHERE id=?", 'i', [$id]);
            flash('Buku virtual dikembalikan.');
        }
    }
    redirect('user/peminjaman_saya.php');
}
$list = db_all('SELECT p.*,b.judul,b.jenis FROM peminjaman p JOIN buku b ON b.id=p.buku_id WHERE p.user_id=? ORDER BY p.id DESC', 'i', [$uid]);
$denda = db_one("SELECT COALESCE(SUM(d.jumlah),0) n FROM denda d JOIN peminjaman p ON p.id=d.peminjaman_id WHERE p.user_id=? AND d.status='belum'", 'i', [$uid])['n'];
$cnt = fn($s) => count(array_filter($list, fn($x) => $x['status'] === $s));
mulai('Peminjaman Saya', 'anggota', 'peminjaman');
?>
<h1>Peminjaman Saya</h1><p class="sub">Pantau status, jatuh tempo, dan denda.</p>
<div class="g4" style="grid-template-columns:repeat(3,1fr)">
  <div class="card"><div class="lbl">Sedang dipinjam</div><div class="num"><?= $cnt('dipinjam') ?></div></div>
  <div class="card"><div class="lbl">Menunggu persetujuan</div><div class="num"><?= $cnt('menunggu') ?></div></div>
  <div class="card"><div class="lbl">Denda belum lunas</div><div class="num"><?= rupiah($denda) ?></div></div></div>
<div class="card"><div class="tw"><table><tr><th>Judul buku</th><th>Jenis</th><th>Tgl pinjam</th><th>Jatuh tempo</th><th>Status</th><th>Aksi</th></tr>
<?php foreach ($list as $p): $telat = $p['status'] === 'dipinjam' && $p['jatuh_tempo'] < date('Y-m-d'); ?>
  <tr><td><?= e($p['judul']) ?></td><td><?= e(ucfirst($p['jenis'])) ?></td><td><?= tgl($p['tgl_pinjam']) ?></td><td><?= tgl($p['jatuh_tempo']) ?></td>
  <td><?= $telat ? '<span class="tag late">Terlambat</span>' : status_tag($p['status']) ?></td>
  <td><?php
    if ($p['status'] === 'dipinjam') {
        if ($p['jenis'] === 'virtual') echo '<a class="btn2" href="baca.php?id=' . $p['buku_id'] . '">Lanjut Baca</a> ' . tombol('peminjaman_saya.php', ['id' => $p['id'], 'aksi' => 'kembalikan'], 'Kembalikan');
        if (!$p['perpanjangan'] && !$telat) echo tombol('peminjaman_saya.php', ['id' => $p['id'], 'aksi' => 'perpanjang'], 'Perpanjang');
    } elseif ($p['status'] === 'menunggu') echo tombol('peminjaman_saya.php', ['id' => $p['id'], 'aksi' => 'batalkan'], 'Batalkan', 'Batalkan pengajuan ini?');
  ?></td></tr>
<?php endforeach; if (!$list): ?><tr><td colspan="6">Belum ada peminjaman. Mulai dari <a href="katalog.php">katalog</a>.</td></tr><?php endif; ?>
</table></div></div>
<?php selesai();
