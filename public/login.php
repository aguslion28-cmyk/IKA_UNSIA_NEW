<?php
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../app/auth.php';
if (auth()) redirect(url('index.php'));
$error = null;
$opds = db_master()->query("SELECT id,kode_opd,nama_opd FROM opds WHERE is_active=1 ORDER BY nama_opd")->fetchAll();
$selectedOpd = isset($_POST['opd_id']) ? (int)$_POST['opd_id'] : 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        if (login_user(trim(isset($_POST['username']) ? $_POST['username'] : ''), isset($_POST['password']) ? $_POST['password'] : '', $selectedOpd)) {
            redirect(url('index.php'));
        }
        $error = 'Login gagal. Untuk akun pegawai, gunakan NIP yang terdaftar sebagai username dan password awal.';
    } catch (Exception $e) {
        $error = 'Login gagal. Database OPD belum tersedia atau konfigurasi belum benar.';
    }
}
?>
<!doctype html><html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, user-scalable=yes">
<meta name="theme-color" content="#0d3b66"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes">
<link rel="manifest" href="<?=e(url('manifest.webmanifest'))?>"><title>Login - <?=e(APP_NAME)?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="<?=url('assets/css/app.css')?>?v=<?=filemtime(__DIR__ . '/assets/css/app.css')?>" rel="stylesheet"></head>
<body class="login-page"><div class="login-card">
<div class="text-center mb-4">
<div class="brand-mark brand-mark-logo"><img src="<?=url('assets/images/logo-ppu.png')?>" alt="Logo Kabupaten Penajam Paser Utara" width="68" height="68" style="width:68px;height:68px;object-fit:contain;"></div>
<h4 class="mt-3 mb-1"><?=e(APP_NAME)?></h4>
<small class="text-muted">Administrasi Persediaan Pemerintah</small>
</div>
<?php if($error): ?><div class="alert alert-danger"><?=e($error)?></div><?php endif; ?>
<form method="post" autocomplete="on"><?=csrf_field()?>
<div class="mb-3"><label class="form-label">Pilih OPD</label><select name="opd_id" class="form-select"><option value="">-- Pilih OPD --</option><?php foreach($opds as $o):?><option value="<?=$o['id']?>" <?=$selectedOpd===(int)$o['id']?'selected':''?>><?=e($o['nama_opd'])?></option><?php endforeach;?></select><div class="form-text">Akun pengguna OPD wajib memilih OPD sesuai hak aksesnya.</div></div>
<div class="mb-3"><label class="form-label">Username / NIP Pegawai</label><input name="username" class="form-control" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus></div>
<div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" autocomplete="current-password" required></div>
<button class="btn btn-primary w-100">Masuk</button></form>
<div class="small text-muted mt-2 text-center">Copyrigth By 4905@Diskominfo PPU</div>
</div></body></html>