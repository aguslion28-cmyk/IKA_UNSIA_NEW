<?php
require_once __DIR__ . '/../app/helpers.php';
require_role('Administrator','Operator/Pengelola Persediaan');
$pdo = db();
$jenis = isset($_GET['jenis']) ? $_GET['jenis'] : 'stok_akhir';
$awal = isset($_GET['awal']) && $_GET['awal'] !== '' ? $_GET['awal'] : date('Y-m-01');
$akhir = isset($_GET['akhir']) && $_GET['akhir'] !== '' ? $_GET['akhir'] : date('Y-m-d');
$rows = [];

if ($jenis === 'stok_akhir') {
    /*
     * Format laporan mengikuti tabel Excel:
     * Kode | Nama | Satuan | Harga Satuan | Stok Awal | Stok Masuk |
     * Stok Keluar | Stok Akhir | SALDO
     *
     * Stok awal = seluruh mutasi sebelum tanggal awal.
     * Stok masuk/keluar = mutasi dalam periode yang dipilih.
     * Stok akhir = stok awal + masuk - keluar.
     */
    $sql = "
        SELECT
            b.id,
            b.kode_barang,
            b.nama_barang,
            b.satuan,
            b.harga_satuan,
            COALESCE(SUM(CASE WHEN ks.tanggal < ? THEN ks.masuk - ks.keluar ELSE 0 END), 0) AS stok_awal,
            COALESCE(SUM(CASE WHEN ks.tanggal >= ? AND ks.tanggal < DATE_ADD(?, INTERVAL 1 DAY) THEN ks.masuk ELSE 0 END), 0) AS stok_masuk,
            COALESCE(SUM(CASE WHEN ks.tanggal >= ? AND ks.tanggal < DATE_ADD(?, INTERVAL 1 DAY) THEN ks.keluar ELSE 0 END), 0) AS stok_keluar
        FROM barang b
        LEFT JOIN kartu_stok ks ON ks.barang_id = b.id
        WHERE b.is_active = 1
        GROUP BY b.id, b.kode_barang, b.nama_barang, b.satuan, b.harga_satuan
        ORDER BY b.nama_barang ASC
    ";
    $q = $pdo->prepare($sql);
    $q->execute([$awal, $awal, $akhir, $awal, $akhir]);
    $rows = $q->fetchAll();
    foreach ($rows as &$r) {
        $r['stok_awal'] = (int)$r['stok_awal'];
        $r['stok_masuk'] = (int)$r['stok_masuk'];
        $r['stok_keluar'] = (int)$r['stok_keluar'];
        $r['stok_akhir'] = $r['stok_awal'] + $r['stok_masuk'] - $r['stok_keluar'];
        $r['saldo'] = $r['stok_akhir'] * (float)$r['harga_satuan'];
    }
    unset($r);
} elseif ($jenis === 'pengeluaran') {
    $q = $pdo->prepare("SELECT p.tanggal,p.nomor_pengeluaran,p.nama_pemohon,p.bidang,b.kode_barang,b.nama_barang,d.jumlah,b.satuan,d.harga_satuan,d.jumlah*d.harga_satuan total,p.keperluan,u.full_name petugas FROM pengeluaran p JOIN pengeluaran_detail d ON d.pengeluaran_id=p.id JOIN barang b ON b.id=d.barang_id LEFT JOIN users u ON u.id=p.petugas_id WHERE p.tanggal BETWEEN ? AND ? ORDER BY p.tanggal DESC");
    $q->execute([$awal, $akhir]);
    $rows = $q->fetchAll();
} elseif ($jenis === 'masuk') {
    $q = $pdo->prepare("SELECT bm.tanggal_masuk,bm.nomor_transaksi,bm.nomor_dokumen,bm.sumber_barang,b.kode_barang,b.nama_barang,d.jumlah,b.satuan,d.harga_satuan,d.jumlah*d.harga_satuan total,u.full_name petugas FROM barang_masuk bm JOIN barang_masuk_detail d ON d.barang_masuk_id=bm.id JOIN barang b ON b.id=d.barang_id LEFT JOIN users u ON u.id=bm.petugas_id WHERE bm.tanggal_masuk BETWEEN ? AND ? ORDER BY bm.tanggal_masuk DESC");
    $q->execute([$awal, $akhir]);
    $rows = $q->fetchAll();
} elseif ($jenis === 'nilai') {
    $rows = $pdo->query("SELECT k.nama kategori,SUM(b.stok_saat_ini*b.harga_satuan) nilai FROM barang b LEFT JOIN kategori k ON k.id=b.kategori_id WHERE b.is_active=1 GROUP BY k.id,k.nama ORDER BY nilai DESC")->fetchAll();
}

/* Export CSV harus dilakukan sebelum output HTML. */
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $name = 'laporan_' . $jenis . '_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    if ($jenis === 'stok_akhir') {
        fputcsv($out, ['Kode Barang','Nama Barang','Satuan','Harga Satuan','Stok Awal','Stok Masuk','Stok Keluar','Stok Akhir','SALDO']);
        foreach ($rows as $r) {
            fputcsv($out, [$r['kode_barang'],$r['nama_barang'],$r['satuan'],$r['harga_satuan'],$r['stok_awal'],$r['stok_masuk'],$r['stok_keluar'],$r['stok_akhir'],$r['saldo']]);
        }
    } elseif ($rows) {
        fputcsv($out, array_keys($rows[0]));
        foreach ($rows as $r) fputcsv($out, $r);
    }
    fclose($out);
    exit;
}

$profil = profil_instansi();
include __DIR__ . '/../views/header.php';
?>
<style>
.report-excel-wrap{background:#fff;border:1px solid #9aa9b5;border-radius:4px;overflow:auto;box-shadow:0 1px 3px rgba(0,0,0,.08)}
.report-excel{width:100%;min-width:980px;border-collapse:collapse;margin:0;font-size:13px;color:#111}
.report-excel th,.report-excel td{border:1px solid #8f9da8;padding:6px 8px;vertical-align:middle;height:28px}
.report-excel thead th{background:#5b9bd5;color:#fff;font-weight:700;text-align:center;white-space:nowrap}.report-excel thead{display:table-header-group}
.report-excel tbody tr:nth-child(odd){background:#fff}
.report-excel tbody tr:nth-child(even){background:#ddebf7}
.report-excel td.code{white-space:nowrap;text-align:center}
.report-excel td.name{text-align:left}
.report-excel td.center{text-align:center}
.report-excel td.number,.report-excel th.number{text-align:right;font-variant-numeric:tabular-nums}
.report-excel tfoot th{background:#d9eaf7;font-weight:700;border-top:2px solid #6b7d8a}
.laporan-kop-cetak h4,.laporan-kop-cetak h5{margin:2px 0}.laporan-kop-cetak>div{font-size:11px}.laporan-penanda-tangan{display:flex;gap:30px;margin-top:42px;text-align:center;break-inside:avoid;page-break-inside:avoid}.penanda-tangan{width:50%;min-height:135px}.ttd-space{height:65px}.nama-penanda{font-weight:700;text-decoration:underline}.nip-penanda{font-size:11px;margin-top:2px}.report-title{font-size:22px;font-weight:700;margin:0}
.report-subtitle{color:#667781;font-size:13px;margin-top:4px}
.report-filter{border:1px solid #d7dfe5;border-radius:6px;background:#fff}.report-total-last{margin-top:10px;border:1px solid #8f9da8;background:#d9eaf7;padding:8px 10px;font-weight:700;break-inside:avoid;page-break-inside:avoid}.report-total-last table{width:100%;border-collapse:collapse}.report-total-last td{padding:3px 6px}.report-total-last .number{text-align:right}
@media print{
 .report-excel-wrap{border:0;box-shadow:none;overflow:visible}
 .report-excel{min-width:0;font-size:10px}
 .report-excel th,.report-excel td{padding:4px 5px}
 .report-excel thead th{background:#5b9bd5!important;color:#fff!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}
 .report-excel tbody tr:nth-child(even){background:#ddebf7!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}
 .report-title{font-size:16px}.report-subtitle{font-size:10px}.report-total-last{margin-top:8px;border:1px solid #777;background:#eaf2f8!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}
}
</style>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <div>
        <h3 class="report-title">Laporan Persediaan</h3>
        <div class="report-subtitle">Format tabel menyerupai laporan Excel</div>
    </div>
    <div>
        <?php if(has_role('Administrator','Operator/Pengelola Persediaan')): ?><button onclick="window.print()" class="btn btn-outline-secondary no-print">Cetak / PDF</button><?php endif; ?>
        <a href="?jenis=<?=e($jenis)?>&awal=<?=e($awal)?>&akhir=<?=e($akhir)?>&export=csv" class="btn btn-success no-print">Excel (CSV)</a>
    </div>
</div>

<div class="card mb-3 report-filter no-print">
    <div class="card-body">
        <form class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label mb-1">Jenis Laporan</label>
                <select name="jenis" class="form-select">
                    <option value="stok_akhir" <?=$jenis==='stok_akhir'?'selected':''?>>Stok / Persediaan</option>
                    <option value="masuk" <?=$jenis==='masuk'?'selected':''?>>Barang Masuk</option>
                    <option value="pengeluaran" <?=$jenis==='pengeluaran'?'selected':''?>>Pengambilan / Pengeluaran</option>
                    <option value="nilai" <?=$jenis==='nilai'?'selected':''?>>Nilai Persediaan</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label mb-1">Tanggal Awal</label>
                <input type="date" name="awal" value="<?=e($awal)?>" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label mb-1">Tanggal Akhir</label>
                <input type="date" name="akhir" value="<?=e($akhir)?>" class="form-control">
            </div>
            <div class="col-md-2"><button class="btn btn-primary w-100">Tampilkan</button></div>
        </form>
    </div>
</div>

<div class="print-only text-center mb-3 laporan-kop-cetak">
    <h4><?=e(profil_value('nama_pemda','PEMERINTAH DAERAH'))?></h4>
    <h5><?=e(profil_value('nama_dinas',APP_NAME))?></h5>
    <div><?=nl2br(e(profil_value('alamat','')))?></div>
    <h5>LAPORAN PERSEDIAAN ATK</h5>
    <p>Periode <?=e($awal)?> s.d. <?=e($akhir)?></p>
</div>

<?php if ($jenis === 'stok_akhir'): ?>
<?php $totalSaldo = 0; $totalAwal = 0; $totalMasuk = 0; $totalKeluar = 0; $totalAkhir = 0; foreach ($rows as $r) { $totalSaldo += $r['saldo']; $totalAwal += $r['stok_awal']; $totalMasuk += $r['stok_masuk']; $totalKeluar += $r['stok_keluar']; $totalAkhir += $r['stok_akhir']; } ?>
<div class="report-excel-wrap">
<table class="report-excel">
    <thead>
        <tr>
            <th>Kode Barang</th>
            <th>Nama Barang</th>
            <th>Satuan</th>
            <th class="number">Harga Satuan</th>
            <th class="number">Stok Awal</th>
            <th class="number">Stok Masuk</th>
            <th class="number">Stok Keluar</th>
            <th class="number">Stok Akhir</th>
            <th class="number">SALDO</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td class="code"><?=e($r['kode_barang'])?></td>
            <td class="name"><?=e($r['nama_barang'])?></td>
            <td class="center"><?=e($r['satuan'])?></td>
            <td class="number"><?=rupiah($r['harga_satuan'])?></td>
            <td class="number"><?=$r['stok_awal']?></td>
            <td class="number"><?=$r['stok_masuk']?></td>
            <td class="number"><?=$r['stok_keluar']?></td>
            <td class="number"><?=$r['stok_akhir']?></td>
            <td class="number"><?=rupiah($r['saldo'])?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<div class="report-total-last">
<table><tr><td>TOTAL AKUMULASI</td><td class="number">Stok Awal: <?=$totalAwal?></td><td class="number">Masuk: <?=$totalMasuk?></td><td class="number">Keluar: <?=$totalKeluar?></td><td class="number">Stok Akhir: <?=$totalAkhir?></td><td class="number"><?=rupiah($totalSaldo)?></td></tr></table>
</div>

<?php elseif ($jenis === 'nilai'): ?>
<div class="report-excel-wrap"><table class="report-excel"><thead><tr><th>Kategori</th><th class="number">Nilai Persediaan</th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td><?=e(isset($r['kategori']) ? $r['kategori'] : 'Tanpa Kategori')?></td><td class="number"><?=rupiah($r['nilai'])?></td></tr><?php endforeach; ?></tbody></table></div>
<?php else: ?>
<?php $totalQty=0; $totalNilai=0; foreach($rows as $rr){$totalQty+=(int)$rr['jumlah'];$totalNilai+=(float)$rr['total'];} ?>
<div class="report-excel-wrap"><table class="report-excel"><thead><tr><th>Tanggal</th><th>Nomor</th><th>Pemohon / Sumber</th><th>Bidang</th><th>Barang</th><th class="number">Qty</th><th class="number">Harga</th><th class="number">Total</th><th>Keperluan</th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td><?=e(isset($r['tanggal']) ? $r['tanggal'] : $r['tanggal_masuk'])?></td><td><?=e(isset($r['nomor_pengeluaran']) ? $r['nomor_pengeluaran'] : $r['nomor_transaksi'])?></td><td><?=e(isset($r['nama_pemohon']) ? $r['nama_pemohon'] : $r['sumber_barang'])?></td><td><?=e(isset($r['bidang']) ? $r['bidang'] : '')?></td><td><?=e($r['nama_barang'])?></td><td class="number"><?=$r['jumlah']?></td><td class="number"><?=rupiah($r['harga_satuan'])?></td><td class="number"><?=rupiah($r['total'])?></td><td><?=e(isset($r['keperluan']) ? $r['keperluan'] : '')?></td></tr><?php endforeach; ?></tbody></table></div>
<div class="report-total-last"><table><tr><td>TOTAL AKUMULASI</td><td class="number">Jumlah: <?=$totalQty?></td><td class="number">Nilai: <?=rupiah($totalNilai)?></td></tr></table></div>
<?php endif; ?>

<div class="print-only laporan-penanda-tangan">
    <div class="penanda-tangan">
        <div>Mengetahui,</div>
        <div>Kepala Dinas</div>
        <div class="ttd-space"></div>
        <div class="nama-penanda"><?=e(profil_value('kepala_dinas','____________________'))?></div>
        <?php if (trim((string)profil_value('nip_kepala','')) !== ''): ?><div class="nip-penanda">NIP. <?=e(profil_value('nip_kepala',''))?></div><?php endif; ?>
    </div>
    <div class="penanda-tangan">
        <div>Pengelola Persediaan</div>
        <div class="ttd-space"></div>
        <div class="nama-penanda"><?=e(profil_value('pengelola','____________________'))?></div>
        <?php if (trim((string)profil_value('nip_pengelola','')) !== ''): ?><div class="nip-penanda">NIP. <?=e(profil_value('nip_pengelola',''))?></div><?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/../views/footer.php'; ?>
