<?php
require_once __DIR__ . '/../app/helpers.php';
require_super_admin();
$master = db_master();
$items = menu_policy_items();
$roles = array('Super Admin','Administrator','Operator/Pengelola Persediaan','User/Pegawai');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $role = isset($_POST['role_name']) ? (string)$_POST['role_name'] : '';
    if (!in_array($role, $roles, true)) {
        flash('danger', 'Peran pengguna tidak valid.');
        redirect(url('menu_policy.php'));
    }
    $visible = isset($_POST['visible']) && is_array($_POST['visible']) ? $_POST['visible'] : array();
    $stmt = $master->prepare('INSERT INTO menu_visibility_policies(role_name,menu_key,is_visible,updated_by) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE is_visible=VALUES(is_visible),updated_by=VALUES(updated_by),updated_at=CURRENT_TIMESTAMP');
    foreach ($items as $key => $item) {
        if ($key === 'menu_policy' || !menu_policy_allowed($key, $role)) continue;
        $show = isset($visible[$key]) && (string)$visible[$key] === '1' ? 1 : 0;
        $stmt->execute(array($role, $key, $show, (int)auth()['id']));
    }
    audit_master('Ubah kebijakan tampilan menu', null, json_encode(array('role'=>$role,'visible'=>array_keys($visible))));
    flash('success', 'Kebijakan tampilan menu untuk peran '.$role.' berhasil disimpan.');
    redirect(url('menu_policy.php?role='.rawurlencode($role)));
}
$selectedRole = isset($_GET['role']) && in_array($_GET['role'], $roles, true) ? $_GET['role'] : 'User/Pegawai';
$q = $master->prepare('SELECT menu_key,is_visible FROM menu_visibility_policies WHERE role_name=?');
$q->execute(array($selectedRole));
$saved = array();
foreach ($q->fetchAll() as $r) $saved[$r['menu_key']] = (int)$r['is_visible'];
include __DIR__ . '/../views/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
 <div><h3><i class="bi bi-sliders me-2"></i>Pengaturan Kebijakan Tampilan Menu</h3><div class="text-muted small">Atur menu yang ditampilkan pada sidebar untuk setiap peran pengguna. Pengaturan ini mengubah tampilan menu, bukan hak akses keamanan halaman.</div></div>
</div>
<div class="card mb-3"><div class="card-body">
 <form method="get" class="row g-2 align-items-end"><div class="col-md-5"><label class="form-label" for="role">Pilih peran pengguna</label><select class="form-select" id="role" name="role"><?php foreach($roles as $role):?><option value="<?=e($role)?>" <?=$selectedRole===$role?'selected':''?>><?=e($role)?></option><?php endforeach;?></select></div><div class="col-md-2"><button class="btn btn-outline-primary w-100">Tampilkan</button></div></form>
</div></div>
<form method="post">
 <?=csrf_field()?>
 <input type="hidden" name="role_name" value="<?=e($selectedRole)?>">
 <div class="card"><div class="card-header fw-semibold">Menu untuk: <?=e($selectedRole)?></div><div class="list-group list-group-flush">
 <?php foreach($items as $key=>$item): $allowed=menu_policy_allowed($key,$selectedRole); $locked=($key==='menu_policy' && $selectedRole==='Super Admin'); $checked=$locked ? true : ($allowed && (isset($saved[$key]) ? $saved[$key]===1 : true)); ?>
 <label class="list-group-item d-flex justify-content-between align-items-center gap-3 <?=($allowed||$locked)?'':'text-muted'?>"><span><i class="bi <?=e($item['icon'])?> me-2"></i><?=e($item['label'])?><?php if($locked):?><span class="small d-block">Menu ini selalu aktif agar Super Admin dapat mengelola kebijakan.</span><?php elseif(!$allowed):?><span class="small d-block">Tidak tersedia untuk peran ini sesuai pembatasan akses dasar.</span><?php endif;?></span><span class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" role="switch" name="visible[<?=e($key)?>]" value="1" <?=$checked?'checked':''?> <?=($allowed&&!$locked)?'':'disabled'?> aria-label="Tampilkan <?=e($item['label'])?>"></span></label>
 <?php endforeach;?>
 </div><div class="card-footer d-flex justify-content-between align-items-center gap-2"><span class="small text-muted">Perubahan berlaku setelah menu dimuat ulang.</span><button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Kebijakan</button></div></div>
</form>
<?php include __DIR__ . '/../views/footer.php'; ?>
