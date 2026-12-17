<?php
require_once __DIR__ . '/../app/helpers.php';
require_login();

$pdo = db();
$currentUser = auth();
$isSuper = is_super_admin();
$master = db_master();
$opds = $master->query("SELECT * FROM opds WHERE is_active=1 ORDER BY nama_opd")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    try {
        if ($isSuper) {
            if ($action === 'create_opd') {
                $name=trim($_POST['nama_opd']); $kode=strtoupper(trim($_POST['kode_opd']));
                $adminUser=trim($_POST['admin_username']); $adminPass=isset($_POST['admin_password'])?$_POST['admin_password']:''; $adminName=trim($_POST['admin_name']);
                $result=create_opd_database($name,$kode,$adminUser,$adminPass,$adminName);
                flash('success','OPD berhasil dibuat. Database baru '.$result['db_name'].' dan akun Administrator sudah siap. OPD ini memulai data pengguna dan transaksi dari awal.');
            } elseif ($action === 'add_admin') {
                $opdId=(int)$_POST['opd_id']; $opdStmt=$master->prepare("SELECT * FROM opds WHERE id=? AND is_active=1");$opdStmt->execute(array($opdId));$opd=$opdStmt->fetch();
                if(!$opd) throw new Exception('OPD tidak ditemukan.');
                $target=connect_database($opd['database_name']);
                $username=trim($_POST['username']);$name=trim($_POST['full_name']);$password=$_POST['password'];
                if($username===''||$name===''||$password==='') throw new Exception('Username, nama, dan password wajib diisi.');
                $check=$target->prepare("SELECT COUNT(*) FROM users WHERE username=?");$check->execute(array($username));
                if((int)$check->fetchColumn()>0) throw new Exception('Username sudah digunakan pada OPD tersebut.');
                $rid=$target->query("SELECT id FROM roles WHERE name='Administrator' LIMIT 1")->fetchColumn();
                $target->prepare("INSERT INTO users(role_id,username,password_hash,full_name,is_active) VALUES(?,?,?,?,1)")
                    ->execute(array($rid,$username,password_hash($password,PASSWORD_DEFAULT),$name));
                flash('success','Administrator OPD berhasil ditambahkan.');
            } elseif ($action === 'edit_opd') {
                $id=(int)$_POST['opd_id'];
                $name=trim(isset($_POST['nama_opd'])?$_POST['nama_opd']:'');
                $kode=strtoupper(trim(isset($_POST['kode_opd'])?$_POST['kode_opd']:''));
                if($id<=0 || $name==='' || !preg_match('/^[A-Z0-9][A-Z0-9_-]{1,39}$/',$kode)) throw new Exception('Nama atau kode OPD tidak valid.');
                $q=$master->prepare("SELECT * FROM opds WHERE id=?");$q->execute(array($id));$before=$q->fetch();
                if(!$before) throw new Exception('OPD tidak ditemukan.');
                $q=$master->prepare("SELECT COUNT(*) FROM opds WHERE (kode_opd=? OR nama_opd=?) AND id<>?");$q->execute(array($kode,$name,$id));
                if((int)$q->fetchColumn()>0) throw new Exception('Kode atau nama OPD sudah digunakan.');
                $master->prepare("UPDATE opds SET nama_opd=?,kode_opd=? WHERE id=?")->execute(array($name,$kode,$id));
                audit_master('Edit data OPD',json_encode($before),json_encode(array('id'=>$id,'nama_opd'=>$name,'kode_opd'=>$kode)));
                flash('success','Data OPD berhasil diperbarui. Nama profil pada database OPD juga disesuaikan.');
                try { $target=connect_database($before['database_name']); $target->prepare("UPDATE profil_instansi SET nama_dinas=? WHERE id=1")->execute(array($name)); } catch(Exception $ignored) {}
            } elseif ($action === 'delete_opd') {
                $id=(int)$_POST['opd_id'];
                $q=$master->prepare("SELECT * FROM opds WHERE id=?");$q->execute(array($id));$opd=$q->fetch();
                if(!$opd) throw new Exception('OPD tidak ditemukan.');
                if(isset(auth()['opd_id']) && (int)auth()['opd_id']===$id) throw new Exception('Pilih konteks OPD lain sebelum menghapus OPD yang sedang digunakan.');
                // Penghapusan aman: lepaskan OPD dari daftar/login, jangan DROP database agar data lama tetap dapat dipulihkan.
                $master->prepare("DELETE FROM opds WHERE id=?")->execute(array($id));
                audit_master('Hapus OPD dari daftar',json_encode($opd),null);
                flash('success','OPD dihapus dari daftar aplikasi. Database MySQL tetap disimpan untuk mencegah kehilangan data.');
            } elseif ($action === 'edit_admin') {
                $opdId=(int)$_POST['opd_id'];$id=(int)$_POST['id'];
                $opdStmt=$master->prepare("SELECT * FROM opds WHERE id=?");$opdStmt->execute(array($opdId));$opd=$opdStmt->fetch();
                if(!$opd) throw new Exception('OPD tidak ditemukan.');
                $target=connect_database($opd['database_name']);
                $q=$target->prepare("SELECT u.*,r.name role_name FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=?");$q->execute(array($id));$u=$q->fetch();
                if(!$u||$u['role_name']!=='Administrator') throw new Exception('Administrator OPD tidak ditemukan.');
                $username=trim(isset($_POST['username'])?$_POST['username']:'');$fullName=trim(isset($_POST['full_name'])?$_POST['full_name']:'');$password=isset($_POST['password'])?$_POST['password']:'';
                if($username===''||$fullName==='') throw new Exception('Username dan nama Administrator wajib diisi.');
                $q=$target->prepare("SELECT COUNT(*) FROM users WHERE username=? AND id<>?");$q->execute(array($username,$id));
                if((int)$q->fetchColumn()>0) throw new Exception('Username sudah digunakan pada OPD tersebut.');
                if($password!=='') {
                    if(strlen($password)<8) throw new Exception('Password minimal 8 karakter.');
                    $target->prepare("UPDATE users SET username=?,full_name=?,password_hash=? WHERE id=?")->execute(array($username,$fullName,password_hash($password,PASSWORD_DEFAULT),$id));
                } else $target->prepare("UPDATE users SET username=?,full_name=? WHERE id=?")->execute(array($username,$fullName,$id));
                audit_master('Edit Administrator OPD',json_encode(array('opd'=>$opd['nama_opd'],'id'=>$id)),json_encode(array('username'=>$username,'full_name'=>$fullName)));
                flash('success','Data Administrator OPD berhasil diperbarui.');
            } elseif ($action === 'delete_admin') {
                $opdId=(int)$_POST['opd_id'];$id=(int)$_POST['id'];
                $opdStmt=$master->prepare("SELECT * FROM opds WHERE id=?");$opdStmt->execute(array($opdId));$opd=$opdStmt->fetch();
                if(!$opd) throw new Exception('OPD tidak ditemukan.');
                $target=connect_database($opd['database_name']);
                $q=$target->prepare("SELECT u.*,r.name role_name FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=?");$q->execute(array($id));$u=$q->fetch();
                if(!$u||$u['role_name']!=='Administrator') throw new Exception('Administrator OPD tidak ditemukan.');
                $refs=array(array('barang_masuk','petugas_id'),array('barang_masuk','verifikator_id'),array('pengeluaran','petugas_id'),array('pengeluaran','verifikator_id'),array('stock_opname','petugas_id'),array('kartu_stok','user_id'),array('log_aktivitas','user_id'));
                $used=array();
                foreach($refs as $ref){try{$q=$target->prepare("SELECT COUNT(*) FROM `".$ref[0]."` WHERE `".$ref[1]."`=?");$q->execute(array($id));if((int)$q->fetchColumn()>0)$used[]=$ref[0].'.'.$ref[1];}catch(Exception $ignored){}}
                if($used) throw new Exception('Administrator memiliki riwayat transaksi/audit. Nonaktifkan akun melalui tombol status agar riwayat tetap utuh.');
                $target->prepare("DELETE FROM users WHERE id=?")->execute(array($id));
                audit_master('Hapus Administrator OPD',json_encode(array('opd'=>$opd['nama_opd'],'user'=>$u['username'])),null);
                flash('success','Administrator OPD berhasil dihapus.');
            } elseif ($action === 'toggle_admin') {
                $opdId=(int)$_POST['opd_id'];$id=(int)$_POST['id'];$opdStmt=$master->prepare("SELECT * FROM opds WHERE id=?");$opdStmt->execute(array($opdId));$opd=$opdStmt->fetch();
                if(!$opd) throw new Exception('OPD tidak ditemukan.');
                $target=connect_database($opd['database_name']);
                $q=$target->prepare("SELECT u.*,r.name role_name FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=?");$q->execute(array($id));$u=$q->fetch();
                if(!$u||$u['role_name']!=='Administrator') throw new Exception('Administrator OPD tidak ditemukan.');
                $target->prepare("UPDATE users SET is_active=? WHERE id=?")->execute(array($u['is_active']?0:1,$id));
                flash('success','Status Administrator OPD diperbarui.');
            }
        } else {
            $roles = $pdo->query("SELECT * FROM roles WHERE name<>'Super Admin' ORDER BY id")->fetchAll();
            if ($action === 'add') {
                $role=(int)$_POST['role_id'];$username=trim($_POST['username']);$name=trim($_POST['full_name']);$password=isset($_POST['password'])?$_POST['password']:'';
                if($username===''||$name===''||$password==='') throw new Exception('Username, nama lengkap, dan password wajib diisi.');
                $roleCheck=$pdo->prepare("SELECT name FROM roles WHERE id=?");$roleCheck->execute(array($role));if($roleCheck->fetchColumn()==='Super Admin')throw new Exception('Role Super Admin hanya dapat dikelola oleh Super Admin.');
                $check=$pdo->prepare("SELECT COUNT(*) FROM users WHERE username=?");$check->execute(array($username));if((int)$check->fetchColumn()>0)throw new Exception('Username sudah digunakan.');
                $pdo->prepare("INSERT INTO users(role_id,username,password_hash,full_name,is_active) VALUES(?,?,?,?,1)")->execute(array($role,$username,password_hash($password,PASSWORD_DEFAULT),$name));
                audit('Tambah user',null,json_encode(array('username'=>$username,'full_name'=>$name,'role_id'=>$role)));
                flash('success','User berhasil dibuat.');
            } elseif ($action === 'edit') {
                $id=(int)$_POST['id'];$role=(int)$_POST['role_id'];$username=trim($_POST['username']);$name=trim($_POST['full_name']);$password=isset($_POST['password'])?$_POST['password']:'';$isActive=isset($_POST['is_active'])?1:0;
                if($id<=0||$username===''||$name==='')throw new Exception('Data user belum lengkap.');
                $stmt=$pdo->prepare("SELECT u.*,r.name role_name FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=?");$stmt->execute(array($id));$before=$stmt->fetch();if(!$before)throw new Exception('User tidak ditemukan.');
                $roleCheck=$pdo->prepare("SELECT name FROM roles WHERE id=?");$roleCheck->execute(array($role));if($roleCheck->fetchColumn()==='Super Admin')throw new Exception('Role Super Admin tidak dapat diberikan oleh Administrator OPD.');
                if($id===(int)$currentUser['id'])$isActive=1;
                $check=$pdo->prepare("SELECT COUNT(*) FROM users WHERE username=? AND id<>?");$check->execute(array($username,$id));if((int)$check->fetchColumn()>0)throw new Exception('Username sudah digunakan.');
                if($password!==''){$pdo->prepare("UPDATE users SET role_id=?,username=?,full_name=?,password_hash=?,is_active=? WHERE id=?")->execute(array($role,$username,$name,password_hash($password,PASSWORD_DEFAULT),$isActive,$id));}
                else{$pdo->prepare("UPDATE users SET role_id=?,username=?,full_name=?,is_active=? WHERE id=?")->execute(array($role,$username,$name,$isActive,$id));}
                audit('Edit user',json_encode($before),json_encode(array('id'=>$id,'username'=>$username,'full_name'=>$name,'role_id'=>$role,'is_active'=>$isActive)));flash('success','Data user berhasil diperbarui.');
            } elseif ($action === 'delete') {
                $id=(int)$_POST['id'];if($id===(int)$currentUser['id'])throw new Exception('Akun yang sedang digunakan tidak dapat dihapus.');
                $stmt=$pdo->prepare("SELECT * FROM users WHERE id=?");$stmt->execute(array($id));$target=$stmt->fetch();if(!$target)throw new Exception('User tidak ditemukan.');
                $references=array(array('barang_masuk','petugas_id'),array('barang_masuk','verifikator_id'),array('pengeluaran','petugas_id'),array('pengeluaran','verifikator_id'),array('stock_opname','petugas_id'),array('kartu_stok','user_id'),array('log_aktivitas','user_id'));
                $used=array();foreach($references as $ref){$q=$pdo->prepare("SELECT COUNT(*) FROM `".$ref[0]."` WHERE `".$ref[1]."`=?");$q->execute(array($id));if((int)$q->fetchColumn()>0)$used[]=$ref[0].'.'.$ref[1];}
                if($used)throw new Exception('User memiliki riwayat transaksi/audit. Gunakan Edit lalu Nonaktifkan.');
                $pdo->prepare("DELETE FROM users WHERE id=?")->execute(array($id));audit('Hapus user',json_encode($target),null);flash('success','User berhasil dihapus.');
            }
        }
    } catch(Exception $e){flash('danger',$e->getMessage());}
    redirect(url('users.php'));
}

if($isSuper){
    $adminRows=array();
    foreach($opds as $o){
        try{
            $t=connect_database($o['database_name']);
            $q=$t->query("SELECT u.id,u.username,u.full_name,u.is_active,u.created_at FROM users u JOIN roles r ON r.id=u.role_id WHERE r.name='Administrator' ORDER BY u.id")->fetchAll();
            foreach($q as $r){$r['opd_id']=$o['id'];$r['opd_name']=$o['nama_opd'];$r['database_name']=$o['database_name'];$adminRows[]=$r;}
        }catch(Exception $e){}
    }
    include __DIR__.'/../views/header.php'; ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h3>Super Admin — Manajemen OPD</h3><div class="text-muted small">Setiap OPD baru mendapatkan database MySQL terpisah. Data transaksi, stok, pengguna dan log tidak dicampur dengan OPD lain.</div></div></div>
    <div class="card mb-3"><div class="card-header fw-semibold"><i class="bi bi-building-add me-1"></i> Tambah OPD + Administrator</div><div class="card-body"><form method="post" class="row g-2"><?=csrf_field()?><input type="hidden" name="action" value="create_opd"><div class="col-md-3"><label class="form-label">Nama OPD</label><input name="nama_opd" class="form-control" required></div><div class="col-md-2"><label class="form-label">Kode OPD</label><input name="kode_opd" class="form-control" placeholder="BKAD-PPU" required></div><div class="col-md-2"><label class="form-label">Username Admin</label><input name="admin_username" class="form-control" required></div><div class="col-md-2"><label class="form-label">Nama Admin</label><input name="admin_name" class="form-control" required></div><div class="col-md-2"><label class="form-label">Password Admin</label><input type="password" name="admin_password" class="form-control" minlength="8" required></div><div class="col-md-1 d-flex align-items-end"><button class="btn btn-primary w-100">Buat</button></div></form></div></div>
    <div class="card mb-3"><div class="card-header fw-semibold"><i class="bi bi-person-plus me-1"></i> Tambah Administrator pada OPD yang Sudah Ada</div><div class="card-body"><form method="post" class="row g-2"><?=csrf_field()?><input type="hidden" name="action" value="add_admin"><div class="col-md-4"><label class="form-label">OPD</label><select name="opd_id" class="form-select"><?php foreach($opds as $o):?><option value="<?=$o['id']?>"><?=e($o['nama_opd'])?></option><?php endforeach;?></select></div><div class="col-md-2"><input name="username" class="form-control" placeholder="Username" required></div><div class="col-md-2"><input name="full_name" class="form-control" placeholder="Nama lengkap" required></div><div class="col-md-2"><input type="password" name="password" class="form-control" placeholder="Password" required></div><div class="col-md-2"><button class="btn btn-success w-100">Tambah Admin OPD</button></div></form></div></div>
    <div class="card mb-3"><div class="card-header">Data OPD Terdaftar</div><div class="card-body p-0"><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Kode</th><th>Nama OPD</th><th>Database</th><th>Aksi</th></tr></thead><tbody>
    <?php foreach($opds as $o):?><tr><td><?=e($o['kode_opd'])?></td><td><?=e($o['nama_opd'])?></td><td><code><?=e($o['database_name'])?></code></td><td><div class="d-flex flex-wrap gap-1">
    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#edit-opd-<?=$o['id']?>">Edit</button>
    <form method="post" onsubmit="return confirm('Hapus OPD ini dari daftar aplikasi? Database dan datanya tetap disimpan.');"><?=csrf_field()?><input type="hidden" name="action" value="delete_opd"><input type="hidden" name="opd_id" value="<?=$o['id']?>"><button class="btn btn-sm btn-outline-danger">Hapus</button></form>
    </div><div class="collapse mt-2" id="edit-opd-<?=$o['id']?>"><form method="post" class="row g-2"><?=csrf_field()?><input type="hidden" name="action" value="edit_opd"><input type="hidden" name="opd_id" value="<?=$o['id']?>"><div class="col-md-5"><input class="form-control form-control-sm" name="nama_opd" value="<?=e($o['nama_opd'])?>" required aria-label="Nama OPD"></div><div class="col-md-3"><input class="form-control form-control-sm" name="kode_opd" value="<?=e($o['kode_opd'])?>" required aria-label="Kode OPD"></div><div class="col-md-2"><button class="btn btn-sm btn-primary">Simpan</button></div></form></div></td></tr><?php endforeach;?>
    </tbody></table></div><div class="small text-muted p-3">Hapus hanya menghapus registrasi OPD dari aplikasi. Database fisik tidak dihapus sehingga data dapat dipulihkan oleh administrator database.</div></div></div>
    <div class="card"><div class="card-header">Administrator & Database OPD</div><div class="card-body p-0"><div class="table-responsive"><table class="table table-hover mb-0 datatable"><thead><tr><th>OPD</th><th>Database</th><th>Username</th><th>Nama</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr></thead><tbody><?php foreach($adminRows as $r):?><tr><td><?=e($r['opd_name'])?></td><td><code><?=e(isset($r['database_name'])?$r['database_name']:'')?></code></td><td><?=e($r['username'])?></td><td><?=e($r['full_name'])?></td><td><?=$r['is_active']?'<span class="badge text-bg-success">Aktif</span>':'<span class="badge text-bg-secondary">Nonaktif</span>'?></td><td><?=e($r['created_at'])?></td><td><div class="d-flex flex-wrap gap-1"><button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#edit-admin-<?=$r['opd_id']?>-<?=$r['id']?>">Edit</button><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="toggle_admin"><input type="hidden" name="opd_id" value="<?=$r['opd_id']?>"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn btn-sm btn-outline-warning"><?=$r['is_active']?'Nonaktifkan':'Aktifkan'?></button></form><form method="post" onsubmit="return confirm('Hapus akun Administrator ini?');"><?=csrf_field()?><input type="hidden" name="action" value="delete_admin"><input type="hidden" name="opd_id" value="<?=$r['opd_id']?>"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn btn-sm btn-outline-danger">Hapus</button></form></div><div class="collapse mt-2" id="edit-admin-<?=$r['opd_id']?>-<?=$r['id']?>"><form method="post" class="d-grid gap-1"><?=csrf_field()?><input type="hidden" name="action" value="edit_admin"><input type="hidden" name="opd_id" value="<?=$r['opd_id']?>"><input type="hidden" name="id" value="<?=$r['id']?>"><input class="form-control form-control-sm" name="username" value="<?=e($r['username'])?>" required placeholder="Username"><input class="form-control form-control-sm" name="full_name" value="<?=e($r['full_name'])?>" required placeholder="Nama lengkap"><input class="form-control form-control-sm" type="password" name="password" minlength="8" placeholder="Password baru (kosongkan jika tetap)"><button class="btn btn-sm btn-primary">Simpan perubahan</button></form></div></td></tr><?php endforeach;?></tbody></table></div></div></div>
    <?php include __DIR__.'/../views/footer.php'; exit;
}
$roles=$pdo->query("SELECT * FROM roles WHERE name<>'Super Admin' ORDER BY id")->fetchAll();
$rows=$pdo->query("SELECT u.id,u.username,u.full_name,u.is_active,u.role_id,r.name role_name,u.created_at FROM users u JOIN roles r ON r.id=u.role_id WHERE r.name<>'Super Admin' ORDER BY u.id")->fetchAll();
include __DIR__.'/../views/header.php'; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h3>Manajemen User</h3><div class="text-muted small">User hanya berlaku pada <?=e(isset(auth()['opd_name'])?auth()['opd_name']:'OPD ini')?>.</div></div></div>
<div class="card mb-3"><div class="card-header"><i class="bi bi-person-plus me-1"></i> Tambah User</div><div class="card-body"><form method="post" class="row g-2"><?=csrf_field()?><input type="hidden" name="action" value="add"><div class="col-12 col-md-3"><input name="username" class="form-control" placeholder="Username" required></div><div class="col-12 col-md-3"><input name="full_name" class="form-control" placeholder="Nama lengkap" required></div><div class="col-12 col-md-2"><select name="role_id" class="form-select"><?php foreach($roles as $r):?><option value="<?=$r['id']?>"><?=e($r['name'])?></option><?php endforeach;?></select></div><div class="col-12 col-md-2"><input type="password" name="password" class="form-control" placeholder="Password" required></div><div class="col-12 col-md-2"><button class="btn btn-success w-100">Tambah</button></div></form></div></div>
<div class="card"><div class="card-header">Daftar Pengguna OPD</div><div class="card-body p-0"><div class="table-responsive"><table class="table table-hover datatable mb-0"><thead><tr><th>Username</th><th>Nama</th><th>Role</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><strong><?=e($r['username'])?></strong></td><td><?=e($r['full_name'])?></td><td><?=e($r['role_name'])?></td><td><?=$r['is_active']?'<span class="badge text-bg-success">Aktif</span>':'<span class="badge text-bg-secondary">Nonaktif</span>'?></td><td><?=e($r['created_at'])?></td><td><button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#edit<?=$r['id']?>">Edit</button><?php if((int)$r['id']!==(int)$currentUser['id']):?><form method="post" class="d-inline" onsubmit="return confirm('Hapus user?')"><?=csrf_field()?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn btn-sm btn-danger">Hapus</button></form><?php endif;?></td></tr>
<div class="modal fade" id="edit<?=$r['id']?>" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?=$r['id']?>"><div class="modal-header"><h5 class="modal-title">Edit User</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input name="username" class="form-control mb-2" value="<?=e($r['username'])?>" required><input name="full_name" class="form-control mb-2" value="<?=e($r['full_name'])?>" required><select name="role_id" class="form-select mb-2"><?php foreach($roles as $role):?><option value="<?=$role['id']?>" <?=$r['role_id']==$role['id']?'selected':''?>><?=e($role['name'])?></option><?php endforeach;?></select><input type="password" name="password" class="form-control mb-2" placeholder="Password baru (opsional)"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" id="a<?=$r['id']?>" <?=$r['is_active']?'checked':''?>><label class="form-check-label" for="a<?=$r['id']?>">Akun aktif</label></div></div><div class="modal-footer"><button class="btn btn-primary">Simpan</button></div></form></div></div></div>
<?php endforeach;?></tbody></table></div></div></div>
<?php include __DIR__.'/../views/footer.php'; ?>
