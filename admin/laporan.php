<?php
require_once '../includes/auth.php'; require_once '../includes/layout.php';
wajib_login('admin');
$ok = fn($s) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$s);
$dari = $ok($_GET['dari'] ?? '') ? $_GET['dari'] : date('Y-m-01');
$sampai = $ok($_GET['sampai'] ?? '') ? $_GET['sampai'] : date('Y-m-d');
$jenis = in_array($_GET['jenis'] ?? '', ['peminjaman', 'pengembalian', 'denda'], true) ? $_GET['jenis'] : 'peminjaman';
$join = 'JOIN users u ON u.id=p.user_id JOIN buku b ON b.id=p.buku_id';
if ($jenis === 'peminjaman') {
    $head = ['Anggota', 'Judul', 'Jenis', 'Tanggal', 'Status'];
    $sql = "SELECT u.nama c1,b.judul c2,b.jenis c3,DATE(p.tgl_pengajuan) c4,p.status c5 FROM peminjaman p $join WHERE DATE(p.tgl_pengajuan) BETWEEN ? AND ? ORDER BY p.id DESC";
} elseif ($jenis === 'pengembalian') {
    $head = ['Anggota', 'Judul', 'Jatuh tempo', 'Tgl kembali', 'Status'];
    $sql = "SELECT u.nama c1,b.judul c2,p.jatuh_tempo c3,p.tgl_kembali c4,p.status c5 FROM peminjaman p $join WHERE p.tgl_kembali BETWEEN ? AND ? ORDER BY p.tgl_kembali DESC";
} else {
    $head = ['Anggota', 'Judul', 'Jumlah', 'Tanggal', 'Status'];
    $sql = "SELECT u.nama c1,b.judul c2,d.jumlah c3,DATE(d.created_at) c4,d.status c5 FROM denda d JOIN peminjaman p ON p.id=d.peminjaman_id $join WHERE DATE(d.created_at) BETWEEN ? AND ? ORDER BY d.id DESC";
}
$rows = db_all($sql, 'ss', [$dari, $sampai]);
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-' . $jenis . '-' . $dari . '_' . $sampai . '.csv"');
    $out = fopen('php://output', 'w'); fputcsv($out, $head);
    foreach ($rows as $r) fputcsv($out, array_values($r));
    exit;
}
$tp = db_one('SELECT COUNT(*) n FROM peminjaman WHERE DATE(tgl_pengajuan) BETWEEN ? AND ?', 'ss', [$dari, $sampai])['n'];
$tk = db_one('SELECT COUNT(*) n FROM peminjaman WHERE tgl_kembali BETWEEN ? AND ?', 'ss', [$dari, $sampai])['n'];
$td = db_one('SELECT COALESCE(SUM(jumlah),0) n FROM denda WHERE DATE(created_at) BETWEEN ? AND ?', 'ss', [$dari, $sampai])['n'];
$pop = db_all("SELECT b.judul,COUNT(*) n FROM peminjaman p JOIN buku b ON b.id=p.buku_id WHERE DATE(p.tgl_pengajuan) BETWEEN ? AND ? GROUP BY b.id,b.judul ORDER BY n DESC LIMIT 5", 'ss', [$dari, $sampai]);
$max = max(1, ...array_column($pop ?: [['n' => 1]], 'n'));
$fmt = fn($v) => preg_match('/^\d{4}-\d{2}-\d{2}/', (string)$v) ? tgl($v) : ($v === null ? '-' : e(ucfirst($v)));
mulai('Laporan', 'admin', 'laporan');
?>
<div class="hd"><h1>Laporan</h1><span class="noprint"><button class="btn2" onclick="window.print()">Cetak</button>
  <a class="btn" href="?<?= e(http_build_query(['dari' => $dari, 'sampai' => $sampai, 'jenis' => $jenis, 'export' => 1])) ?>">Ekspor CSV</a></span></div>
<form class="card noprint" method="get" style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;align-items:end;margin-bottom:16px">
  <label class="lb">Dari<input class="in" type="date" name="dari" value="<?= e($dari) ?>" style="margin-bottom:0"></label>
  <label class="lb">Sampai<input class="in" type="date" name="sampai" value="<?= e($sampai) ?>" style="margin-bottom:0"></label>
  <label class="lb">Jenis laporan<select class="in" name="jenis" style="margin-bottom:0"><?php foreach (['peminjaman', 'pengembalian', 'denda'] as $j): ?><option value="<?= $j ?>"<?= $j === $jenis ? ' selected' : '' ?>><?= ucfirst($j) ?></option><?php endforeach; ?></select></label>
  <button class="btn" style="justify-content:center">Tampilkan</button></form>
<div class="g4" style="grid-template-columns:repeat(3,1fr)">
  <div class="card"><div class="lbl">Total peminjaman</div><div class="num"><?= $tp ?></div></div>
  <div class="card"><div class="lbl">Total pengembalian</div><div class="num"><?= $tk ?></div></div>
  <div class="card"><div class="lbl">Total denda</div><div class="num"><?= rupiah($td) ?></div></div></div>
<div class="r2">
<div class="card"><h2>Laporan <?= e($jenis) ?>: <?= tgl($dari) ?> s.d. <?= tgl($sampai) ?></h2><div class="tw"><table><tr><?php foreach ($head as $h) echo '<th>' . e($h) . '</th>'; ?></tr>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['c1']) ?></td><td><?= e($r['c2']) ?></td><td><?= $jenis === 'denda' ? rupiah($r['c3']) : $fmt($r['c3']) ?></td><td><?= $fmt($r['c4']) ?></td><td><?= $fmt($r['c5']) ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="5">Tidak ada data pada periode ini.</td></tr><?php endif; ?></table></div></div>
<div class="card"><h2>Buku terpopuler</h2>
<?php foreach ($pop as $p): ?><div><?= e($p['judul']) ?>: <?= $p['n'] ?><div class="bt"><div class="bar" style="width:<?= round($p['n'] / $max * 100) ?>%"></div></div></div>
<?php endforeach; if (!$pop): ?><p class="sub">Belum ada data.</p><?php endif; ?></div></div>
<?php selesai();
