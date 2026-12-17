<?php
require_once __DIR__ . '/../app/helpers.php';
require_super_admin();
verify_csrf();
$id=(int)(isset($_POST['opd_id'])?$_POST['opd_id']:0);
$q=db_master()->prepare("SELECT * FROM opds WHERE id=? AND is_active=1 LIMIT 1");$q->execute(array($id));$opd=$q->fetch();
if(!$opd){flash('danger','OPD tidak ditemukan.');redirect(url('index.php'));}
tenant_switch_session($opd);
flash('success','Konteks data berhasil dipindahkan ke '. $opd['nama_opd'].'.');
redirect(isset($_POST['redirect']) && $_POST['redirect']!=='' ? $_POST['redirect'] : url('index.php'));
