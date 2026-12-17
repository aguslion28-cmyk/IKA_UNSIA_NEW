<?php
require_once __DIR__ . '/config.php';

/**
 * SIBAPER V18 - Multi OPD.
 * DB_NAME tetap menjadi database utama sekaligus database tenant OPD lama.
 * OPD baru dibuat sebagai database MySQL terpisah.
 */
function connect_database($dbname) {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . $dbname . ';charset=utf8mb4';
    return new PDO($dsn, DB_USER, DB_PASS, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ));
}

function db_master() {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = connect_database(DB_NAME);
        ensure_v18_multi_opd($pdo);
        ensure_v8_verification_columns($pdo);
        ensure_v9_pemohon_column($pdo);
        ensure_password_change_requests($pdo);
        ensure_password_request_hierarchy($pdo);
        ensure_notification_reads($pdo);
        ensure_menu_visibility_policies($pdo);
    }
    return $pdo;
}

function db() {
    static $pdo = null;
    static $currentDb = null;
    $dbname = DB_NAME;
    if (isset($_SESSION['user']['tenant_db']) && $_SESSION['user']['tenant_db'] !== '') {
        $dbname = $_SESSION['user']['tenant_db'];
    }
    if ($pdo === null || $currentDb !== $dbname) {
        $pdo = connect_database($dbname);
        $currentDb = $dbname;
        ensure_v8_verification_columns($pdo);
        ensure_v9_pemohon_column($pdo);
    }
    return $pdo;
}



function ensure_notification_reads($pdo) {
    static $done = false;
    if ($done) return;
    $done = true;
    $pdo->exec("CREATE TABLE IF NOT EXISTS notification_reads (
        tenant_db VARCHAR(100) NOT NULL,
        user_id INT NOT NULL,
        notification_key CHAR(64) NOT NULL,
        read_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (tenant_db,user_id,notification_key),
        INDEX idx_notification_reads_user (tenant_db,user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function ensure_menu_visibility_policies($pdo) {
    static $done = false;
    if ($done) return;
    $done = true;
    $pdo->exec("CREATE TABLE IF NOT EXISTS menu_visibility_policies (
        role_name VARCHAR(50) NOT NULL,
        menu_key VARCHAR(60) NOT NULL,
        is_visible TINYINT(1) NOT NULL DEFAULT 1,
        updated_by INT NULL,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (role_name,menu_key),
        INDEX idx_menu_policy_role (role_name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function ensure_password_change_requests($pdo) {
    static $done = false;
    if ($done) return;
    $done = true;
    $pdo->exec("CREATE TABLE IF NOT EXISTS password_change_requests (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        tenant_db VARCHAR(100) NOT NULL,
        user_id INT NOT NULL,
        username VARCHAR(50) NOT NULL,
        full_name VARCHAR(120) NOT NULL,
        role_name VARCHAR(50) NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        status ENUM('MENUNGGU','DISETUJUI','DITOLAK') NOT NULL DEFAULT 'MENUNGGU',
        reviewed_by INT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        reviewed_at DATETIME NULL,
        INDEX idx_password_requests_status (status),
        INDEX idx_password_requests_user (tenant_db,user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}


function ensure_password_request_hierarchy($pdo) {
    static $done = false;
    if ($done) return;
    $done = true;
    $check = $pdo->query("SHOW COLUMNS FROM password_change_requests LIKE 'verifier_level'")->fetch();
    if (!$check) {
        $pdo->exec("ALTER TABLE password_change_requests ADD COLUMN verifier_level ENUM('ADMIN_OPD','SUPER_ADMIN') NOT NULL DEFAULT 'SUPER_ADMIN' AFTER role_name");
    }
    $idx = $pdo->query("SHOW INDEX FROM password_change_requests WHERE Key_name='idx_password_requests_verifier'")->fetch();
    if (!$idx) $pdo->exec("CREATE INDEX idx_password_requests_verifier ON password_change_requests(status, verifier_level, role_name)");
}

function ensure_v18_multi_opd($pdo) {
    static $done = false;
    if ($done) return;
    $done = true;

    $pdo->exec("CREATE TABLE IF NOT EXISTS opds (
        id INT AUTO_INCREMENT PRIMARY KEY,
        kode_opd VARCHAR(40) NOT NULL UNIQUE,
        nama_opd VARCHAR(200) NOT NULL,
        database_name VARCHAR(100) NOT NULL UNIQUE,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    $q = $pdo->prepare("SELECT id FROM opds WHERE database_name=? LIMIT 1");
    $q->execute(array(DB_NAME));
    if (!$q->fetchColumn()) {
        $pdo->prepare("INSERT INTO opds(kode_opd,nama_opd,database_name,is_active) VALUES(?,?,?,1)")
            ->execute(array('DISKOMINFO-PPU', 'Dinas Komunikasi dan Informatika Kabupaten Penajam Paser Utara', DB_NAME));
    }

    /*
     * Pastikan role Super Admin tersedia.
     * Gunakan INSERT IGNORE agar aman terhadap race condition:
     * dua request yang bersamaan tidak menyebabkan Duplicate entry.
     * UNIQUE pada roles.name tetap menjadi pengaman database.
     */
    $pdo->exec("INSERT IGNORE INTO roles(name) VALUES('Super Admin')");

    $q = $pdo->prepare("SELECT id FROM roles WHERE name=? LIMIT 1");
    $q->execute(array('Super Admin'));
    $rid = $q->fetchColumn();

    if (!$rid) {
        throw new RuntimeException('Role Super Admin tidak dapat dibuat/ditemukan.');
    }

    // Akun awal hanya untuk aktivasi pertama. Password yang sudah ada TIDAK ditimpa.
    // INSERT IGNORE juga aman jika dua request membuat akun awal secara bersamaan.
    $pdo->prepare("INSERT IGNORE INTO users(role_id,username,password_hash,full_name,is_active) VALUES(?,?,?,?,1)")
        ->execute(array(
            $rid,
            'superadmin',
            password_hash('SuperAdmin@12345', PASSWORD_DEFAULT),
            'Super Administrator'
        ));
}

function ensure_v8_verification_columns($pdo) {
    static $done = false;
    if ($done) return;
    $done = true;
    $tables = array('barang_masuk', 'pengeluaran');
    foreach ($tables as $table) {
        $checkTable = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=? AND TABLE_NAME=?");
        $checkTable->execute(array($pdo->query("SELECT DATABASE()")->fetchColumn(), $table));
        if (!(int)$checkTable->fetchColumn()) continue;
        $columns = array(
            'status_verifikasi' => "ENUM('MENUNGGU','DISETUJUI','DITOLAK') NOT NULL DEFAULT 'MENUNGGU'",
            'verifikator_id' => 'INT NULL',
            'verified_at' => 'DATETIME NULL'
        );
        foreach ($columns as $column => $definition) {
            $check = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");
            $check->execute(array($table, $column));
            if (!(int)$check->fetchColumn()) $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
        }
        $fkName = 'fk_' . $table . '_verifikator';
        $checkFk = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME=? AND CONSTRAINT_NAME=? AND CONSTRAINT_TYPE='FOREIGN KEY'");
        $checkFk->execute(array($table, $fkName));
        if (!(int)$checkFk->fetchColumn()) {
            try { $pdo->exec("ALTER TABLE `$table` ADD CONSTRAINT `$fkName` FOREIGN KEY (`verifikator_id`) REFERENCES `users`(`id`)"); } catch (PDOException $e) {}
        }
    }
}

function ensure_v9_pemohon_column($pdo) {
    static $done = false;
    if ($done) return;
    $done = true;
    $checkTable = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pengeluaran'");
    $checkTable->execute();
    if (!(int)$checkTable->fetchColumn()) return;
    $check = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pengeluaran' AND COLUMN_NAME='pegawai_id'");
    $check->execute();
    if (!(int)$check->fetchColumn()) $pdo->exec("ALTER TABLE pengeluaran ADD COLUMN pegawai_id INT NULL AFTER tanggal");
    $checkIdx = $pdo->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pengeluaran' AND INDEX_NAME='idx_pengeluaran_pegawai'");
    $checkIdx->execute();
    if (!(int)$checkIdx->fetchColumn()) { try { $pdo->exec("ALTER TABLE pengeluaran ADD INDEX idx_pengeluaran_pegawai (pegawai_id)"); } catch (PDOException $e) {} }
    $checkFk = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='pengeluaran' AND CONSTRAINT_NAME='fk_pengeluaran_pegawai' AND CONSTRAINT_TYPE='FOREIGN KEY'");
    $checkFk->execute();
    if (!(int)$checkFk->fetchColumn()) { try { $pdo->exec("ALTER TABLE pengeluaran ADD CONSTRAINT fk_pengeluaran_pegawai FOREIGN KEY (pegawai_id) REFERENCES pegawai(id) ON DELETE SET NULL"); } catch (PDOException $e) {} }
    try { $pdo->exec("UPDATE pengeluaran p INNER JOIN pegawai pg ON pg.nip_nik IS NOT NULL AND pg.nip_nik <> '' AND pg.nip_nik = p.nip_nik SET p.pegawai_id=pg.id WHERE p.pegawai_id IS NULL"); } catch (PDOException $e) {}
}
