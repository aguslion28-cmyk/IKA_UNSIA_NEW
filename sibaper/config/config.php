<?php

define('APP_NAME', 'Sistem Informasi Persediaan ATK');
// URL aplikasi otomatis mengikuti folder instalasi (lebih fleksibel untuk C:\xampp, D:\xampp,
// virtual host, maupun folder aplikasi yang diganti nama).
$__scriptName = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', $_SERVER['SCRIPT_NAME']) : '';
$__publicPos = strpos($__scriptName, '/public/');
if ($__publicPos !== false) {
    define('BASE_URL', substr($__scriptName, 0, $__publicPos));
} else {
    $__base = rtrim(str_replace('\\', '/', dirname($__scriptName)), '/');
    define('BASE_URL', $__base === '' ? '' : $__base);
}
unset($__scriptName, $__publicPos, $__base);

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'db_persediaan_atk');
define('DB_USER', 'root');
define('DB_PASS', '');

date_default_timezone_set('Asia/Makassar');

if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    // Format kompatibel PHP 5.6 / XAMPP lama.
    session_set_cookie_params(0, '/', '', $secure, true);
    session_start();
}
