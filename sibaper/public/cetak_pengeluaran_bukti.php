<?php
require_once __DIR__ . '/../app/helpers.php';
require_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    exit('ID permohonan tidak valid.');
}

$pdo = db();
$stmt = $pdo->prepare("SELECT p.*, u.full_name AS petugas_nama, v.full_name AS verifikator_nama FROM pengeluaran p LEFT JOIN users u ON u.id=p.petugas_id LEFT JOIN users v ON v.id=p.verifikator_id WHERE p.id=? LIMIT 1");
$stmt->execute(array($id));
$trx = $stmt->fetch();
if (!$trx) {
    http_response_code(404);
    exit('Data permohonan tidak ditemukan.');
}
if (has_role('User/Pegawai') && (int)$trx['pegawai_id'] !== (int)auth()['pegawai_id']) {
    http_response_code(403);
    exit('Akses ditolak. Anda hanya dapat mencetak bukti transaksi milik sendiri.');
}

$detail = $pdo->prepare("SELECT d.*, b.kode_barang, b.nama_barang, b.satuan FROM pengeluaran_detail d JOIN barang b ON b.id=d.barang_id WHERE d.pengeluaran_id=? ORDER BY d.id ASC");
$detail->execute(array($id));
$items = $detail->fetchAll();

$profil = profil_instansi();

$totalQty = 0;
foreach ($items as $item) $totalQty += (int)$item['jumlah'];

function tanggal_indo($tanggal) {
    $bulan = array('', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
    $p = explode('-', $tanggal);
    if (count($p) !== 3) return $tanggal;
    return (int)$p[2] . ' ' . $bulan[(int)$p[1]] . ' ' . $p[0];
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Bukti Permohonan - <?=e($trx['nomor_pengeluaran'])?></title>
<style>
*{box-sizing:border-box} body{font-family:Arial,Helvetica,sans-serif;color:#111;background:#eee;margin:0;padding:24px;font-size:13px}.sheet{background:#fff;width:210mm;min-height:297mm;margin:0 auto;padding:18mm 16mm;box-shadow:0 0 8px rgba(0,0,0,.18)}
.header{text-align:center;border-bottom:3px solid #111;padding-bottom:10px;margin-bottom:18px}.header .pemda{font-size:17px;font-weight:bold}.header .dinas{font-size:19px;font-weight:bold}.header .alamat{font-size:11px;margin-top:4px}.title{text-align:center;font-size:18px;font-weight:bold;text-decoration:underline;margin:14px 0 4px}.subtitle{text-align:center;font-size:12px;margin-bottom:18px}.meta{width:100%;border-collapse:collapse;margin-bottom:14px}.meta td{padding:4px 2px;vertical-align:top}.meta .label{width:130px}.items{width:100%;border-collapse:collapse;margin-top:10px}.items th,.items td{border:1px solid #222;padding:7px}.items th{background:#f0f0f0;text-align:center}.items .no{width:35px;text-align:center}.items .qty{width:70px;text-align:center}.total{font-weight:bold}.note{margin-top:16px}.sign{width:100%;margin-top:42px;border-collapse:collapse}.sign td{width:50%;text-align:center;vertical-align:top}.sign .space{height:65px}.line{display:inline-block;min-width:190px;border-bottom:1px solid #111;padding-bottom:2px;font-weight:bold}.small{font-size:11px}.toolbar{width:210mm;margin:0 auto 12px;display:flex;gap:8px}.btn{display:inline-block;padding:8px 13px;border:1px solid #777;background:#fff;color:#111;text-decoration:none;border-radius:4px;cursor:pointer}.btn-primary{background:#0d6efd;color:#fff;border-color:#0d6efd}.btn-secondary{background:#6c757d;color:#fff;border-color:#6c757d}
@media print{body{background:#fff;padding:0}.sheet{width:auto;min-height:auto;margin:0;box-shadow:none;padding:10mm 12mm}.toolbar{display:none}@page{size:A4;margin:10mm}}
</style>
</head>
<body>
<div class="toolbar"><button class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button><button class="btn btn-secondary" onclick="window.close()">Tutup</button></div>
<div class="sheet">
<div class="header">
<div class="pemda"><?=e(profil_value('nama_pemda','PEMERINTAH DAERAH'))?></div>
<div class="dinas"><?=e(profil_value('nama_dinas',APP_NAME))?></div>
<div class="alamat"><?=nl2br(e(profil_value('alamat','')))?></div>
</div>
<div class="title">BUKTI PERMOHONAN PENGAMBILAN / PENGELUARAN ATK</div>
<div class="subtitle">Nomor: <?=e($trx['nomor_pengeluaran'])?></div>
<table class="meta">
<tr><td class="label">Tanggal Permohonan</td><td>: <?=e(tanggal_indo($trx['tanggal']))?></td><td class="label">NIP/NIK</td><td>: <?=e($trx['nip_nik'])?></td></tr>
<tr><td class="label">Nama Pemohon</td><td>: <?=e($trx['nama_pemohon'])?></td><td class="label">Jabatan</td><td>: <?=e($trx['jabatan'])?></td></tr>
<tr><td class="label">Bidang/Bagian</td><td colspan="3">: <?=e($trx['bidang'])?></td></tr>
<tr><td class="label">Keperluan</td><td colspan="3">: <?=e($trx['keperluan'])?></td></tr>
<tr><td class="label">Keterangan</td><td colspan="3">: <?=e($trx['keterangan'])?></td></tr>
</table>
<table class="items">
<thead><tr><th class="no">No.</th><th>Kode Barang</th><th>Nama Barang</th><th class="qty">Jumlah</th><th>Satuan</th></tr></thead>
<tbody>
<?php foreach ($items as $i => $item): ?>
<tr><td class="no"><?=($i+1)?></td><td><?=e($item['kode_barang'])?></td><td><?=e($item['nama_barang'])?></td><td class="qty"><?=e($item['jumlah'])?></td><td><?=e($item['satuan'])?></td></tr>
<?php endforeach; ?>
<tr class="total"><td colspan="3" style="text-align:right">Total Kuantitas</td><td class="qty"><?=e($totalQty)?></td><td></td></tr>
</tbody>
</table>
<div class="note"><b>Status Verifikasi:</b> <?=e($trx['status_verifikasi'])?>. <?php if($trx['status_verifikasi']==='DISETUJUI'): ?>Diverifikasi oleh Administrator: <?=e($trx['verifikator_nama'])?> pada <?=e($trx['verified_at'])?>.<?php else: ?>Dokumen masih menunggu verifikasi Administrator.<?php endif; ?></div>
<table class="sign">
<tr><td>Pemohon,<div class="space"></div><span class="line"><?=e($trx['nama_pemohon'])?></span><br><span class="small"><?=e($trx['nip_nik'])?></span></td><td>Verifikator (Administrator),<div class="space"></div><span class="line"><?=e($trx['verifikator_nama'] ? $trx['verifikator_nama'] : 'Menunggu Verifikasi')?></span><br><span class="small"><?=e($trx['status_verifikasi'])?></span></td></tr>
</table>
<div class="small" style="margin-top:25px">Dicetak pada <?=date('d-m-Y H:i:s')?> WIB melalui Sistem Informasi Persediaan ATK.</div>
</div>
</body>
</html>
