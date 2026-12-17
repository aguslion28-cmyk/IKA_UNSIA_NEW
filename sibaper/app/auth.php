<?php
require_once __DIR__ . '/helpers.php';

function login_user($username, $password, $opdId) {
    $master = db_master();

    // Super Admin diautentikasi dari database utama dan tidak bergantung
    // pada OPD yang dipilih. Nilai -1 pada login berarti "Semua OPD".
    $stmt = $master->prepare("SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id=u.role_id WHERE u.username=? AND u.is_active=1 AND r.name='Super Admin' LIMIT 1");
    $stmt->execute(array($username));
    $super = $stmt->fetch();
    if ($super && password_verify($password, $super['password_hash'])) {
        $opd = null;
        if ((int)$opdId > 0) {
            $q = $master->prepare("SELECT * FROM opds WHERE id=? AND is_active=1 LIMIT 1");
            $q->execute(array((int)$opdId));
            $opd = $q->fetch();
        }
        if (!$opd) {
            $q = $master->query("SELECT * FROM opds WHERE is_active=1 ORDER BY id LIMIT 1");
            $opd = $q->fetch();
        }
        if (!$opd) return false;

        session_regenerate_id(true);
        $_SESSION['user'] = array(
            'id'=>$super['id'],'username'=>$super['username'],'full_name'=>$super['full_name'],
            'role_id'=>$super['role_id'],'role_name'=>'Super Admin',
            'opd_id'=>$opd['id'],'opd_name'=>$opd['nama_opd'],'tenant_db'=>$opd['database_name'],
            'is_super_admin'=>1
        );
        audit('Login Super Admin');
        return true;
    }

    // Akun Pegawai: hanya NIP yang benar-benar tercatat pada master pegawai.
    // Password awal adalah NIP; setelah masuk, pengguna dapat diarahkan untuk
    // meminta administrator mengatur password yang lebih kuat.
    if ((int)$opdId > 0) {
        $opdCheck = $master->prepare("SELECT * FROM opds WHERE id=? AND is_active=1 LIMIT 1");
        $opdCheck->execute(array((int)$opdId));
        $pegawaiOpd = $opdCheck->fetch();
        if ($pegawaiOpd) {
            $pegawaiDb = connect_database($pegawaiOpd['database_name']);
            $nip = trim((string)$username);
            if ($nip !== '') {
                $pgq = $pegawaiDb->prepare("SELECT p.*, b.nama AS bidang_nama FROM pegawai p LEFT JOIN bidang b ON b.id=p.bidang_id WHERE p.nip_nik=? LIMIT 1");
                $pgq->execute(array($nip));
                $pegawai = $pgq->fetch();
                $existingUserQ = $pegawaiDb->prepare('SELECT id,password_hash,is_active FROM users WHERE username=? LIMIT 1');
                $existingUserQ->execute(array($nip));
                $existingUser = $existingUserQ->fetch();
                $validPegawaiLogin = $existingUser
                    ? ((int)$existingUser['is_active'] === 1 && password_verify((string)$password, $existingUser['password_hash']))
                    : hash_equals($nip, (string)$password);
                if ($pegawai && $validPegawaiLogin) {
                    $roleQ = $pegawaiDb->prepare("SELECT id FROM roles WHERE name='User/Pegawai' LIMIT 1");
                    $roleQ->execute(); $roleId = $roleQ->fetchColumn();
                    if (!$roleId) {
                        $pegawaiDb->exec("INSERT INTO roles(name) VALUES('User/Pegawai')");
                        $roleId = $pegawaiDb->lastInsertId();
                    }
                    $userQ = $pegawaiDb->prepare("SELECT id FROM users WHERE username=? LIMIT 1");
                    $userQ->execute(array($nip)); $userId = $userQ->fetchColumn();
                    if (!$userId) {
                        $pegawaiDb->prepare("INSERT INTO users(role_id,username,password_hash,full_name,is_active) VALUES(?,?,?,?,1)")
                            ->execute(array($roleId,$nip,password_hash($nip, PASSWORD_DEFAULT),$pegawai['nama']));
                        $userId = $pegawaiDb->lastInsertId();
                    }
                    session_regenerate_id(true);
                    $_SESSION['user'] = array('id'=>(int)$userId,'username'=>$nip,'full_name'=>$pegawai['nama'],
                        'role_id'=>(int)$roleId,'role_name'=>'User/Pegawai','opd_id'=>$pegawaiOpd['id'],
                        'opd_name'=>$pegawaiOpd['nama_opd'],'tenant_db'=>$pegawaiOpd['database_name'],
                        'pegawai_id'=>(int)$pegawai['id'],'pegawai_nip'=>$nip,'is_super_admin'=>0);
                    audit('Login Pegawai');
                    return true;
                }
            }
        }
    }

    // Pengguna OPD wajib memilih OPD tertentu.
    if ((int)$opdId <= 0) return false;
    $q = $master->prepare("SELECT * FROM opds WHERE id=? AND is_active=1 LIMIT 1");
    $q->execute(array((int)$opdId));
    $opd = $q->fetch();
    if (!$opd) return false;

    $target = connect_database($opd['database_name']);
    $stmt = $target->prepare("SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id=u.role_id WHERE u.username=? AND u.is_active=1 AND r.name<>'Super Admin' LIMIT 1");
    $stmt->execute(array($username));
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $sessionUser = array(
            'id'=>$user['id'],'username'=>$user['username'],'full_name'=>$user['full_name'],
            'role_id'=>$user['role_id'],'role_name'=>$user['role_name'],
            'opd_id'=>$opd['id'],'opd_name'=>$opd['nama_opd'],'tenant_db'=>$opd['database_name'],
            'is_super_admin'=>0
        );
        if ($user['role_name'] === 'User/Pegawai') {
            $pgq = $target->prepare("SELECT id,nip_nik FROM pegawai WHERE nip_nik=? LIMIT 1");
            $pgq->execute(array($user['username'])); $pg = $pgq->fetch();
            if (!$pg) return false;
            $sessionUser['pegawai_id'] = (int)$pg['id'];
            $sessionUser['pegawai_nip'] = $pg['nip_nik'];
        }
        $_SESSION['user'] = $sessionUser;
        audit('Login');
        return true;
    }
    return false;
}

function logout_user() {
    try { audit('Logout'); } catch (Exception $e) {}
    $_SESSION = array();
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time()-42000, $p['path'], isset($p['domain']) ? $p['domain'] : '', $p['secure'], $p['httponly']);
    }
    session_destroy();
}
