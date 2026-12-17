<?php
require_once __DIR__ . '/../app/helpers.php';
require_login();
$pdo = db();
$p = $pdo->query("SELECT * FROM profil_instansi WHERE id=1")->fetch();
if (!$p) {
    $pdo->exec("INSERT INTO profil_instansi (id,nama_pemda,nama_dinas,alamat,kepala_dinas,nip_kepala,pengelola,nip_pengelola) VALUES (1,'','','','','','','')");
    $p = $pdo->query("SELECT * FROM profil_instansi WHERE id=1")->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    require_role('Administrator');

    $data = array(
        'nama_pemda' => trim(isset($_POST['nama_pemda']) ? $_POST['nama_pemda'] : ''),
        'nama_dinas' => trim(isset($_POST['nama_dinas']) ? $_POST['nama_dinas'] : ''),
        'alamat' => trim(isset($_POST['alamat']) ? $_POST['alamat'] : ''),
        'kepala_dinas' => trim(isset($_POST['kepala_dinas']) ? $_POST['kepala_dinas'] : ''),
        'nip_kepala' => trim(isset($_POST['nip_kepala']) ? $_POST['nip_kepala'] : ''),
        'pengelola' => trim(isset($_POST['pengelola']) ? $_POST['pengelola'] : ''),
        'nip_pengelola' => trim(isset($_POST['nip_pengelola']) ? $_POST['nip_pengelola'] : '')
    );

    if ($data['nama_pemda'] === '' || $data['nama_dinas'] === '') {
        flash('danger', 'Nama Pemerintah Daerah dan Nama Dinas wajib diisi.');
        redirect(url('profil.php?edit=1'));
    }

    $before = json_encode($p);
    $stmt = $pdo->prepare("UPDATE profil_instansi SET nama_pemda=?,nama_dinas=?,alamat=?,kepala_dinas=?,nip_kepala=?,pengelola=?,nip_pengelola=? WHERE id=1");
    $stmt->execute(array(
        $data['nama_pemda'], $data['nama_dinas'], $data['alamat'],
        $data['kepala_dinas'], $data['nip_kepala'], $data['pengelola'], $data['nip_pengelola']
    ));

    $after = $pdo->query("SELECT * FROM profil_instansi WHERE id=1")->fetch();
    audit('Memperbarui Profil Instansi', $before, json_encode($after));
    flash('success', 'Profil instansi berhasil diperbarui.');
    redirect(url('profil.php'));
}

$edit = isset($_GET['edit']) && $_GET['edit'] === '1' && has_role('Administrator');
include __DIR__ . '/../views/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h3 class="mb-1">Profil Instansi</h3>
        <div class="text-muted small">Informasi instansi yang digunakan pada aplikasi dan dokumen cetak.</div>
    </div>
    <?php if (has_role('Administrator')): ?>
        <?php if ($edit): ?>
            <a href="<?=e(url('profil.php'))?>" class="btn btn-outline-secondary"><i class="bi bi-x-circle"></i> Batal</a>
        <?php else: ?>
            <a href="<?=e(url('profil.php?edit=1'))?>" class="btn btn-primary"><i class="bi bi-pencil-square"></i> Edit / Update Profil</a>
        <?php endif; ?>
    <?php endif; ?>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white fw-semibold"><i class="bi bi-building"></i> Data Instansi</div>
    <div class="card-body">
        <?php if ($edit): ?>
        <form method="post" class="row g-3" autocomplete="off">
            <?=csrf_field()?>
            <div class="col-md-6">
                <label class="form-label">Nama Pemerintah Daerah <span class="text-danger">*</span></label>
                <input name="nama_pemda" class="form-control" maxlength="200" required value="<?=e($p['nama_pemda'])?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Nama Dinas <span class="text-danger">*</span></label>
                <input name="nama_dinas" class="form-control" maxlength="200" required value="<?=e($p['nama_dinas'])?>">
            </div>
            <div class="col-12">
                <label class="form-label">Alamat</label>
                <textarea name="alamat" class="form-control" rows="3" maxlength="1000"><?=e($p['alamat'])?></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label">Kepala Dinas</label>
                <input name="kepala_dinas" class="form-control" maxlength="150" value="<?=e($p['kepala_dinas'])?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">NIP Kepala Dinas</label>
                <input name="nip_kepala" class="form-control" maxlength="50" value="<?=e($p['nip_kepala'])?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Pengelola Persediaan</label>
                <input name="pengelola" class="form-control" maxlength="150" value="<?=e($p['pengelola'])?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">NIP Pengelola</label>
                <input name="nip_pengelola" class="form-control" maxlength="50" value="<?=e($p['nip_pengelola'])?>">
            </div>
            <div class="col-12 d-flex gap-2 pt-2">
                <button type="submit" class="btn btn-success"><i class="bi bi-save"></i> Simpan Perubahan</button>
                <a href="<?=e(url('profil.php'))?>" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
        <?php else: ?>
        <div class="row g-3">
            <div class="col-md-6"><div class="small text-muted">Nama Pemerintah Daerah</div><div class="fw-semibold"><?=e($p['nama_pemda'])?></div></div>
            <div class="col-md-6"><div class="small text-muted">Nama Dinas</div><div class="fw-semibold"><?=e($p['nama_dinas'])?></div></div>
            <div class="col-12"><div class="small text-muted">Alamat</div><div><?=nl2br(e($p['alamat']))?></div></div>
            <div class="col-md-6"><div class="small text-muted">Kepala Dinas</div><div><?=e($p['kepala_dinas'])?></div></div>
            <div class="col-md-6"><div class="small text-muted">NIP Kepala Dinas</div><div><?=e($p['nip_kepala'])?></div></div>
            <div class="col-md-6"><div class="small text-muted">Pengelola Persediaan</div><div><?=e($p['pengelola'])?></div></div>
            <div class="col-md-6"><div class="small text-muted">NIP Pengelola</div><div><?=e($p['nip_pengelola'])?></div></div>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/../views/footer.php'; ?>
