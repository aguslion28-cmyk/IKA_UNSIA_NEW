<?php $flash=get_flash(); ?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, user-scalable=yes">
<meta name="theme-color" content="#0d3b66">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<link rel="manifest" href="<?=e(url('manifest.webmanifest'))?>">
<title><?=e(APP_NAME)?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
<link href="<?=url('assets/css/app.css')?>?v=<?=filemtime(__DIR__ . '/../public/assets/css/app.css')?>" rel="stylesheet"><?php $is_dashboard = (basename($_SERVER['SCRIPT_NAME']) === 'index.php'); ?>
</head><body class="<?= $is_dashboard ? 'dashboard-page' : '' ?>">
<nav class="navbar navbar-dark topbar"><div class="container-fluid"><div class="d-flex align-items-center gap-2 topbar-left"><button class="btn btn-outline-light d-lg-none" id="menuBtn"><i class="bi bi-list"></i></button><a href="<?=url('index.php')?>" class="navbar-brand brand-lockup text-decoration-none"><img src="<?=url('assets/images/logo-ppu.png')?>" alt="Logo Kabupaten Penajam Paser Utara" width="50" height="50" class="brand-logo"><span class="brand-divider" aria-hidden="true"></span><span class="brand-text"><span class="brand-gov">Pemerintah Kabupaten Penajam Paser Utara</span><span class="brand-app">Sistem Informasi Persediaan <span class="brand-app-accent">ATK</span></span></span></a></div><div class="d-flex align-items-center gap-2"><button type="button" class="btn btn-sm btn-outline-light d-none" id="installAppBtn"><i class="bi bi-download"></i> Pasang</button><div class="text-white small user-info"><?=e((isset(auth()['full_name']) ? auth()['full_name'] : ''))?> · <?=e((isset(auth()['role_name']) ? auth()['role_name'] : ''))?><?php if(isset(auth()['opd_name'])):?><br><span class="opacity-75"><?=e(auth()['opd_name'])?></span><?php endif;?></div></div></div></nav>
<div class="d-flex"><?php
$menuMasterVisible = menu_policy_visible('barang') || menu_policy_visible('kategori') || menu_policy_visible('bidang') || menu_policy_visible('pegawai');
$menuTransVisible = menu_policy_visible('barang_masuk') || menu_policy_visible('pengeluaran') || menu_policy_visible('opname') || menu_policy_visible('koreksi');
$menuPersediaanVisible = menu_policy_visible('stok') || menu_policy_visible('kartu_stok') || menu_policy_visible('stok_menipis') || menu_policy_visible('barang_habis');
$menuPengaturanVisible = menu_policy_visible('users') || menu_policy_visible('log') || menu_policy_visible('profil');
?>
<aside class="sidebar" id="sidebar">
<?php if(menu_policy_visible('dashboard')):?><a href="<?=url('index.php')?>"><i class="bi bi-speedometer2"></i> Dashboard</a><?php endif;?>
<?php if($menuMasterVisible):?><div class="menu-title">MASTER DATA</div>
<?php if(menu_policy_visible('barang')):?><a href="<?=url('barang.php')?>"><i class="bi bi-box"></i> Barang</a><?php endif;?>
<?php if(menu_policy_visible('kategori')):?><a href="<?=url('kategori.php')?>"><i class="bi bi-tags"></i> Kategori</a><?php endif;?>
<?php if(menu_policy_visible('bidang')):?><a href="<?=url('bidang.php')?>"><i class="bi bi-diagram-3"></i> Bidang</a><?php endif;?>
<?php if(menu_policy_visible('pegawai')):?><a href="<?=url('pegawai.php')?>"><i class="bi bi-people"></i> Pegawai</a><?php endif;?><?php endif;?>
<?php if($menuTransVisible):?><div class="menu-title">TRANSAKSI</div>
<?php if(menu_policy_visible('barang_masuk')):?><a href="<?=url('barang_masuk.php')?>"><i class="bi bi-box-arrow-in-down"></i> Barang Masuk</a><?php endif;?>
<?php if(menu_policy_visible('pengeluaran')):?><a href="<?=url('pengeluaran.php')?>"><i class="bi bi-box-arrow-up"></i> Pengambilan ATK</a><?php endif;?>
<?php if(menu_policy_visible('opname')):?><a href="<?=url('opname.php')?>"><i class="bi bi-clipboard-check"></i> Stock Opname</a><?php endif;?>
<?php if(menu_policy_visible('koreksi')):?><a href="<?=url('koreksi.php')?>"><i class="bi bi-arrow-repeat"></i> Koreksi Stok</a><?php endif;?><?php endif;?>
<?php if($menuPersediaanVisible):?><div class="menu-title">PERSEDIAAN</div>
<?php if(menu_policy_visible('stok')):?><a href="<?=url('stok.php')?>"><i class="bi bi-stack"></i> Stok Saat Ini</a><?php endif;?>
<?php if(menu_policy_visible('kartu_stok')):?><a href="<?=url('kartu_stok.php')?>"><i class="bi bi-card-list"></i> Kartu Stok</a><?php endif;?>
<?php if(menu_policy_visible('stok_menipis')):?><a href="<?=url('stok.php?filter=menipis')?>"><i class="bi bi-exclamation-triangle"></i> Stok Menipis</a><?php endif;?>
<?php if(menu_policy_visible('barang_habis')):?><a href="<?=url('stok.php?filter=habis')?>"><i class="bi bi-x-circle"></i> Barang Habis</a><?php endif;?><?php endif;?>
<?php if(menu_policy_visible('laporan')):?><div class="menu-title">LAPORAN</div><a href="<?=url('laporan.php')?>"><i class="bi bi-file-earmark-bar-graph"></i> Laporan</a><?php endif;?>
<?php if(menu_policy_visible('password')):?><div class="menu-title">AKUN</div><a href="<?=url('password.php')?>"><i class="bi bi-key"></i> Ubah Password</a><?php endif;?>
<?php if($menuPengaturanVisible):?><div class="menu-title">PENGATURAN</div>
<?php if(menu_policy_visible('users')):?><a href="<?=url('users.php')?>"><i class="bi bi-person-gear"></i> User</a><?php endif;?>
<?php if(menu_policy_visible('log')):?><a href="<?=url('log.php')?>"><i class="bi bi-shield-check"></i> Log Aktivitas</a><?php endif;?>
<?php if(menu_policy_visible('profil')):?><a href="<?=url('profil.php')?>"><i class="bi bi-building"></i> Profil Instansi</a><?php endif;?><?php endif;?>
<?php if(is_super_admin()):?><div class="menu-title">SUPER ADMIN</div>
<?php if(menu_policy_visible('menu_policy')):?><a href="<?=url('menu_policy.php')?>"><i class="bi bi-sliders"></i> Kebijakan Tampilan Menu</a><?php endif;?>
<form method="post" action="<?=url('switch_opd.php')?>" class="px-3 pb-2"><?=csrf_field()?><input type="hidden" name="redirect" value="<?=e($_SERVER['REQUEST_URI'])?>"><select name="opd_id" class="form-select form-select-sm mb-2" onchange="this.form.submit()"><?php $switchOpds=db_master()->query("SELECT id,nama_opd FROM opds WHERE is_active=1 ORDER BY nama_opd")->fetchAll(); foreach($switchOpds as $so):?><option value="<?=$so['id']?>" <?=$so['id']==(int)auth()['opd_id']?'selected':''?>><?=e($so['nama_opd'])?></option><?php endforeach;?></select></form><?php endif;?>
<div class="sidebar-logout"><a href="<?=url('logout.php')?>" class="logout-link" onclick="return confirm('Yakin ingin keluar dari SIBAPER?');"><i class="bi bi-box-arrow-right"></i> Keluar</a></div>
<div class="sidebar-copyright text-center small mt-3 px-2" style="color: #8fb0c9; font-size: 11px;">&copy; by 4905@Diskominfo_PPU</div>
</aside><main class="content container-fluid p-4<?= $is_dashboard ? ' dashboard-content' : '' ?>">
<?php if($flash):?><div class="alert alert-<?=e($flash['type'])?> alert-dismissible fade show"><?=e($flash['message'])?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>
