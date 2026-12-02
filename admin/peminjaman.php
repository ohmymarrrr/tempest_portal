<?php
require_once '../includes/auth.php'; require_once '../includes/layout.php';
wajib_login('admin');
$tab = in_array($_GET['tab'] ?? $_POST['tab'] ?? '', ['aktif', 'riwayat'], true) ? ($_GET['tab'] ?? $_POST['tab']) : 'permintaan';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0); $a = $_POST['aksi'] ?? '';
    $p = db_one('SELECT p.*,b.jenis,b.judul FROM peminjaman p JOIN buku b ON b.id=p.buku_id WHERE p.id=?', 'i', [$id]);
    if ($p) {
        $lama = setting('lama_pinjam');
        if ($a === 'setuju' && $p['status'] === 'menunggu') {
            if ($p['jenis'] === 'fisik' && db_exec('UPDATE buku SET stok=stok-1 WHERE id=? AND stok>0', 'i', [$p['buku_id']]) === 0) {
                flash('Stok buku habis, tidak bisa disetujui.', 'err');
            } else {
                db_exec("UPDATE peminjaman SET status='dipinjam', tgl_pinjam=CURDATE(), jatuh_tempo=DATE_ADD(CURDATE(), INTERVAL ? DAY) WHERE id=?", 'ii', [$lama, $id]);
                notif($p['user_id'], 'Peminjaman "' . $p['judul'] . '" disetujui. Lama pinjam ' . $lama . ' hari.');
                flash('Peminjaman disetujui.');
            }
        } elseif ($a === 'tolak' && $p['status'] === 'menunggu') {
            db_exec("UPDATE peminjaman SET status='ditolak' WHERE id=?", 'i', [$id]);
            notif($p['user_id'], 'Pengajuan "' . $p['judul'] . '" ditolak.');
            flash('Pengajuan ditolak.');
        } elseif ($a === 'perpanjang' && $p['status'] === 'dipinjam') {
            db_exec('UPDATE peminjaman SET jatuh_tempo=DATE_ADD(jatuh_tempo, INTERVAL ? DAY), perpanjangan=perpanjangan+1 WHERE id=?', 'ii', [$lama, $id]);
            notif($p['user_id'], 'Peminjaman "' . $p['judul'] . '" diperpanjang ' . $lama . ' hari.');
            flash('Peminjaman diperpanjang.');
        } elseif ($a === 'batalkan' && $p['status'] === 'dipinjam') {
            db_exec("UPDATE peminjaman SET status='dibatalkan' WHERE id=?", 'i', [$id]);
            if ($p['jenis'] === 'fisik') db_exec('UPDATE buku SET stok=stok+1 WHERE id=?', 'i', [$p['buku_id']]);
            notif($p['user_id'], 'Peminjaman "' . $p['judul'] . '" dibatalkan admin.');
            flash('Peminjaman dibatalkan.');
        }
    }
    redirect('admin/peminjaman.php?tab=' . $tab);
}
$filter = ['permintaan' => "p.status='menunggu'", 'aktif' => "p.status='dipinjam'", 'riwayat' => "p.status IN('dikembalikan','ditolak','dibatalkan')"][$tab];
$list = db_all("SELECT p.*,u.nama,b.judul,b.jenis FROM peminjaman p JOIN users u ON u.id=p.user_id JOIN buku b ON b.id=p.buku_id WHERE $filter ORDER BY p.id DESC");
mulai('Peminjaman', 'admin', 'peminjaman');
?>
<h1>Peminjaman</h1><p class="sub">Setujui permintaan, perpanjang, atau batalkan peminjaman.</p>
<div class="chips" style="margin-top:0">
<?php foreach (['permintaan' => 'Permintaan', 'aktif' => 'Sedang dipinjam', 'riwayat' => 'Riwayat'] as $k => $l): ?>
  <a class="chip<?= $tab === $k ? ' on' : '' ?>" style="text-decoration:none" href="?tab=<?= $k ?>"><?= $l ?></a>
<?php endforeach; ?></div>
<div class="card"><div class="tw"><table><tr><th>Anggota</th><th>Judul buku</th><th>Jenis</th><th>Diajukan</th><th>Jatuh tempo</th><th>Status</th><th>Aksi</th></tr>
<?php foreach ($list as $p): $d = ['id' => $p['id'], 'tab' => $tab]; ?>
  <tr><td><?= e($p['nama']) ?></td><td><?= e($p['judul']) ?></td><td><?= e(ucfirst($p['jenis'])) ?></td><td><?= tgl($p['tgl_pengajuan']) ?></td><td><?= tgl($p['jatuh_tempo']) ?></td><td><?= status_tag($p['status']) ?></td>
  <td><?php if ($p['status'] === 'menunggu') echo tombol('peminjaman.php', $d + ['aksi' => 'setuju'], 'Setujui') . tombol('peminjaman.php', $d + ['aksi' => 'tolak'], 'Tolak');
     elseif ($p['status'] === 'dipinjam') echo tombol('peminjaman.php', $d + ['aksi' => 'perpanjang'], 'Perpanjang') . tombol('peminjaman.php', $d + ['aksi' => 'batalkan'], 'Batalkan', 'Batalkan peminjaman ini?'); ?></td></tr>
<?php endforeach; if (!$list): ?><tr><td colspan="7">Tidak ada data.</td></tr><?php endif; ?>
</table></div></div>
<?php selesai();
