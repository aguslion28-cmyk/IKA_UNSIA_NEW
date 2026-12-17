<?php
require_once __DIR__ . '/../app/helpers.php';
require_login();
$pdo = db();
$master = db_master();
$user = auth();
$super = is_super_admin();
$isAdmin = has_role('Administrator') && !$super;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    try {
        if ($action === 'request_change' && !$super) {
            $current = isset($_POST['current_password']) ? (string)$_POST['current_password'] : '';
            $new = isset($_POST['new_password']) ? (string)$_POST['new_password'] : '';
            $confirm = isset($_POST['confirm_password']) ? (string)$_POST['confirm_password'] : '';
            $q = $pdo->prepare('SELECT password_hash FROM users WHERE id=? AND is_active=1 LIMIT 1');
            $q->execute(array((int)$user['id']));
            $hash = $q->fetchColumn();
            if (!$hash || !password_verify($current, $hash)) throw new Exception('Password lama tidak sesuai.');
            if (strlen($new) < 8) throw new Exception('Password baru minimal 8 karakter.');
            if ($new !== $confirm) throw new Exception('Konfirmasi password baru tidak sama.');
            $q = $master->prepare("SELECT id FROM password_change_requests WHERE tenant_db=? AND user_id=? AND status='MENUNGGU' LIMIT 1");
            $q->execute(array($user['tenant_db'], (int)$user['id']));
            if ($q->fetchColumn()) throw new Exception('Permintaan perubahan password sebelumnya masih menunggu verifikasi sesuai jenjang akun.');
            $verifierLevel = ($user['role_name'] === 'Administrator') ? 'SUPER_ADMIN' : 'ADMIN_OPD';
            $master->prepare("INSERT INTO password_change_requests (tenant_db,user_id,username,full_name,role_name,verifier_level,password_hash,status,created_at) VALUES (?,?,?,?,?,?,?,'MENUNGGU',NOW())")
                ->execute(array($user['tenant_db'], (int)$user['id'], $user['username'], $user['full_name'], $user['role_name'], $verifierLevel, password_hash($new, PASSWORD_DEFAULT)));
            audit('Mengajukan perubahan password', null, json_encode(array('status'=>'MENUNGGU')));
            flash('success', 'Permintaan perubahan password dikirim. Password baru berlaku setelah disetujui verifikator sesuai jenjang akun.');
            redirect(url('password.php'));
        } elseif ($action === 'change_super' && $super) {
            $current = isset($_POST['current_password']) ? (string)$_POST['current_password'] : '';
            $new = isset($_POST['new_password']) ? (string)$_POST['new_password'] : '';
            $confirm = isset($_POST['confirm_password']) ? (string)$_POST['confirm_password'] : '';
            $q = $master->prepare("SELECT password_hash FROM users WHERE id=? LIMIT 1");
            $q->execute(array((int)$user['id'])); $hash = $q->fetchColumn();
            if (!$hash || !password_verify($current, $hash)) throw new Exception('Password lama tidak sesuai.');
            if (strlen($new) < 8) throw new Exception('Password baru minimal 8 karakter.');
            if ($new !== $confirm) throw new Exception('Konfirmasi password baru tidak sama.');
            $master->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute(array(password_hash($new, PASSWORD_DEFAULT), (int)$user['id']));
            audit_master('Super Admin mengubah password sendiri');
            flash('success', 'Password Super Admin berhasil diubah.');
            redirect(url('password.php'));
        } elseif ($action === 'review' && ($super || $isAdmin)) {
            $requestId = (int)(isset($_POST['request_id']) ? $_POST['request_id'] : 0);
            $decision = isset($_POST['decision']) ? $_POST['decision'] : '';
            if (!in_array($decision, array('DISETUJUI','DITOLAK'), true)) throw new Exception('Keputusan verifikasi tidak valid.');
            $master->beginTransaction();
            $q = $master->prepare("SELECT * FROM password_change_requests WHERE id=? AND status='MENUNGGU' FOR UPDATE");
            $q->execute(array($requestId)); $request = $q->fetch();
            if ($request && $super && ($request['role_name'] !== 'Administrator' || $request['verifier_level'] !== 'SUPER_ADMIN')) $request = false;
            if ($request && $isAdmin && ($request['tenant_db'] !== $user['tenant_db'] || $request['verifier_level'] !== 'ADMIN_OPD' || !in_array($request['role_name'], array('Operator/Pengelola Persediaan','User/Pegawai'), true))) $request = false;
            if (!$request) throw new Exception('Permintaan tidak ditemukan atau sudah diproses.');
            if ($decision === 'DISETUJUI') {
                if ($request['tenant_db'] === DB_NAME) $target = $master;
                else $target = connect_database($request['tenant_db']);
                $update = $target->prepare('UPDATE users SET password_hash=? WHERE id=? AND username=?');
                $update->execute(array($request['password_hash'], (int)$request['user_id'], $request['username']));
                if ($update->rowCount() < 1) {
                    $check = $target->prepare('SELECT id FROM users WHERE id=? AND username=?'); $check->execute(array((int)$request['user_id'], $request['username']));
                    if (!$check->fetchColumn()) throw new Exception('Akun tujuan tidak ditemukan; password tidak diubah.');
                }
            }
            $master->prepare('UPDATE password_change_requests SET status=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?')
                ->execute(array($decision, (int)$user['id'], $requestId));
            $master->commit();
            audit_master('Verifikasi perubahan password', json_encode(array('request_id'=>$requestId)), json_encode(array('status'=>$decision,'username'=>$request['username'])));
            flash('success', $decision === 'DISETUJUI' ? 'Permintaan disetujui. Password baru kini berlaku.' : 'Permintaan ditolak. Password lama tetap berlaku.');
            redirect(url('password.php'));
        }
    } catch (Exception $e) {
        if ($master->inTransaction()) $master->rollBack();
        flash('danger', $e->getMessage());
        redirect(url('password.php'));
    }
}

$pending = array();
$mine = null;
if ($super) {
    $pending = $master->query("SELECT * FROM password_change_requests WHERE status='MENUNGGU' AND verifier_level='SUPER_ADMIN' AND role_name='Administrator' ORDER BY created_at ASC")->fetchAll();
} elseif ($isAdmin) {
    $q = $master->prepare("SELECT * FROM password_change_requests WHERE status='MENUNGGU' AND verifier_level='ADMIN_OPD' AND tenant_db=? ORDER BY created_at ASC");
    $q->execute(array($user['tenant_db'])); $pending = $q->fetchAll();
} else {
    $q = $master->prepare('SELECT status,created_at,reviewed_at FROM password_change_requests WHERE tenant_db=? AND user_id=? ORDER BY id DESC LIMIT 1');
    $q->execute(array($user['tenant_db'], (int)$user['id'])); $mine = $q->fetch();
}
include __DIR__ . '/../views/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3"><div><h3>Ubah Password</h3><div class="text-muted small">Gunakan password yang kuat, minimal 8 karakter.</div></div></div>
<?php if ($super): ?>
<div class="card mb-4"><div class="card-header">Ubah Password Super Admin</div><div class="card-body"><form method="post" class="row g-3" autocomplete="off"><?=csrf_field()?><input type="hidden" name="action" value="change_super"><div class="col-md-4"><label class="form-label">Password lama</label><input type="password" name="current_password" class="form-control" required autocomplete="current-password"></div><div class="col-md-4"><label class="form-label">Password baru</label><input type="password" name="new_password" class="form-control" minlength="8" required autocomplete="new-password"></div><div class="col-md-4"><label class="form-label">Konfirmasi password baru</label><input type="password" name="confirm_password" class="form-control" minlength="8" required autocomplete="new-password"></div><div class="col-12"><button class="btn btn-primary">Ubah Password</button></div></form></div></div>
<?php endif; ?>
<?php if ($super || $isAdmin): ?>
<div class="card"><div class="card-header">Permintaan Perubahan Password Menunggu Verifikasi</div><div class="card-body p-0"><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Pengguna</th><th>Username</th><th>Role</th><th>Database OPD</th><th>Verifikator</th><th>Waktu</th><th>Keputusan</th></tr></thead><tbody>
<?php if (!$pending): ?><tr><td colspan="7" class="text-center text-muted p-4">Tidak ada permintaan yang menunggu.</td></tr><?php endif; ?>
<?php foreach ($pending as $r): ?><tr><td><?=e($r['full_name'])?></td><td><?=e($r['username'])?></td><td><?=e($r['role_name'])?></td><td><?=e($r['tenant_db'])?></td><td><?=e($r['verifier_level']==='ADMIN_OPD'?'Admin OPD':'Super Admin')?></td><td><?=e($r['created_at'])?></td><td><form method="post" class="d-flex gap-1"><?=csrf_field()?><input type="hidden" name="action" value="review"><input type="hidden" name="request_id" value="<?=$r['id']?>"><button name="decision" value="DISETUJUI" class="btn btn-sm btn-success" onclick="return confirm('Setujui perubahan password ini?')">Setujui</button><button name="decision" value="DITOLAK" class="btn btn-sm btn-danger" onclick="return confirm('Tolak permintaan ini?')">Tolak</button></form></td></tr><?php endforeach; ?>
</tbody></table></div></div></div>
<?php endif; ?>
<?php if (!$super && !$isAdmin): ?>
<?php if ($mine): ?><div class="alert alert-<?=$mine['status']==='MENUNGGU'?'warning':($mine['status']==='DISETUJUI'?'success':'secondary')?>">Permintaan terakhir: <strong><?=e($mine['status'])?></strong><?php if($mine['reviewed_at']):?> · Diproses pada <?=e($mine['reviewed_at'])?><?php endif;?>.</div><?php endif; ?>
<div class="card"><div class="card-header">Ajukan Perubahan Password</div><div class="card-body"><p class="text-muted">Password baru tidak langsung aktif. Password lama tetap dapat digunakan sampai Admin OPD atau Super Admin menyetujui sesuai jenjang akun.</p><form method="post" class="row g-3" autocomplete="off"><?=csrf_field()?><input type="hidden" name="action" value="request_change"><div class="col-md-4"><label class="form-label">Password lama</label><input type="password" name="current_password" class="form-control" required autocomplete="current-password"></div><div class="col-md-4"><label class="form-label">Password baru</label><input type="password" name="new_password" class="form-control" minlength="8" required autocomplete="new-password"></div><div class="col-md-4"><label class="form-label">Konfirmasi password baru</label><input type="password" name="confirm_password" class="form-control" minlength="8" required autocomplete="new-password"></div><div class="col-12"><button class="btn btn-primary">Kirim untuk Verifikasi</button></div></form></div></div>
<?php endif; ?>
<?php include __DIR__ . '/../views/footer.php'; ?>
