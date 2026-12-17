<?php
require_once __DIR__.'/../app/helpers.php';
$msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){try{
 foreach([['Administrator','admin','Admin@12345','Administrator'],['Operator/Pengelola Persediaan','operator','Operator@12345','Operator Persediaan'],['User/Pegawai','pegawai','Pegawai@12345','Pegawai']] as $u){
  $q=db()->prepare("SELECT id FROM roles WHERE name=?");$q->execute([$u[0]]);$rid=$q->fetchColumn();
  $q=db()->prepare("INSERT INTO users(role_id,username,password_hash,full_name) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash),role_id=VALUES(role_id),full_name=VALUES(full_name)");
  $q->execute([$rid,$u[1],password_hash($u[2],PASSWORD_DEFAULT),$u[3]]);
 }
 $msg='Instalasi user selesai. Demi keamanan, hapus atau rename public/install.php.';
}catch(Exception $e){$msg='Gagal: '.$e->getMessage();}
}?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Installer</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head><body class="p-5"><div class="container"><h3>Installer User</h3><p>Pastikan database sudah diimpor dari <code>database/schema.sql</code>.</p><form method="post"><button class="btn btn-primary">Buat / Reset User Demo</button></form><?php if($msg):?><div class="alert alert-info mt-3"><?=e($msg)?></div><?php endif;?></div></body></html>
