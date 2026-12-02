<?php
require_once '../includes/auth.php'; require_once '../includes/layout.php';
wajib_login('admin');
$fisik = db_one("SELECT COUNT(*) n FROM buku WHERE jenis='fisik'")['n'];
$virtual = db_one("SELECT COUNT(*) n FROM buku WHERE jenis='virtual'")['n'];
$anggota = db_one("SELECT COUNT(*) n FROM users WHERE role='anggota' AND status='aktif'")['n'];
$telat = db_one("SELECT COUNT(*) n FROM peminjaman WHERE status='dipinjam' AND jatuh_tempo < CURDATE()")['n'];
$req = db_all("SELECT p.id,u.nama,b.judul,b.jenis,p.tgl_pengajuan FROM peminjaman p
  JOIN users u ON u.id=p.user_id JOIN buku b ON b.id=p.buku_id WHERE p.status='menunggu' ORDER BY p.id DESC LIMIT 8");
mulai('Dashboard', 'admin', 'dashboard');
?>
<h1>Dashboard Admin</h1><p class="sub">Ringkasan aktivitas perpustakaan.</p>
<div class="g4">
  <div class="card"><div class="lbl">Buku fisik</div><div class="num"><?= $fisik ?></div></div>
  <div class="card"><div class="lbl">Buku virtual</div><div class="num"><?= $virtual ?></div></div>
  <div class="card"><div class="lbl">Anggota aktif</div><div class="num"><?= $anggota ?></div></div>
  <div class="card"><div class="lbl">Peminjaman terlambat</div><div class="num" style="color:#8A1226"><?= $telat ?></div></div>
</div>
<div class="card">
  <div class="hd"><strong>Permintaan peminjaman terbaru</strong><a class="btn" href="buku_form.php">+ Tambah Buku</a></div>
  <div class="tw"><table><tr><th>Anggota</th><th>Judul buku</th><th>Jenis</th><th>Tanggal</th><th>Aksi</th></tr>
  <?php foreach ($req as $r): ?>
    <tr><td><?= e($r['nama']) ?></td><td><?= e($r['judul']) ?></td><td><?= e(ucfirst($r['jenis'])) ?></td><td><?= tgl($r['tgl_pengajuan']) ?></td>
    <td><?= tombol('peminjaman.php', ['id' => $r['id'], 'aksi' => 'setuju'], 'Setujui') . tombol('peminjaman.php', ['id' => $r['id'], 'aksi' => 'tolak'], 'Tolak') ?></td></tr>
  <?php endforeach; if (!$req): ?><tr><td colspan="5">Belum ada permintaan baru.</td></tr><?php endif; ?>
  </table></div>
</div>
<?php selesai();
