<?php
require_once __DIR__.'/../config/database.php';
$users=[
 ['Administrator','admin','Admin@12345','Administrator'],
 ['Operator/Pengelola Persediaan','operator','Operator@12345','Operator Persediaan'],
 ['User/Pegawai','pegawai','Pegawai@12345','Pegawai']
];
foreach($users as $u){
 $r=db()->prepare("SELECT id FROM roles WHERE name=?");$r->execute([$u[0]]);$rid=$r->fetchColumn();
 $q=db()->prepare("INSERT INTO users(role_id,username,password_hash,full_name) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash),role_id=VALUES(role_id),full_name=VALUES(full_name)");
 $q->execute([$rid,$u[1],password_hash($u[2],PASSWORD_DEFAULT),$u[3]]);
}
echo "Seed user selesai. Hapus/rename file ini setelah digunakan.";
