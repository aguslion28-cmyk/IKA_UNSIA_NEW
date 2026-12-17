<?php
require_once __DIR__ . '/../config/database.php';

function e($value) {
    return htmlspecialchars((string)($value === null ? '' : $value), ENT_QUOTES, 'UTF-8');
}
function redirect($url) {
    header('Location: ' . $url);
    exit;
}
function url($path = '') {
    return BASE_URL . ($path ? '/' . ltrim($path, '/') : '');
}
function flash($type, $message) {
    $_SESSION['flash'] = array('type' => $type, 'message' => $message);
}
function get_flash() {
    $f = isset($_SESSION['flash']) ? $_SESSION['flash'] : null;
    unset($_SESSION['flash']);
    return $f;
}
function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        // random_bytes() belum tersedia pada PHP 5.6.
        if (function_exists('random_bytes')) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        } else {
            $_SESSION['csrf'] = bin2hex(openssl_random_pseudo_bytes(32));
        }
    }
    return $_SESSION['csrf'];
}
function csrf_field() {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}
function verify_csrf() {
    $sessionToken = isset($_SESSION['csrf']) ? $_SESSION['csrf'] : '';
    $postToken = isset($_POST['csrf']) ? $_POST['csrf'] : '';
    if (!hash_equals($sessionToken, $postToken)) {
        http_response_code(419);
        exit('CSRF token tidak valid.');
    }
}
function auth() {
    return isset($_SESSION['user']) ? $_SESSION['user'] : null;
}
function require_login() {
    if (!auth()) redirect(url('login.php'));
    // Akun pegawai dibatasi pada dashboard pribadi, pengambilan miliknya,
    // bukti transaksi, dan logout. Semua halaman administrasi ditolak server-side.
    if (isset($_SESSION['user']['role_name']) && $_SESSION['user']['role_name'] === 'User/Pegawai') {
        $allowed = array('index.php','pengeluaran.php','password.php','cetak_pengeluaran.php','cetak_pengeluaran_bukti.php','logout.php');
        $current = basename(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
        if (!in_array($current, $allowed, true)) { http_response_code(403); exit('Akses ditolak. Akun pegawai hanya dapat mengakses dashboard pribadi dan pengambilan miliknya.'); }
    }
}
function has_role() {
    $roles = func_get_args();
    $user = auth();
    if (!$user) return false;
    if (isset($user['role_name']) && $user['role_name'] === 'Super Admin' && in_array('Administrator', $roles, true)) return true;
    return in_array($user['role_name'], $roles, true);
}
function require_role() {
    $roles = func_get_args();
    require_login();
    if (!call_user_func_array('has_role', $roles)) {
        http_response_code(403);
        exit('Akses ditolak.');
    }
}
function audit_master($activity, $before = null, $after = null) {
    $user = auth();
    if (!$user) return;
    $userId = isset($user['id']) ? (int)$user['id'] : null;
    $master = db_master();
    if ($userId !== null) {
        $check = $master->prepare("SELECT id FROM users WHERE id=? LIMIT 1");
        $check->execute(array($userId));
        if (!$check->fetchColumn()) $userId = null;
    }
    $stmt = $master->prepare("INSERT INTO log_aktivitas (user_id, aktivitas, ip_address, data_sebelum, data_sesudah) VALUES (?,?,?,?,?)");
    $remoteIp = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : null;
    $stmt->execute(array($userId, $activity, $remoteIp, $before, $after));
}

function audit($activity, $before = null, $after = null) {
    $user = auth();
    if (!$user) return;

    $userId = isset($user['id']) ? (int)$user['id'] : null;

    // Session dapat berasal dari database lama setelah database di-reset/import ulang.
    // Pastikan user_id masih ada agar foreign key log_aktivitas tidak gagal.
    if ($userId !== null) {
        $check = db()->prepare("SELECT id FROM users WHERE id = ? LIMIT 1");
        $check->execute(array($userId));
        if (!$check->fetchColumn()) {
            $userId = null;
        }
    }

    $stmt = db()->prepare("INSERT INTO log_aktivitas (user_id, aktivitas, ip_address, data_sebelum, data_sesudah) VALUES (?,?,?,?,?)");
    $remoteIp = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : null;
    $stmt->execute(array($userId, $activity, $remoteIp, $before, $after));
}

function menu_policy_items() {
    return array(
        'dashboard'=>array('label'=>'Dashboard','icon'=>'bi-speedometer2','roles'=>array('Super Admin','Administrator','Operator/Pengelola Persediaan','User/Pegawai')),
        'barang'=>array('label'=>'Barang','icon'=>'bi-box','roles'=>array('Super Admin','Administrator','Operator/Pengelola Persediaan')),
        'kategori'=>array('label'=>'Kategori','icon'=>'bi-tags','roles'=>array('Super Admin','Administrator','Operator/Pengelola Persediaan')),
        'bidang'=>array('label'=>'Bidang','icon'=>'bi-diagram-3','roles'=>array('Super Admin','Administrator','Operator/Pengelola Persediaan')),
        'pegawai'=>array('label'=>'Pegawai','icon'=>'bi-people','roles'=>array('Super Admin','Administrator','Operator/Pengelola Persediaan')),
        'barang_masuk'=>array('label'=>'Barang Masuk','icon'=>'bi-box-arrow-in-down','roles'=>array('Super Admin','Administrator','Operator/Pengelola Persediaan')),
        'pengeluaran'=>array('label'=>'Pengambilan ATK','icon'=>'bi-box-arrow-up','roles'=>array('Super Admin','Administrator','Operator/Pengelola Persediaan','User/Pegawai')),
        'opname'=>array('label'=>'Stock Opname','icon'=>'bi-clipboard-check','roles'=>array('Super Admin','Administrator','Operator/Pengelola Persediaan')),
        'koreksi'=>array('label'=>'Koreksi Stok','icon'=>'bi-arrow-repeat','roles'=>array('Super Admin','Administrator')),
        'stok'=>array('label'=>'Stok Saat Ini','icon'=>'bi-stack','roles'=>array('Super Admin','Administrator','Operator/Pengelola Persediaan')),
        'kartu_stok'=>array('label'=>'Kartu Stok','icon'=>'bi-card-list','roles'=>array('Super Admin','Administrator','Operator/Pengelola Persediaan')),
        'stok_menipis'=>array('label'=>'Stok Menipis','icon'=>'bi-exclamation-triangle','roles'=>array('Super Admin','Administrator','Operator/Pengelola Persediaan')),
        'barang_habis'=>array('label'=>'Barang Habis','icon'=>'bi-x-circle','roles'=>array('Super Admin','Administrator','Operator/Pengelola Persediaan')),
        'laporan'=>array('label'=>'Laporan','icon'=>'bi-file-earmark-bar-graph','roles'=>array('Super Admin','Administrator','Operator/Pengelola Persediaan')),
        'password'=>array('label'=>'Ubah Password','icon'=>'bi-key','roles'=>array('Super Admin','Administrator','Operator/Pengelola Persediaan','User/Pegawai')),
        'users'=>array('label'=>'User','icon'=>'bi-person-gear','roles'=>array('Super Admin','Administrator')),
        'log'=>array('label'=>'Log Aktivitas','icon'=>'bi-shield-check','roles'=>array('Super Admin','Administrator')),
        'profil'=>array('label'=>'Profil Instansi','icon'=>'bi-building','roles'=>array('Super Admin','Administrator','Operator/Pengelola Persediaan')),
        'menu_policy'=>array('label'=>'Kebijakan Tampilan Menu','icon'=>'bi-sliders','roles'=>array('Super Admin'))
    );
}
function menu_policy_allowed($menuKey, $roleName) {
    $items = menu_policy_items();
    return isset($items[$menuKey]) && in_array($roleName, $items[$menuKey]['roles'], true);
}
function menu_policy_visible($menuKey) {
    static $cache = array();
    $u = auth();
    if (!$u || !isset($u['role_name'])) return false;
    $role = $u['role_name'];
    if (!menu_policy_allowed($menuKey, $role)) return false;
    $cacheKey = $role . ':' . $menuKey;
    if (array_key_exists($cacheKey, $cache)) return $cache[$cacheKey];
    try {
        $q = db_master()->prepare('SELECT is_visible FROM menu_visibility_policies WHERE role_name=? AND menu_key=? LIMIT 1');
        $q->execute(array($role, $menuKey));
        $v = $q->fetchColumn();
        $cache[$cacheKey] = ($v === false) ? true : ((int)$v === 1);
    } catch (Exception $ex) {
        $cache[$cacheKey] = true;
    }
    return $cache[$cacheKey];
}

function is_super_admin() {
    $u = auth();
    return $u && isset($u['role_name']) && $u['role_name'] === 'Super Admin';
}
function require_super_admin() {
    require_login();
    if (!is_super_admin()) {
        http_response_code(403);
        exit('Akses khusus Super Admin.');
    }
}
function current_opd() {
    if (isset($_SESSION['user']['opd_id']) && $_SESSION['user']['opd_id']) {
        $q = db_master()->prepare("SELECT * FROM opds WHERE id=? LIMIT 1");
        $q->execute(array((int)$_SESSION['user']['opd_id']));
        $r = $q->fetch();
        if ($r) return $r;
    }
    return null;
}
function tenant_db_name() {
    return isset($_SESSION['user']['tenant_db']) ? $_SESSION['user']['tenant_db'] : DB_NAME;
}
function tenant_switch_session($opd) {
    $_SESSION['user']['opd_id'] = (int)$opd['id'];
    $_SESSION['user']['opd_name'] = $opd['nama_opd'];
    $_SESSION['user']['tenant_db'] = $opd['database_name'];
}
function safe_db_identifier($name) {
    return preg_match('/^[A-Za-z0-9_]+$/', $name) ? $name : false;
}
function create_opd_database($opdName, $kode, $adminUsername, $adminPassword, $adminName) {
    $master = db_master();
    $opdName = trim($opdName);
    $kode = strtoupper(trim($kode));
    $adminUsername = trim($adminUsername);
    $adminName = trim($adminName);

    if ($opdName === '' || $kode === '' || $adminUsername === '' || $adminPassword === '' || $adminName === '') {
        throw new Exception('Nama OPD, kode OPD, username, nama Administrator dan password wajib diisi.');
    }
    if (!preg_match('/^[A-Z0-9][A-Z0-9_-]{1,39}$/', $kode)) {
        throw new Exception('Kode OPD hanya boleh berisi huruf, angka, tanda minus (-) atau garis bawah (_), maksimal 40 karakter.');
    }
    if (strlen($adminPassword) < 8) {
        throw new Exception('Password Administrator minimal 8 karakter.');
    }

    // Nama database tenant selalu dibuat otomatis dari kode OPD.
    $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '_', $kode));
    $slug = trim($slug, '_');
    $dbName = 'db_persediaan_atk_' . $slug;
    if (!safe_db_identifier($dbName)) throw new Exception('Nama database OPD tidak valid.');

    $q = $master->prepare("SELECT id FROM opds WHERE kode_opd=? OR database_name=? LIMIT 1");
    $q->execute(array($kode, $dbName));
    if ($q->fetch()) throw new Exception('Kode OPD atau database OPD sudah terdaftar.');

    // Cek juga langsung ke MySQL, karena database bisa saja pernah dibuat manual.
    $checkDb = $master->prepare("SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=?");
    $checkDb->execute(array($dbName));
    if ($checkDb->fetchColumn()) throw new Exception('Database ' . $dbName . ' sudah ada tetapi belum terdaftar sebagai OPD.');

    $created = false;
    try {
        $master->exec("CREATE DATABASE `" . $dbName . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $created = true;
        $target = connect_database($dbName);

        // Database tenant benar-benar baru: schema dasar saja, tanpa menyalin transaksi/data OPD lain.
        $schemaFile = __DIR__ . '/../database/schema.sql';
        if (!is_file($schemaFile)) throw new Exception('File database/schema.sql tidak ditemukan.');
        $sql = file_get_contents($schemaFile);
        $sql = preg_replace('/CREATE DATABASE IF NOT EXISTS\s+[^;]+;/i', '', $sql);
        $sql = preg_replace('/USE\s+[^;]+;/i', '', $sql);
        $statements = preg_split('/;\s*(?:\r?\n|$)/', $sql);
        foreach ($statements as $statement) {
            $statement = trim($statement);
            if ($statement === '') continue;
            $target->exec($statement);
        }

        // Tenant baru tidak mewarisi akun pengguna, transaksi, stok, log, maupun data OPD lama.
        // Kategori/bidang bawaan dari schema tetap tersedia sebagai master awal dan dapat diedit.
        $target->prepare("UPDATE profil_instansi SET nama_dinas=?, nama_pemda=? WHERE id=1")
            ->execute(array($opdName, 'PEMERINTAH DAERAH'));

        $adminRole = $target->query("SELECT id FROM roles WHERE name='Administrator' LIMIT 1")->fetchColumn();
        if (!$adminRole) throw new Exception('Role Administrator tidak ditemukan pada database OPD baru.');

        $checkUser = $target->prepare("SELECT COUNT(*) FROM users WHERE username=?");
        $checkUser->execute(array($adminUsername));
        if ((int)$checkUser->fetchColumn() > 0) throw new Exception('Username Administrator sudah digunakan.');

        $target->prepare("INSERT INTO users(role_id,username,password_hash,full_name,is_active) VALUES(?,?,?,?,1)")
            ->execute(array($adminRole, $adminUsername, password_hash($adminPassword, PASSWORD_DEFAULT), $adminName));

        $master->prepare("INSERT INTO opds(kode_opd,nama_opd,database_name,is_active) VALUES(?,?,?,1)")
            ->execute(array($kode, $opdName, $dbName));

        audit_master('Membuat OPD baru', null, json_encode(array(
            'kode_opd'=>$kode,
            'nama_opd'=>$opdName,
            'database_name'=>$dbName,
            'administrator'=>$adminUsername
        )));

        return array('db_name'=>$dbName, 'opd_id'=>$master->lastInsertId());
    } catch (Exception $e) {
        // Jangan tinggalkan database tenant setengah jadi jika proses gagal.
        if ($created) {
            try { $master->exec("DROP DATABASE IF EXISTS `" . $dbName . "`"); } catch (Exception $cleanupError) {}
        }
        throw $e;
    }
}

function rupiah($n) {
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

/**
 * Mengambil profil instansi yang digunakan oleh halaman dan dokumen cetak.
 * Disentralisasi agar semua laporan selalu memakai data profil terbaru.
 */
function profil_instansi() {
    static $profil = null;
    if ($profil !== null) return $profil;

    $row = db()->query("SELECT * FROM profil_instansi WHERE id=1 LIMIT 1")->fetch();
    $profil = $row ? $row : array();
    return $profil;
}

function profil_value($key, $default = '') {
    $profil = profil_instansi();
    return isset($profil[$key]) && trim((string)$profil[$key]) !== '' ? $profil[$key] : $default;
}
function transaction_no($prefix, $table, $column) {
    $ym = date('Ym');
    $stmt = db()->prepare("SELECT COUNT(*) FROM `$table` WHERE `$column` LIKE ?");
    $stmt->execute(array($prefix . '/' . $ym . '/%'));
    $n = (int)$stmt->fetchColumn() + 1;
    return sprintf('%s/%s/%04d', $prefix, $ym, $n);
}
function post_int($key) {
    $value = isset($_POST[$key]) ? $_POST[$key] : null;
    return filter_var($value, FILTER_VALIDATE_INT, array('options' => array('min_range' => 0))) ?: 0;
}
function post_float($key) {
    return (float)(isset($_POST[$key]) ? $_POST[$key] : 0);
}
