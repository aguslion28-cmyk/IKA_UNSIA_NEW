<?php
require_once __DIR__ . '/../app/auth.php';

// Pastikan halaman dashboard tidak dapat ditampilkan kembali dari cache browser setelah logout.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: 0');

logout_user();
redirect(url('login.php'));
