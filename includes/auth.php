<?php
require_once __DIR__ . '/../config/koneksi.php';

// Wajib login dengan peran tertentu; juga memvalidasi CSRF pada POST.
function wajib_login($role) {
    if (empty($_SESSION['user'])) redirect('login.php');
    $u = db_one('SELECT role,status FROM users WHERE id=?', 'i', [$_SESSION['user']['id']]);
    if (!$u || $u['status'] !== 'aktif' || $u['role'] !== $role) {
        session_destroy();
        redirect('login.php');
    }
    csrf_check();
    // Buku virtual yang masa pinjamnya habis dikembalikan otomatis.
    db_exec("UPDATE peminjaman p JOIN buku b ON b.id=p.buku_id
             SET p.status='dikembalikan', p.tgl_kembali=p.jatuh_tempo
             WHERE b.jenis='virtual' AND p.status='dipinjam' AND p.jatuh_tempo < CURDATE()");
}
