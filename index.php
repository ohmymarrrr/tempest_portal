<?php
require_once 'config/koneksi.php';
if (empty($_SESSION['user'])) redirect('login.php');
redirect($_SESSION['user']['role'] === 'admin' ? 'admin/dashboard.php' : 'user/katalog.php');
