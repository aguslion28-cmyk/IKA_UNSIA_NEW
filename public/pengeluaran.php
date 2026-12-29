<?php
require_once __DIR__ . '/../app/helpers.php';
require_login();
$pdo = db();

$items = $pdo->query("SELECT * FROM barang WHERE is_active=1 ORDER BY nama_barang")->fetchAll();
$isPegawaiUser = has_role('User/Pegawai');
if ($isPegawaiUser) {
    $q = $pdo->prepare("SELECT p.*, b.nama AS bidang_nama FROM pegawai p LEFT JOIN bidang b ON b.id=p.bidang_id WHERE p.id=? LIMIT 1");
    $q->execute(array((int)auth()['pegawai_id'])); $selfPegawai = $q->fetch();
    $pegawaiRows = $selfPegawai ? array($selfPegawai) : array();
} else {
    $selfPegawai = null;
    $pegawaiRows = $pdo->query("SELECT p.*, b.nama AS bidang_nama FROM pegawai p LEFT JOIN bidang b ON b.id=p.bidang_id ORDER BY p.nama")->fetchAll();
}

function pengeluaran_can_manage($row){
    if (has_role('User/Pegawai')) return (int)$row['pegawai_id']===(int)auth()['pegawai_id'] && $row['status_verifikasi']==='MENUNGGU';
    return has_role('Administrator','Operator/Pengelola Persediaan') || ((int)$row['petugas_id']===(int)auth()['id'] && $row['status_verifikasi']!=='DISETUJUI');
}
function get_pegawai_pengeluaran($pdo, $pegawaiId){
    $pegawaiId=(int)$pegawaiId;
    if($pegawaiId<=0) return false;
    $q=$pdo->prepare("SELECT p.*, b.nama AS bidang_nama FROM pegawai p LEFT JOIN bidang b ON b.id=p.bidang_id WHERE p.id=? LIMIT 1");
    $q->execute(array($pegawaiId));
    return $q->fetch();
}
function insert_pengeluaran_detail_only($pdo, $pengeluaranId, $ids, $qty, $allowStock, $nomor, $userId){
    $count=0;
    foreach($ids as $i=>$bid){
        $q=(int)(isset($qty[$i])?$qty[$i]:0);
        if($q<=0) continue;
        $s=$pdo->prepare("SELECT stok_saat_ini,harga_satuan,satuan,nama_barang FROM barang WHERE id=? FOR UPDATE");
        $s->execute(array((int)$bid));
        $b=$s->fetch();
        if(!$b) throw new Exception('Barang tidak ditemukan.');
        if($allowStock){
            if($q>(int)$b['stok_saat_ini']) throw new Exception("Stok tidak mencukupi untuk {$b['nama_barang']}. Tersedia {$b['stok_saat_ini']} {$b['satuan']}.");
            $saldo=(int)$b['stok_saat_ini']-$q;
        } else {
            $saldo=(int)$b['stok_saat_ini'];
        }
        $pdo->prepare("INSERT INTO pengeluaran_detail(pengeluaran_id,barang_id,jumlah,harga_satuan) VALUES(?,?,?,?)")
            ->execute(array($pengeluaranId,(int)$bid,$q,$b['harga_satuan']));
        if($allowStock){
            $pdo->prepare("UPDATE barang SET stok_saat_ini=? WHERE id=?")->execute(array($saldo,(int)$bid));
            $pdo->prepare("INSERT INTO kartu_stok(barang_id,tanggal,nomor_transaksi,jenis_transaksi,keterangan,keluar,saldo,harga_satuan,nilai_persediaan,user_id) VALUES(?,?,?,?,?,?,?,?,?,?)")
                ->execute(array((int)$bid,date('Y-m-d H:i:s'),$nomor,'BARANG KELUAR','Pengambilan ATK',$q,$saldo,$b['harga_satuan'],$saldo*$b['harga_satuan'],$userId));
        }
        $count++;
    }
    if(!$count) throw new Exception('Minimal satu barang harus diisi.');
    return $count;
}

$editId=isset($_GET['edit'])?(int)$_GET['edit']:0;
$edit=null; $editDetails=array();
if($editId>0){
    $q=$pdo->prepare("SELECT * FROM pengeluaran WHERE id=? LIMIT 1");
    $q->execute(array($editId)); $edit=$q->fetch();
    if($edit && $isPegawaiUser && (int)$edit['pegawai_id'] !== (int)auth()['pegawai_id']) { http_response_code(403); exit('Anda hanya dapat membuka transaksi milik sendiri.'); }
    if($edit){
        $q=$pdo->prepare("SELECT * FROM pengeluaran_detail WHERE pengeluaran_id=? ORDER BY id");
        $q->execute(array($editId)); $editDetails=$q->fetchAll();
    }
}

$statusFilterRaw = isset($_GET['status']) ? strtoupper(trim((string)$_GET['status'])) : '';
$statusFilter = in_array($statusFilterRaw, array('DISETUJUI', 'MENUNGGU', 'DITOLAK'), true) ? $statusFilterRaw : '';

if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $action=isset($_POST['action'])?$_POST['action']:'create';
    try{
        if($action==='verify'){
            require_role('Administrator');
            $id=(int)$_POST['id'];
            $q=$pdo->prepare("SELECT id,pegawai_id,status_verifikasi FROM pengeluaran WHERE id=? LIMIT 1");
            $q->execute(array($id)); $trx=$q->fetch();
            if(!$trx) throw new Exception('Transaksi tidak ditemukan.');
            if($trx['status_verifikasi']!=='MENUNGGU') throw new Exception('Transaksi tidak berada pada status menunggu verifikasi.');
            if(!(int)$trx['pegawai_id']) throw new Exception('Pemohon tidak terhubung ke data pegawai. Permohonan harus ditolak.');
            $q=$pdo->prepare("UPDATE pengeluaran SET status_verifikasi='DISETUJUI',verifikator_id=?,verified_at=NOW() WHERE id=? AND status_verifikasi='MENUNGGU'");
            $q->execute(array(auth()['id'],$id));
            audit('Verifikasi pengambilan ATK',null,(string)$id);
            flash('success','Pengambilan ATK berhasil diverifikasi oleh Administrator.');
        } elseif($action==='delete'){
            $id=(int)$_POST['id'];
            $q=$pdo->prepare("SELECT * FROM pengeluaran WHERE id=?"); $q->execute(array($id)); $trx=$q->fetch();
            if(!$trx||!pengeluaran_can_manage($trx)) throw new Exception('Anda tidak berhak menghapus transaksi ini.');
            $pdo->beginTransaction();
            if($trx['status_verifikasi']!=='DITOLAK'){
                $q=$pdo->prepare("SELECT * FROM pengeluaran_detail WHERE pengeluaran_id=?"); $q->execute(array($id)); $details=$q->fetchAll();
                foreach($details as $d) $pdo->prepare("UPDATE barang SET stok_saat_ini=stok_saat_ini+? WHERE id=?")->execute(array($d['jumlah'],$d['barang_id']));
                $pdo->prepare("DELETE FROM kartu_stok WHERE nomor_transaksi=? AND jenis_transaksi='BARANG KELUAR'")->execute(array($trx['nomor_pengeluaran']));
            }
            $pdo->prepare("DELETE FROM pengeluaran WHERE id=?")->execute(array($id));
            $pdo->commit();
            audit('Hapus pengambilan ATK',$trx['nomor_pengeluaran']);
            flash('success','Transaksi pengambilan berhasil dihapus.');
        } elseif($action==='update'){
            $id=(int)$_POST['id'];
            $q=$pdo->prepare("SELECT * FROM pengeluaran WHERE id=?"); $q->execute(array($id)); $trx=$q->fetch();
            if(!$trx||!pengeluaran_can_manage($trx)) throw new Exception('Anda tidak berhak mengubah transaksi ini.');
            $pegawai=get_pegawai_pengeluaran($pdo, $isPegawaiUser ? (int)auth()['pegawai_id'] : (isset($_POST['pegawai_id'])?$_POST['pegawai_id']:0));
            if ($isPegawaiUser && (int)$trx['pegawai_id'] !== (int)auth()['pegawai_id']) throw new Exception('Anda hanya dapat mengubah transaksi milik sendiri.');
            $validPemohon=(bool)$pegawai;
            $newStatus=$validPemohon?'MENUNGGU':'DITOLAK';
            $ids=isset($_POST['barang_id'])?$_POST['barang_id']:array(); $qty=isset($_POST['jumlah'])?$_POST['jumlah']:array();
            $pdo->beginTransaction();
            if($trx['status_verifikasi']!=='DITOLAK'){
                $q=$pdo->prepare("SELECT * FROM pengeluaran_detail WHERE pengeluaran_id=?"); $q->execute(array($id)); $old=$q->fetchAll();
                foreach($old as $d) $pdo->prepare("UPDATE barang SET stok_saat_ini=stok_saat_ini+? WHERE id=?")->execute(array($d['jumlah'],$d['barang_id']));
                $pdo->prepare("DELETE FROM kartu_stok WHERE nomor_transaksi=? AND jenis_transaksi='BARANG KELUAR'")->execute(array($trx['nomor_pengeluaran']));
            }
            $pdo->prepare("DELETE FROM pengeluaran_detail WHERE pengeluaran_id=?")->execute(array($id));
            $pdo->prepare("UPDATE pengeluaran SET tanggal=?,pegawai_id=?,nama_pemohon=?,nip_nik=?,jabatan=?,bidang=?,keperluan=?,keterangan=?,status_verifikasi=?,verifikator_id=NULL,verified_at=NULL WHERE id=?")
                ->execute(array($_POST['tanggal'], $validPemohon?$pegawai['id']:null, $validPemohon?$pegawai['nama']:trim($_POST['nama_pemohon']), $validPemohon?$pegawai['nip_nik']:trim($_POST['nip_nik']), $validPemohon?$pegawai['jabatan']:trim($_POST['jabatan']), $validPemohon?$pegawai['bidang_nama']:trim($_POST['bidang']), $_POST['keperluan'], $_POST['keterangan'], $newStatus, $id));
            insert_pengeluaran_detail_only($pdo,$id,$ids,$qty,$validPemohon,$trx['nomor_pengeluaran'],auth()['id']);
            $pdo->commit();
            audit('Edit pengambilan ATK',$trx['nomor_pengeluaran']);
            if($validPemohon) flash('success','Transaksi pengambilan berhasil diperbarui dan menunggu verifikasi Administrator.');
            else flash('danger','Pemohon tidak ditemukan dalam Data Pegawai. Permohonan otomatis ditolak dan stok tidak dikurangi.');
        } else {
            $pegawai=get_pegawai_pengeluaran($pdo, $isPegawaiUser ? (int)auth()['pegawai_id'] : (isset($_POST['pegawai_id'])?$_POST['pegawai_id']:0));
            $validPemohon=(bool)$pegawai;
            $status=$validPemohon?'MENUNGGU':'DITOLAK';
            $ids=isset($_POST['barang_id'])?$_POST['barang_id']:array(); $qty=isset($_POST['jumlah'])?$_POST['jumlah']:array();
            if(!count($ids)) throw new Exception('Minimal satu barang.');
            $pdo->beginTransaction();
            $no=transaction_no('ATK-OUT','pengeluaran','nomor_pengeluaran');
            $pdo->prepare("INSERT INTO pengeluaran(nomor_pengeluaran,tanggal,pegawai_id,nama_pemohon,nip_nik,jabatan,bidang,keperluan,keterangan,petugas_id,status_verifikasi) VALUES(?,?,?,?,?,?,?,?,?,?,?)")
                ->execute(array($no,$_POST['tanggal'],$validPemohon?$pegawai['id']:null,$validPemohon?$pegawai['nama']:trim($_POST['nama_pemohon']),$validPemohon?$pegawai['nip_nik']:trim($_POST['nip_nik']),$validPemohon?$pegawai['jabatan']:trim($_POST['jabatan']),$validPemohon?$pegawai['bidang_nama']:trim($_POST['bidang']),$_POST['keperluan'],$_POST['keterangan'],auth()['id'],$status));
            $pid=(int)$pdo->lastInsertId();
            insert_pengeluaran_detail_only($pdo,$pid,$ids,$qty,$validPemohon,$no,auth()['id']);
            $pdo->commit();
            audit('Pengambilan barang',null,$no);
            if($validPemohon) flash('success',"Pengambilan $no berhasil dan menunggu verifikasi Administrator.");
            else flash('danger',"Permohonan $no otomatis ditolak karena pemohon tidak terdaftar pada Data Pegawai. Stok tidak dikurangi.");
        }
    }catch(Exception $e){
        if($pdo->inTransaction()) $pdo->rollBack();
        flash('danger',$e->getMessage());
    }
    redirect($statusFilter !== '' ? url('pengeluaran.php?status=' . urlencode($statusFilter)) : url('pengeluaran.php'));
}

$baseWhere = $isPegawaiUser ? "WHERE p.pegawai_id=?" : "";
$baseParams = $isPegawaiUser ? array((int)auth()['pegawai_id']) : array();
$statusCounts = array('DISETUJUI'=>0, 'MENUNGGU'=>0, 'DITOLAK'=>0);
$cq = $pdo->prepare("SELECT p.status_verifikasi, COUNT(*) AS cnt FROM pengeluaran p $baseWhere GROUP BY p.status_verifikasi");
$cq->execute($baseParams);
foreach ($cq->fetchAll() as $cr) {
    $sv = (string)$cr['status_verifikasi'];
    if (isset($statusCounts[$sv])) $statusCounts[$sv] = (int)$cr['cnt'];
}
$totalStatusCount = $statusCounts['DISETUJUI'] + $statusCounts['MENUNGGU'] + $statusCounts['DITOLAK'];

$whereParts = array();
$listParams = array();
if ($isPegawaiUser) {
    $whereParts[] = "p.pegawai_id=?";
    $listParams[] = (int)auth()['pegawai_id'];
}
if ($statusFilter !== '') {
    $whereParts[] = "p.status_verifikasi=?";
    $listParams[] = $statusFilter;
}
$whereSql = $whereParts ? ('WHERE ' . implode(' AND ', $whereParts)) : '';
$q = $pdo->prepare("SELECT p.*,COALESCE(SUM(d.jumlah),0) total_qty,v.full_name verifikator_nama,pg.id AS master_pegawai_id FROM pengeluaran p LEFT JOIN pengeluaran_detail d ON d.pengeluaran_id=p.id LEFT JOIN users v ON v.id=p.verifikator_id LEFT JOIN pegawai pg ON pg.id=p.pegawai_id $whereSql GROUP BY p.id ORDER BY p.id DESC LIMIT 100");
$q->execute($listParams);
$rows = $q->fetchAll();
include __DIR__.'/../views/header.php';
$isEdit=$edit!==null; $formDetails=$isEdit?$editDetails:array(array('barang_id'=>'','jumlah'=>''));
$selectedPegawai=$isEdit?(int)$edit['pegawai_id']:0;
?>
<div class="d-flex justify-content-between mb-3"><h3>Pengambilan / Pengeluaran ATK</h3><div><button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#form"><?= $isEdit?'Edit Transaksi':'+ Transaksi' ?></button> <?php if(!$isPegawaiUser):?><button class="btn btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#printPengeluaran"><i class="bi bi-printer"></i> Cetak Laporan</button><?php endif;?></div></div>
<div class="alert alert-info py-2"><i class="bi bi-info-circle"></i> Pemohon harus berasal dari <strong>Data Pegawai</strong>. Jika pemohon tidak ditemukan di database pegawai, permohonan akan <strong>otomatis ditolak</strong> dan stok tidak dikurangi.</div>
<div class="collapse <?= $isEdit?'show':'' ?> mb-3" id="form"><div class="card"><div class="card-body"><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="<?= $isEdit?'update':'create' ?>"><?php if($isEdit):?><input type="hidden" name="id" value="<?=$edit['id']?>"><?php endif;?><div class="row g-2"><div class="col-md-2"><label>Tanggal</label><input type="date" name="tanggal" value="<?=e($isEdit?$edit['tanggal']:date('Y-m-d'))?>" class="form-control" required></div><div class="col-md-4"><label>Pemohon <span class="text-danger">*</span></label><select name="pegawai_id" id="pegawai_id" class="form-select" required <?= $isPegawaiUser?'disabled':'' ?>><option value="">Pilih pemohon dari Data Pegawai</option><?php foreach($pegawaiRows as $pg):?><option value="<?=$pg['id']?>" data-nama="<?=e($pg['nama'])?>" data-nip="<?=e($pg['nip_nik'])?>" data-jabatan="<?=e($pg['jabatan'])?>" data-bidang="<?=e($pg['bidang_nama'])?>" <?=($selectedPegawai===(int)$pg['id'])?'selected':''?>><?=e($pg['nama'].' — '.($pg['nip_nik']?$pg['nip_nik']:'NIP/NIK belum diisi'))?></option><?php endforeach;?></select></div><div class="col-md-2"><label>NIP/NIK</label><input id="nip_nik" name="nip_nik" value="<?=e($isEdit?$edit['nip_nik']:'')?>" class="form-control" readonly></div><div class="col-md-2"><label>Jabatan</label><input id="jabatan" name="jabatan" value="<?=e($isEdit?$edit['jabatan']:'')?>" class="form-control" readonly></div><div class="col-md-2"><label>Bidang/Bagian</label><input id="bidang" name="bidang" value="<?=e($isEdit?$edit['bidang']:'')?>" class="form-control" readonly></div><input type="hidden" id="nama_pemohon" name="nama_pemohon" value="<?=e($isEdit?$edit['nama_pemohon']:'')?>"><div class="col-12"><label>Keperluan</label><textarea name="keperluan" class="form-control" required><?=e($isEdit?$edit['keperluan']:'')?></textarea></div><div class="col-12"><label>Keterangan</label><input name="keterangan" value="<?=e($isEdit?$edit['keterangan']:'')?>" class="form-control"></div></div><hr><div id="outItems"><?php foreach($formDetails as $d):?><div class="row g-2 out-row mb-2"><div class="col-md-7"><div class="barang-picker position-relative"><input type="search" class="form-control barang-picker-input" placeholder="Pilih barang atau ketik kode / nama barang..." autocomplete="off" required><div class="barang-picker-list list-group position-absolute w-100 shadow" style="display:none;z-index:1050;max-height:260px;overflow-y:auto"></div><select name="barang_id[]" class="form-select barang-id-select" aria-hidden="true" tabindex="-1" style="position:absolute;width:1px;height:1px;opacity:0;pointer-events:none"><?php foreach($items as $b):?><option value="<?=$b['id']?>" <?=((int)$d['barang_id']===(int)$b['id'])?'selected':''?>><?=e($b['kode_barang'].' - '.$b['nama_barang'].' (stok '.$b['stok_saat_ini'].' '.$b['satuan'].')')?></option><?php endforeach;?></select></div></div><div class="col-md-3"><input name="jumlah[]" type="number" min="1" value="<?=e($d['jumlah'])?>" class="form-control" placeholder="Jumlah" required></div><div class="col-md-2"><button type="button" class="btn btn-outline-danger remove">Hapus</button></div></div><?php endforeach;?></div><button type="button" class="btn btn-outline-primary" id="addOut">+ Item</button> <button class="btn btn-success">Simpan</button><?php if($isEdit):?> <a href="<?=url('pengeluaran.php')?>" class="btn btn-secondary">Batal</a><?php endif;?></form></div></div></div>
<?php if(!$isPegawaiUser):?><div class="collapse mb-3" id="printPengeluaran"><div class="card"><div class="card-body"><form class="row g-2 align-items-end" method="get" action="<?=url('cetak_pengeluaran.php')?>" target="_blank"><div class="col-md-3"><label class="form-label">Periode Cetak</label><select name="periode" id="printPeriode" class="form-select"><option value="harian">Harian (Rentang Tanggal)</option><option value="bulanan">Bulanan (1 Bulan Penuh)</option><option value="tahunan">Tahunan (1 Tahun Penuh)</option></select></div><div class="col-md-3 print-group" data-periode="harian"><label class="form-label">Dari Tanggal</label><input type="date" name="tanggal_awal" id="printTanggalAwal" value="<?=date('Y-m-d')?>" class="form-control" required></div><div class="col-md-3 print-group" data-periode="harian"><label class="form-label">Sampai Tanggal</label><input type="date" name="tanggal_akhir" id="printTanggalAkhir" value="<?=date('Y-m-d')?>" class="form-control" required></div><div class="col-md-4 print-group d-none" data-periode="bulanan"><label class="form-label">Bulan</label><input type="month" name="bulan" id="printBulan" value="<?=date('Y-m')?>" class="form-control" disabled required></div><div class="col-md-3 print-group d-none" data-periode="tahunan"><label class="form-label">Tahun</label><input type="number" name="tahun" id="printTahun" min="2000" max="2099" value="<?=date('Y')?>" class="form-control" disabled required></div><div class="col-md-2"><button class="btn btn-success w-100"><i class="bi bi-printer"></i> Cetak</button></div></form></div></div></div><?php endif;?>
<div class="card"><div class="card-body table-responsive"><table class="table datatable"><thead><tr><th>Nomor</th><th>Tanggal</th><th>Pemohon</th><th>Bagian</th><th>Qty</th><th>Keperluan</th><th><div class="d-flex align-items-center gap-2"><span>Status</span><select class="form-select form-select-sm w-auto" aria-label="Filter Status" onclick="event.stopPropagation()" onmousedown="event.stopPropagation()" onchange="window.location.href=this.value?'<?=url('pengeluaran.php?status=')?>'+encodeURIComponent(this.value):'<?=url('pengeluaran.php')?>'"><option value="" <?= $statusFilter==='' ? 'selected' : '' ?>>Semua (<?=$totalStatusCount?>)</option><option value="MENUNGGU" <?= $statusFilter==='MENUNGGU' ? 'selected' : '' ?>>Belum Disetujui (<?=$statusCounts['MENUNGGU']?>)</option><option value="DISETUJUI" <?= $statusFilter==='DISETUJUI' ? 'selected' : '' ?>>Disetujui (<?=$statusCounts['DISETUJUI']?>)</option><option value="DITOLAK" <?= $statusFilter==='DITOLAK' ? 'selected' : '' ?>>Ditolak (<?=$statusCounts['DITOLAK']?>)</option></select></div></th><th>Aksi</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=e($r['nomor_pengeluaran'])?></td><td><?=e($r['tanggal'])?></td><td><?=e($r['nama_pemohon'])?><br><?php if($r['master_pegawai_id']):?><small class="text-success"><i class="bi bi-person-check"></i> Terdaftar</small><?php else:?><small class="text-danger"><i class="bi bi-person-x"></i> Tidak terdaftar</small><?php endif;?></td><td><?=e($r['bidang'])?></td><td><?=$r['total_qty']?></td><td><?=e($r['keperluan'])?></td><td><?php if($r['status_verifikasi']==='DISETUJUI'):?><span class="badge bg-success">Disetujui</span><br><small><?=e($r['verifikator_nama'])?></small><?php elseif($r['status_verifikasi']==='DITOLAK'):?><span class="badge bg-danger">Ditolak Otomatis</span><br><small>Pemohon tidak terdaftar</small><?php else:?><span class="badge bg-warning text-dark">Menunggu Verifikasi Administrator</span><?php endif;?></td><td class="text-nowrap"><?php if(pengeluaran_can_manage($r)):?><a class="btn btn-sm btn-outline-secondary" href="<?=url('pengeluaran.php?edit='.(int)$r['id'])?>"><i class="bi bi-pencil"></i> Edit</a> <form method="post" class="d-inline" onsubmit="return confirm('Hapus transaksi ini? Stok akan dikembalikan bila transaksi bukan permohonan ditolak.')"><?=csrf_field()?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Hapus</button></form><?php endif;?> <a class="btn btn-sm btn-outline-primary" target="_blank" href="<?=url('cetak_pengeluaran.php?id='.(int)$r['id'])?>"><i class="bi bi-printer"></i> Cetak Bukti</a> <?php if(has_role('Administrator') && $r['status_verifikasi']==='MENUNGGU'):?><form method="post" class="d-inline" onsubmit="return confirm('Verifikasi transaksi ini sebagai Administrator?')"><?=csrf_field()?><input type="hidden" name="action" value="verify"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn btn-sm btn-success"><i class="bi bi-check-circle"></i> Verifikasi</button></form><?php endif;?></td></tr><?php endforeach;?></tbody></table></div></div>
<style>
#form.show{position:relative;z-index:1060;overflow:visible}
#form .card{overflow:visible}
.barang-picker{position:relative;z-index:1}
.barang-picker.is-open{z-index:2050}
.barang-picker-list{z-index:2055!important;background:#fff}
.barang-picker-list .list-group-item{cursor:pointer;text-align:left;font-size:.92rem}
.barang-picker-list .list-group-item:hover,.barang-picker-list .list-group-item.active{background:#eaf2ff;color:#174ea6}
.barang-picker-list .barang-empty{cursor:default;color:#6c757d}
</style>
<script>
(function(){
  var printPeriode=document.getElementById('printPeriode');
  function syncPrintPeriode(){
    if(!printPeriode) return;
    var val=printPeriode.value;
    document.querySelectorAll('#printPengeluaran .print-group').forEach(function(el){
      var active=el.getAttribute('data-periode')===val;
      el.classList.toggle('d-none',!active);
      el.querySelectorAll('input,select').forEach(function(inp){inp.disabled=!active;});
    });
  }
  if(printPeriode){printPeriode.addEventListener('change',syncPrintPeriode);syncPrintPeriode();}

  var sel=document.getElementById('pegawai_id');
  function syncPegawai(){
    if(!sel) return;
    var opt=sel.options[sel.selectedIndex], val=sel.value?opt:null;
    document.getElementById('nama_pemohon').value=val?val.getAttribute('data-nama'):'';
    document.getElementById('nip_nik').value=val?val.getAttribute('data-nip'):'';
    document.getElementById('jabatan').value=val?val.getAttribute('data-jabatan'):'';
    document.getElementById('bidang').value=val?val.getAttribute('data-bidang'):'';
  }
  if(sel){sel.addEventListener('change',syncPegawai);syncPegawai();}

  function initBarangPicker(row){
    var picker=row.querySelector('.barang-picker');
    if(!picker || picker.getAttribute('data-ready')) return;
    picker.setAttribute('data-ready','1');
    var input=picker.querySelector('.barang-picker-input');
    var select=picker.querySelector('.barang-id-select');
    var list=picker.querySelector('.barang-picker-list');
    function selectedText(){
      var opt=select.options[select.selectedIndex];
      return select.value && opt ? opt.text : '';
    }
    function openList(){
      document.querySelectorAll('.barang-picker.is-open').forEach(function(p){
        if(p!==picker){p.classList.remove('is-open');var l=p.querySelector('.barang-picker-list');if(l)l.style.display='none';}
      });
      picker.classList.add('is-open');
      list.style.display='block';
    }
    function closeList(){
      picker.classList.remove('is-open');
      list.style.display='none';
    }
    function render(){
      var q=input.value.toLowerCase().trim(), matches=[];
      Array.prototype.forEach.call(select.options,function(opt){
        if(opt.value && (!q || opt.text.toLowerCase().indexOf(q)!==-1 || opt.value.toLowerCase().indexOf(q)!==-1)) matches.push(opt);
      });
      list.innerHTML='';
      if(!matches.length){
        var empty=document.createElement('div');empty.className='list-group-item barang-empty';empty.textContent='Barang tidak ditemukan';list.appendChild(empty);
      } else {
        matches.forEach(function(opt){
          var item=document.createElement('button');item.type='button';item.className='list-group-item list-group-item-action'+(opt.value===select.value?' active':'');
          item.textContent=opt.text;
          item.addEventListener('mousedown',function(ev){ev.preventDefault();select.value=opt.value;input.value=opt.text;input.setCustomValidity('');closeList();});
          list.appendChild(item);
        });
      }
      openList();
    }
    input.value=selectedText();
    input.addEventListener('focus',function(){input.value='';render();});
    input.addEventListener('click',function(){if(list.style.display==='none'){input.value='';render();}});
    input.addEventListener('input',function(){select.value='';input.setCustomValidity('Pilih salah satu barang dari daftar.');render();});
    input.addEventListener('keydown',function(ev){
      if(ev.key==='Escape'){closeList();input.value=selectedText();}
      if(ev.key==='Enter' && list.style.display!=='none'){
        ev.preventDefault();var first=list.querySelector('button');if(first)first.dispatchEvent(new MouseEvent('mousedown',{bubbles:true}));
      }
    });
    input.addEventListener('blur',function(){
      window.setTimeout(function(){
        if(!select.value){input.value='';input.setCustomValidity('Pilih salah satu barang dari daftar.');}
        else {input.value=selectedText();input.setCustomValidity('');}
        closeList();
      },120);
    });
    if(select.value){input.setCustomValidity('');}
  }
  function initAll(){document.querySelectorAll('.out-row').forEach(initBarangPicker);}
  initAll();
  document.getElementById('addOut').onclick=function(){
    var first=document.querySelector('.out-row');
    var x=first.cloneNode(true);
    x.querySelector('.barang-picker').removeAttribute('data-ready');
    x.querySelector('.barang-picker-input').value='';
    x.querySelector('.barang-picker-list').innerHTML='';
    x.querySelector('.barang-picker-list').style.display='none';
    x.querySelector('select').selectedIndex=0;
    x.querySelector('input[name="jumlah[]"]').value='';
    document.getElementById('outItems').appendChild(x);
    initBarangPicker(x);
  };
  document.addEventListener('click',function(e){
    if(e.target.classList.contains('remove')){
      var rows=document.querySelectorAll('.out-row');
      if(rows.length>1)e.target.closest('.out-row').remove();
    } else if(!e.target.closest('.barang-picker')){
      document.querySelectorAll('.barang-picker.is-open').forEach(function(p){p.classList.remove('is-open');});
      document.querySelectorAll('.barang-picker-list').forEach(function(list){list.style.display='none';});
    }
  });
})();
</script>
<?php include __DIR__.'/../views/footer.php';?>
