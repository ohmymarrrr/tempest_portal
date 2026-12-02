<?php
function kepala($judul) {
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>' . e($judul) . ' - Tempest Portal</title>'
       . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@600;700&display=swap">'
       . '<link rel="stylesheet" href="' . url('assets/css/style.css') . '"></head><body>';
}
function mulai($judul, $role, $aktif) {
    $menu = $role === 'admin'
        ? ['dashboard' => ['Dashboard', 'admin/dashboard.php'], 'buku' => ['Data Buku', 'admin/buku.php'],
           'anggota' => ['Data Anggota', 'admin/anggota.php'], 'peminjaman' => ['Peminjaman', 'admin/peminjaman.php'],
           'pengembalian' => ['Pengembalian & Denda', 'admin/pengembalian.php'], 'laporan' => ['Laporan', 'admin/laporan.php']]
        : ['katalog' => ['Katalog Buku', 'user/katalog.php'], 'peminjaman' => ['Peminjaman Saya', 'user/peminjaman_saya.php'],
           'favorit' => ['Favorit', 'user/favorit.php'], 'profil' => ['Profil', 'user/profil.php']];
    kepala($judul);
    echo '<div class="wrap" style="display:flex;min-height:100vh"><nav class="side"><b>Tempest Portal</b>';
    foreach ($menu as $k => [$label, $link]) {
        echo '<a href="' . url($link) . '"' . ($k === $aktif ? ' class="on"' : '') . '>' . e($label) . '</a>';
    }
    echo '<a href="' . url('logout.php') . '" style="margin-top:auto">Keluar</a></nav><main class="main">' . flash();
}
function selesai() { echo '</main></div></body></html>'; }
