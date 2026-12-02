<?php
// Konfigurasi koneksi dan fungsi bantu. Sesuaikan BASE dengan nama folder di htdocs.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
session_start();
define('BASE', '/tempest_portal');
$db = new mysqli('localhost', 'root', '', 'tempest_portal');
$db->set_charset('utf8mb4');

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url($p = '') { return BASE . '/' . $p; }
function redirect($p) { header('Location: ' . url($p)); exit; }

function db_run($sql, $t = '', $p = []) {
    global $db;
    $st = $db->prepare($sql);
    if ($t !== '') { $st->bind_param($t, ...$p); }
    $st->execute();
    return $st;
}
function db_all($sql, $t = '', $p = []) { return db_run($sql, $t, $p)->get_result()->fetch_all(MYSQLI_ASSOC); }
function db_one($sql, $t = '', $p = []) { $r = db_all($sql, $t, $p); return $r[0] ?? null; }
function db_exec($sql, $t = '', $p = []) { return db_run($sql, $t, $p)->affected_rows; }
function db_id() { global $db; return $db->insert_id; }

function flash($m = null, $t = 'ok') {
    if ($m !== null) { $_SESSION['flash'] = [$m, $t]; return ''; }
    if (!isset($_SESSION['flash'])) return '';
    [$m, $t] = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return '<div class="alert ' . $t . '" role="status">' . e($m) . '</div>';
}
function csrf() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function csrf_check() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        die('Token keamanan tidak valid. Muat ulang halaman.');
    }
}
function setting($k) { $r = db_one('SELECT nilai FROM pengaturan WHERE kunci=?', 's', [$k]); return (int)($r['nilai'] ?? 0); }
function notif($uid, $pesan) { db_exec('INSERT INTO notifikasi(user_id,pesan) VALUES(?,?)', 'is', [$uid, $pesan]); }
function rupiah($n) { return 'Rp ' . number_format((int)$n, 0, ',', '.'); }
function tgl($d) { return $d ? date('d M Y', strtotime($d)) : '-'; }

function tombol($aksi, $data, $label, $konfirmasi = '', $kelas = 'btn2') {
    $h = '<form method="post" action="' . e($aksi) . '" style="display:inline"'
       . ($konfirmasi ? ' onsubmit="return confirm(\'' . e($konfirmasi) . '\')"' : '') . '>' . csrf();
    foreach ($data as $k => $v) $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    return $h . '<button class="' . $kelas . '">' . e($label) . '</button></form> ';
}
function status_tag($s) {
    $m = ['menunggu' => ['wait', 'Menunggu'], 'dipinjam' => ['ok', 'Dipinjam'], 'dikembalikan' => ['ok', 'Dikembalikan'],
          'ditolak' => ['late', 'Ditolak'], 'dibatalkan' => ['late', 'Dibatalkan'],
          'aktif' => ['ok', 'Aktif'], 'nonaktif' => ['late', 'Nonaktif']];
    [$c, $l] = $m[$s] ?? ['wait', $s];
    return '<span class="tag ' . $c . '">' . $l . '</span>';
}
function sampul($b, $kelas = 'cv') {
    $warna = ['#7A1426', '#3B2A4A', '#1F4D4A', '#8A6A1F', '#4A2B1B'];
    if (!empty($b['sampul'])) {
        return '<img class="' . $kelas . '" src="' . url('uploads/' . e($b['sampul'])) . '" alt="Sampul ' . e($b['judul']) . '">';
    }
    return '<div class="' . $kelas . '" style="background:' . $warna[$b['id'] % 5] . '">' . e($b['judul']) . '</div>';
}
