<?php
require_once '../includes/auth.php'; require_once '../includes/layout.php';
wajib_login('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0); $a = $_POST['aksi'] ?? '';
    $u = db_one("SELECT * FROM users WHERE id=? AND role='anggota'", 'i', [$id]);
    if ($u) {
        try {
            if ($a === 'aktifkan' || $a === 'nonaktifkan') {
                db_exec('UPDATE users SET status=? WHERE id=?', 'si', [$a === 'aktifkan' ? 'aktif' : 'nonaktif', $id]);
                flash('Status ' . $u['nama'] . ' diperbarui.');
            } elseif ($a === 'reset') {
                $baru = substr(bin2hex(random_bytes(4)), 0, 8);
                db_exec('UPDATE users SET password=? WHERE id=?', 'si', [password_hash($baru, PASSWORD_DEFAULT), $id]);
                flash('Kata sandi baru untuk ' . $u['nama'] . ': ' . $baru . ' (sampaikan ke anggota).');
            } elseif ($a === 'hapus') {
                db_exec('DELETE FROM users WHERE id=?', 'i', [$id]);
                flash('Anggota dihapus.');
            }
        } catch (mysqli_sql_exception $ex) { flash('Anggota tidak bisa dihapus. Nonaktifkan saja.', 'err'); }
    }
    redirect('admin/anggota.php');
}
$q = trim($_GET['q'] ?? '');
$list = db_all("SELECT * FROM users WHERE role='anggota' AND (nama LIKE ? OR email LIKE ? OR username LIKE ?) ORDER BY id DESC", 'sss', ["%$q%", "%$q%", "%$q%"]);
mulai('Data Anggota', 'admin', 'anggota');
?>
<div class="hd"><h1>Data Anggota</h1><a class="btn" href="anggota_form.php">+ Tambah Anggota</a></div>
<div class="card"><form method="get"><label class="lb">Cari anggota<input class="in" type="search" name="q" value="<?= e($q) ?>" placeholder="Nama, email, atau username"></label></form>
<div class="tw"><table><tr><th>Nama</th><th>Email</th><th>Status</th><th>Aksi</th></tr>
<?php foreach ($list as $u): ?>
  <tr><td><?= e($u['nama']) ?></td><td><?= e($u['email']) ?></td><td><?= status_tag($u['status']) ?></td>
  <td><a class="btn2" href="anggota_form.php?id=<?= $u['id'] ?>">Ubah</a>
  <?= tombol('anggota.php', ['id' => $u['id'], 'aksi' => 'reset'], 'Reset Sandi', 'Buat kata sandi baru untuk anggota ini?')
    . ($u['status'] === 'aktif' ? tombol('anggota.php', ['id' => $u['id'], 'aksi' => 'nonaktifkan'], 'Nonaktifkan') : tombol('anggota.php', ['id' => $u['id'], 'aksi' => 'aktifkan'], 'Aktifkan'))
    . tombol('anggota.php', ['id' => $u['id'], 'aksi' => 'hapus'], 'Hapus', 'Hapus anggota ini?') ?></td></tr>
<?php endforeach; if (!$list): ?><tr><td colspan="4">Tidak ada anggota.</td></tr><?php endif; ?>
</table></div></div>
<?php selesai();
