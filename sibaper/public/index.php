<?php
require_once __DIR__ . '/../app/helpers.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_notifications_read') {
    verify_csrf();
    $u = auth();
    $tenant = isset($u['tenant_db']) && $u['tenant_db'] !== '' ? $u['tenant_db'] : DB_NAME;
    $keys = isset($_POST['notification_keys']) && is_array($_POST['notification_keys']) ? array_slice($_POST['notification_keys'], 0, 100) : array();
    $stmt = db_master()->prepare('INSERT IGNORE INTO notification_reads(tenant_db,user_id,notification_key) VALUES(?,?,?)');
    foreach ($keys as $key) {
        $key = (string)$key;
        if (preg_match('/^[a-f0-9]{64}$/', $key)) $stmt->execute(array($tenant, (int)$u['id'], $key));
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('ok'=>true));
    exit;
}
$pdo=db();
$stats = [
 'jenis'=>(int)$pdo->query("SELECT COUNT(*) FROM barang WHERE is_active=1")->fetchColumn(),
 'stok'=>(float)$pdo->query("SELECT COALESCE(SUM(stok_saat_ini),0) FROM barang WHERE is_active=1")->fetchColumn(),
 'nilai'=>(float)$pdo->query("SELECT COALESCE(SUM(stok_saat_ini*harga_satuan),0) FROM barang WHERE is_active=1")->fetchColumn(),
 'menipis'=>(int)$pdo->query("SELECT COUNT(*) FROM barang WHERE is_active=1 AND stok_saat_ini>0 AND stok_saat_ini<=stok_minimum")->fetchColumn(),
 'habis'=>(int)$pdo->query("SELECT COUNT(*) FROM barang WHERE is_active=1 AND stok_saat_ini=0")->fetchColumn(),
 'masuk'=>(int)$pdo->query("SELECT COUNT(*) FROM barang_masuk WHERE MONTH(tanggal_masuk)=MONTH(CURDATE()) AND YEAR(tanggal_masuk)=YEAR(CURDATE())")->fetchColumn(),
 'keluar'=>(int)$pdo->query("SELECT COUNT(*) FROM pengeluaran WHERE MONTH(tanggal)=MONTH(CURDATE()) AND YEAR(tanggal)=YEAR(CURDATE())")->fetchColumn(),
];
if (has_role('User/Pegawai')) {
 $q=$pdo->prepare("SELECT p.*, COALESCE(SUM(d.jumlah),0) jumlah_item FROM pengeluaran p LEFT JOIN pengeluaran_detail d ON d.pengeluaran_id=p.id WHERE p.pegawai_id=? GROUP BY p.id ORDER BY p.created_at DESC LIMIT 8");
 $q->execute(array((int)auth()['pegawai_id'])); $recent=$q->fetchAll();
} else $recent=$pdo->query("SELECT p.*, COALESCE(SUM(d.jumlah),0) jumlah_item FROM pengeluaran p LEFT JOIN pengeluaran_detail d ON d.pengeluaran_id=p.id GROUP BY p.id ORDER BY p.created_at DESC LIMIT 8")->fetchAll();
$chart=$pdo->query("SELECT m.bulan, COALESCE(m.masuk,0) masuk, COALESCE(k.keluar,0) keluar FROM (SELECT DATE_FORMAT(tanggal_masuk,'%Y-%m') bulan,SUM(jumlah) masuk FROM barang_masuk bm JOIN barang_masuk_detail bd ON bd.barang_masuk_id=bm.id GROUP BY 1) m LEFT JOIN (SELECT DATE_FORMAT(tanggal,'%Y-%m') bulan,SUM(jumlah) keluar FROM pengeluaran p JOIN pengeluaran_detail d ON d.pengeluaran_id=p.id WHERE p.status_verifikasi <> 'DITOLAK' GROUP BY 1) k ON k.bulan=m.bulan ORDER BY m.bulan DESC LIMIT 12")->fetchAll();
$bidangChart=$pdo->query("SELECT COALESCE(NULLIF(TRIM(p.bidang),''),'Tanpa Bidang') bidang, COUNT(*) jumlah_pengambilan, COALESCE(SUM(d.jumlah),0) jumlah_item FROM pengeluaran p LEFT JOIN pengeluaran_detail d ON d.pengeluaran_id=p.id WHERE p.status_verifikasi <> 'DITOLAK' GROUP BY COALESCE(NULLIF(TRIM(p.bidang),''),'Tanpa Bidang') ORDER BY jumlah_pengambilan DESC, bidang ASC")->fetchAll();
$low=$pdo->query("SELECT kode_barang,nama_barang,satuan,stok_saat_ini,stok_minimum FROM barang WHERE is_active=1 AND stok_saat_ini<=stok_minimum ORDER BY stok_saat_ini ASC LIMIT 10")->fetchAll();
$current = auth();
if (is_super_admin()) {
    $q = db_master()->query("SELECT CONCAT('Permintaan ubah password Admin OPD: ', full_name, ' (', username, ')') aktivitas, created_at tanggal, status data_sesudah FROM password_change_requests WHERE status='MENUNGGU' AND verifier_level='SUPER_ADMIN' AND role_name='Administrator' ORDER BY created_at DESC LIMIT 12");
    $notifications = $q->fetchAll();
} elseif (has_role('Administrator')) {
    $q = $pdo->query("SELECT CONCAT(COALESCE(u.full_name,'Pengguna'), ' · ', r.name, ': ', l.aktivitas) aktivitas, l.tanggal, l.data_sesudah FROM log_aktivitas l LEFT JOIN users u ON u.id=l.user_id LEFT JOIN roles r ON r.id=u.role_id WHERE l.user_id IS NULL OR (u.id<>".(int)$current['id']." AND r.name IN ('Operator/Pengelola Persediaan','User/Pegawai')) ORDER BY l.id DESC LIMIT 12");
    $notifications = $q->fetchAll();
    $pendingItems = $pdo->query("SELECT CONCAT('Barang masuk menunggu verifikasi: ',nomor_transaksi) aktivitas, created_at tanggal, status_verifikasi data_sesudah FROM barang_masuk WHERE status_verifikasi='MENUNGGU' ORDER BY created_at DESC LIMIT 12")->fetchAll();
    $pendingPickups = $pdo->query("SELECT CONCAT('Pengambilan ATK menunggu verifikasi: ',nomor_pengeluaran) aktivitas, created_at tanggal, status_verifikasi data_sesudah FROM pengeluaran WHERE status_verifikasi='MENUNGGU' ORDER BY created_at DESC LIMIT 12")->fetchAll();
    $notifications = array_merge($notifications, $pendingItems, $pendingPickups);
    $q = db_master()->prepare("SELECT full_name,username,created_at tanggal,status data_sesudah, CONCAT('Permintaan ubah password: ',full_name,' (',username,')') aktivitas FROM password_change_requests WHERE tenant_db=? AND status='MENUNGGU' AND verifier_level='ADMIN_OPD' ORDER BY created_at DESC LIMIT 12");
    $q->execute(array($current['tenant_db']));
    $notifications = array_merge($q->fetchAll(), $notifications);
    usort($notifications, function($a,$b){ return strcmp((string)$b['tanggal'], (string)$a['tanggal']); });
    // Pertahankan semua notifikasi yang masih menunggu verifikasi; jangan terpotong oleh batas riwayat.
} else {
    $q=$pdo->prepare("SELECT aktivitas,tanggal,data_sesudah FROM log_aktivitas WHERE user_id=? ORDER BY id DESC LIMIT 12");
    $q->execute(array((int)$current['id'])); $notifications=$q->fetchAll();
    $q=db_master()->prepare("SELECT CONCAT('Status permintaan ubah password: ',status) aktivitas, COALESCE(reviewed_at,created_at) tanggal, status data_sesudah FROM password_change_requests WHERE tenant_db=? AND user_id=? ORDER BY id DESC LIMIT 1");
    $q->execute(array($current['tenant_db'],(int)$current['id']));
    $passwordNotice=$q->fetch(); if($passwordNotice) array_unshift($notifications,$passwordNotice);
    $notifications=array_slice($notifications,0,12);
}
$current = auth();
$tenantForReads = isset($current['tenant_db']) && $current['tenant_db'] !== '' ? $current['tenant_db'] : DB_NAME;
$readQ = db_master()->prepare('SELECT notification_key FROM notification_reads WHERE tenant_db=? AND user_id=?');
$readQ->execute(array($tenantForReads, (int)$current['id']));
$readKeys = array();
foreach ($readQ->fetchAll(PDO::FETCH_COLUMN) as $readKey) $readKeys[$readKey] = true;
$pendingVerificationCount = 0;
$unreadKeys = array();
foreach ($notifications as &$n) {
    $statusText = strtoupper((string)(isset($n['data_sesudah']) ? $n['data_sesudah'] : ''));
    $n['requires_verification'] = (trim($statusText) === 'MENUNGGU');
    $n['notification_key'] = hash('sha256', (string)$n['aktivitas'].'|'.(string)$n['tanggal'].'|'.(string)(isset($n['data_sesudah'])?$n['data_sesudah']:'').'|'.(string)$tenantForReads);
    $n['is_read'] = isset($readKeys[$n['notification_key']]);
    if ($n['requires_verification']) $pendingVerificationCount++;
    if (!$n['is_read'] || $n['requires_verification']) $unreadKeys[] = $n['notification_key'];
}
unset($n);
$pendingNotifications = count($unreadKeys);
include __DIR__.'/../views/header.php'; ?>
<div class="d-flex justify-content-end mb-3">
  <button class="btn btn-outline-primary position-relative" type="button" data-bs-toggle="collapse" data-bs-target="#dashboardNotifications" aria-expanded="false" aria-controls="dashboardNotifications" title="Notifikasi aktivitas dan verifikasi akun">
    <i class="bi bi-bell-fill"></i> Notifikasi
    <span id="notificationBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" <?=$pendingNotifications>0?'':'hidden'?>><?= $pendingNotifications ?></span>
  </button>
</div>
<div class="collapse mb-3" id="dashboardNotifications" data-pending-count="<?=$pendingVerificationCount?>"><div class="card">
<div class="card-header d-flex justify-content-between align-items-center"><strong>Notifikasi Akun dan Aktivitas</strong><a href="<?=url('password.php')?>" class="btn btn-sm btn-outline-primary">Ubah Password / Verifikasi</a></div>
<div class="list-group list-group-flush">
<?php if(!$notifications):?><div class="list-group-item text-muted">Belum ada notifikasi untuk akun ini.</div><?php endif;?>
<?php foreach($notifications as $n):?><div class="list-group-item"><div class="d-flex justify-content-between gap-2"><div><strong><?=e($n['aktivitas'])?></strong><div class="small text-muted"><?=e($n['tanggal'])?></div></div><?php if($n['requires_verification']):?><span class="badge text-bg-warning align-self-start">Belum diverifikasi</span><?php elseif($n['is_read']):?><span class="badge text-bg-light align-self-start">Dibaca</span><?php endif;?></div></div><?php endforeach;?>
</div></div></div>
<form id="notificationReadForm" method="post" class="d-none"><?=csrf_field()?><input type="hidden" name="action" value="mark_notifications_read"><?php foreach($notifications as $n): if(!$n['requires_verification']):?><input type="hidden" name="notification_keys[]" value="<?=e($n['notification_key'])?>"><?php endif; endforeach;?></form>
<script>
(function(){
 var panel=document.getElementById('dashboardNotifications');
 var form=document.getElementById('notificationReadForm');
 var badge=document.getElementById('notificationBadge');
 if(!panel||!form||!badge)return;
 panel.addEventListener('shown.bs.collapse',function(){
   var fd=new FormData(form);
   fetch(window.location.href,{method:'POST',body:fd,credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'}})
     .then(function(r){return r.json();})
     .then(function(data){if(!data||!data.ok)return;var pending=parseInt(panel.getAttribute('data-pending-count')||'0',10);if(pending>0){badge.textContent=String(pending);badge.hidden=false;}else{badge.hidden=true;} });
 });
})();
</script>
<div class="dashboard-summary-grid">
<?php
$topStats = [
 ['Jenis Barang',$stats['jenis'],'bi-box'],
 ['Total Stok',number_format($stats['stok'],0,',','.'),'bi-stack'],
 ['Nilai Persediaan',rupiah($stats['nilai']),'bi-cash-stack'],
 ['Stok Menipis',$stats['menipis'],'bi-exclamation-triangle'],
];
$bottomStats = [
 ['Barang Habis',$stats['habis'],'bi-x-circle'],
 ['Masuk Bulan Ini',$stats['masuk'],'bi-arrow-down-circle'],
 ['Keluar Bulan Ini',$stats['keluar'],'bi-arrow-up-circle'],
];
foreach($topStats as $s): ?>
<div class="stat-card dashboard-stat-card">
  <div class="stat-card-copy"><div class="stat-label"><?=e($s[0])?></div><div class="stat-value"><?=$s[1]?></div></div>
  <i class="bi <?=$s[2]?> stat-icon"></i>
</div>
<?php endforeach; ?>
<?php foreach($bottomStats as $s): ?>
<div class="stat-card dashboard-stat-card">
  <div class="stat-card-copy"><div class="stat-label"><?=e($s[0])?></div><div class="stat-value"><?=$s[1]?></div></div>
  <i class="bi <?=$s[2]?> stat-icon"></i>
</div>
<?php endforeach; ?>
<div class="card dashboard-mini-chart-card">
  <div class="card-header dashboard-mini-chart-header">Barang Masuk &amp; Keluar</div>
  <div class="card-body"><div class="trx-chart-wrap"><canvas id="trxChart"></canvas></div></div>
</div>
</div>
<div class="row g-3 mt-3 dashboard-panels-row align-items-stretch">
<div class="col-lg-4"><div class="card h-100"><div class="card-header">Stok Menipis</div><div class="card-body p-0"><div class="table-responsive dashboard-low-stock"><table class="table table-sm mb-0"><tbody>
<?php foreach($low as $x):?><tr><td><?=e($x['nama_barang'])?><br><small class="text-muted"><?=e($x['kode_barang'])?></small></td><td class="text-end fw-bold text-nowrap"><?=e((string)$x['stok_saat_ini'])?> <?=e($x['satuan'])?></td></tr><?php endforeach;?>
</tbody></table></div></div></div></div>
<div class="col-lg-8"><div class="card h-100"><div class="card-header">Siklus Pengambilan Barang per Bidang</div><div class="card-body"><div class="bidang-chart-wrap"><canvas id="bidangChart"></canvas></div><div class="small text-muted mt-2">Diagram lingkaran menampilkan jumlah transaksi pengambilan per bidang dalam angka; transaksi yang ditolak tidak dihitung.</div></div></div></div>
</div>
<div class="card mt-3"><div class="card-header">Pengambilan Terbaru</div><div class="card-body table-responsive"><table class="table table-striped datatable"><thead><tr><th>Nomor</th><th>Tanggal</th><th>Pemohon</th><th>Bagian</th><th>Item</th><th>Keperluan</th></tr></thead><tbody>
<?php foreach($recent as $r):?><tr><td><?=e($r['nomor_pengeluaran'])?></td><td><?=e($r['tanggal'])?></td><td><?=e($r['nama_pemohon'])?></td><td><?=e($r['bidang'])?></td><td><?=$r['jumlah_item']?></td><td><?=e($r['keperluan'])?></td></tr><?php endforeach;?>
</tbody></table></div></div>
<script>const chartData=<?=json_encode(array_reverse($chart))?>; const bidangChartData=<?=json_encode($bidangChart)?>;</script>
<?php include __DIR__.'/../views/footer.php'; ?>
