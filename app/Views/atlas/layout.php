<?php $sakuBaimanAktif = str_starts_with(uri_string(), 'home/saku-baiman'); $atlasHomeAktif = session()->get('workspace_kode') === 'HOME'; ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="ATLAS - Adaptive Task, Life & Activity System">
    <meta name="theme-color" content="#172b4d">
    <?php if ($atlasHomeAktif): ?><link rel="manifest" href="<?= base_url('home/manifest.webmanifest') ?>"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"><?php endif; ?>
    <meta name="csrf-name" content="<?= esc(csrf_token()) ?>">
    <meta name="csrf-hash" content="<?= esc(csrf_hash()) ?>">
    <title><?= esc($judul ?? 'ATLAS') ?> | ATLAS</title>
    <script>
    (function () {
        try {
            var tema = localStorage.getItem('atlas-tema') || 'auto';
            var efektif = tema === 'auto' ? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light') : tema;
            document.documentElement.setAttribute('data-bs-theme', efektif);
            document.documentElement.setAttribute('data-atlas-tema', tema);
        } catch (e) {
            document.documentElement.setAttribute('data-bs-theme', 'light');
            document.documentElement.setAttribute('data-atlas-tema', 'auto');
        }
    })();
    </script>
    <link href="<?= base_url('assets/adminlte/css/adminlte.min.css') ?>?v=4.10.4" rel="stylesheet">
    <link href="<?= base_url('assets/bootstrap-icons/bootstrap-icons.min.css') ?>?v=1.13.2" rel="stylesheet">
    <?php if ($atlasHomeAktif): ?><link rel="apple-touch-icon" href="<?= base_url('assets/img/logo.png') ?>"><?php endif; ?>
    <link href="<?= base_url('assets/overlayscrollbars/css/overlayscrollbars.min.css') ?>?v=2.17.1" rel="stylesheet">
    <link href="<?= base_url('assets/sweetalert2/sweetalert2.min.css') ?>?v=11.26.26" rel="stylesheet">
    <?php if ($atlasHomeAktif): ?><link href="<?= base_url('assets/css/atlas-home-mobile.css') ?>?v=1.0.1" rel="stylesheet"><?php endif; ?>
    <?php if ($sakuBaimanAktif): ?>
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
        <link href="<?= base_url('assets/css/saku-baiman.css') ?>?v=1.0.0" rel="stylesheet">
    <?php endif; ?>
    <style>
        :root{
            --atlas-navy:#172b4d;
            --atlas-blue:#24466d;
            --atlas-cyan:#32b8cf;
            --atlas-surface:#f3f6fa;
            --lte-sidebar-width:284px;
            --lte-sidebar-width-collapsed:4.6rem;
        }
        body{background:var(--atlas-surface)}
        .atlas-profile-trigger{display:grid;place-items:center;width:42px;height:42px;padding:0;border:1px solid rgba(255,255,255,.28);border-radius:50%;background:rgba(255,255,255,.10);transition:transform .2s ease,background .2s ease,box-shadow .2s ease}
        .atlas-profile-trigger:hover{transform:translateY(-2px);background:rgba(255,255,255,.18);box-shadow:0 5px 16px rgba(0,0,0,.18)}
        .atlas-profile-avatar{display:grid;place-items:center;width:34px;height:34px;border-radius:50%;background:linear-gradient(145deg,#39bfd0,#16869e);color:#fff;font-size:.78rem;font-weight:800;letter-spacing:.03em}
        .atlas-profile-menu{min-width:225px;border-radius:1rem;background:#fff}
        .atlas-profile-menu .dropdown-item{font-size:.88rem;color:#34465c}
        .atlas-profile-menu .dropdown-item:hover{background:#eef7fb}
        .atlas-password-modal{border:1px solid rgba(50,184,207,.18);border-radius:1.15rem;box-shadow:0 22px 65px rgba(23,43,77,.22)}
        .atlas-password-eyebrow{color:#218ba5;letter-spacing:.12em}
        #formUbahPassword .form-control,#formUbahPassword .input-group-text{min-height:44px;border-color:#dce5ef}
        #formUbahPassword .form-control:focus{border-color:#32b8cf;box-shadow:0 0 0 .2rem rgba(50,184,207,.13)}
        [data-bs-theme="dark"] .atlas-profile-menu{background:#293546;color:#e5ebf3}
        [data-bs-theme="dark"] .atlas-profile-menu .text-dark,[data-bs-theme="dark"] .atlas-profile-menu .dropdown-item{color:#e5ebf3!important}
        [data-bs-theme="dark"] .atlas-profile-menu .dropdown-item:hover{background:#3a4a60}
        [data-bs-theme="dark"] .atlas-password-modal{background:#293546;color:#e5ebf3}
        [data-bs-theme="dark"] .atlas-password-modal .modal-title{color:#f2f6fb}
        [data-bs-theme="dark"] #formUbahPassword .form-control,[data-bs-theme="dark"] #formUbahPassword .input-group-text{background:#202a37;color:#e5ebf3;border-color:#46566b}
        .app-header{background:#172f50!important}
        .app-sidebar{
            width:var(--lte-sidebar-width)!important;
            background:linear-gradient(180deg,#17385f 0%,#1d4b76 100%)!important;
            color:#e9f1fa;
            box-shadow:5px 0 22px rgba(12,31,55,.12);
        }
        .app-sidebar .sidebar-brand{background:rgba(9,28,51,.16);border-bottom:1px solid rgba(255,255,255,.09)}
        .app-sidebar .brand-link{min-height:62px;display:flex;align-items:center;padding:0 1.25rem;color:#fff!important}
        .app-sidebar .brand-text{font-size:1.12rem;font-weight:800;letter-spacing:.045em}
        .app-sidebar .sidebar-wrapper{padding:0 .55rem .8rem}
        .app-sidebar .nav-header{
            padding:.95rem .9rem .45rem;
            color:#9fb7d1!important;
            font-size:.67rem;
            font-weight:800;
            letter-spacing:.13em;
        }
        .app-sidebar .nav-link{
            display:flex;
            align-items:center;
            min-height:43px;
            margin:.13rem 0;
            padding:.62rem .82rem;
            border:1px solid transparent;
            border-radius:.7rem;
            color:#d5e2f0!important;
            font-size:.88rem;
            font-weight:500;
            transition:background-color .2s ease,border-color .2s ease,color .2s ease,box-shadow .2s ease;
        }
        .app-sidebar .nav-link .nav-icon{
            width:1.55rem;
            margin-right:.55rem;
            color:#b8cde2;
            font-size:1rem;
            text-align:center;
            transition:transform .2s ease,color .2s ease;
        }
        .app-sidebar .nav-link p{
            display:flex;
            align-items:center;
            flex:1;
            margin:0;
            color:inherit;
            transition:transform .2s ease;
        }
        .app-sidebar .nav-link:hover{
            color:#fff!important;
            background:rgba(255,255,255,.105);
            border-color:rgba(255,255,255,.075);
        }
        .app-sidebar .nav-link:hover p{transform:translateX(-4px)}
        .app-sidebar .nav-link:hover .nav-icon{color:#fff;transform:translateX(-2px)}
        .app-sidebar .nav-link.active{
            color:#fff!important;
            background:rgba(255,255,255,.14)!important;
            border-color:rgba(255,255,255,.08);
            box-shadow:inset 3px 0 0 #e4c77e,0 5px 14px rgba(8,25,46,.10);
            font-weight:700;
        }
        .app-sidebar .nav-link.active .nav-icon{color:#fff}
        .app-sidebar .nav-link .nav-arrow{color:#a9bfd6;transition:transform .2s ease}
        .app-sidebar .menu-open > .nav-link .nav-arrow{transform:rotate(90deg)}
        .app-sidebar .nav-treeview{
            position:relative;
            margin:.18rem 0 .48rem 1.05rem;
            padding:.15rem 0 .15rem .62rem;
            border-left:1px solid rgba(197,220,241,.23);
        }
        .app-sidebar .nav-treeview .nav-link{
            min-height:39px;
            margin:.12rem 0;
            padding:.52rem .72rem;
            border-radius:.62rem;
            color:#c5d5e6!important;
            font-size:.83rem;
        }
        .app-sidebar .nav-treeview .nav-link .nav-icon{font-size:.86rem;color:#9fb9d3}
        .app-sidebar .nav-treeview .nav-link:hover p{transform:translateX(-3px)}
        .app-sidebar .nav-treeview .nav-link.active{
            background:rgba(255,255,255,.13)!important;
            box-shadow:inset 2px 0 0 #e4c77e;
            color:#fff!important;
        }
        .app-sidebar .nav-treeview .nav-treeview{margin-left:.7rem}
        @media(max-width:991.98px){
            :root{--lte-sidebar-width:284px}
        }
        body{background:var(--atlas-surface)}
        .app-header,.app-sidebar{background:var(--atlas-navy)!important}
        .app-sidebar .brand-link,.app-sidebar .nav-link{color:#eaf2fb}
        .app-sidebar .nav-link.active{background:rgba(50,184,207,.18);color:#fff}
        .brand-text{font-weight:700;letter-spacing:.12em}
        .atlas-accent{color:var(--atlas-cyan)}
        .atlas-card{border:0;border-radius:1rem;box-shadow:0 8px 28px rgba(23,43,77,.07)}
        .atlas-icon{width:58px;height:58px;display:grid;place-items:center;border-radius:16px;font-size:1.6rem}
        .atlas-heading-icon{width:38px;height:38px;display:grid;place-items:center;border-radius:12px;background:#e8f8fb;color:#168ca4}
        .atlas-table thead th{background:#f6f8fb;color:#607086;font-size:.75rem;text-transform:uppercase;letter-spacing:.045em;font-weight:700;border:0;padding:1rem .75rem}
        .atlas-table tbody td{padding:.9rem .75rem;border-color:#edf1f5}
        .avatar-inisial{width:40px;height:40px;display:grid;place-items:center;border-radius:13px;background:linear-gradient(145deg,#e2f6fa,#dce7f5);color:#24466d;font-weight:700}
        .atlas-toast{border:0;border-radius:14px;box-shadow:0 12px 35px rgba(23,43,77,.18);min-width:min(360px,calc(100vw - 2rem))}
        .atlas-form-card .form-control,.atlas-form-card .form-select{border-radius:10px;padding:.65rem .85rem}
        .permission-option{cursor:pointer;background:#fff;transition:all .18s ease}
        .permission-option:hover{border-color:#32b8cf!important;background:#f5fcfd}
        .permission-option:has(input:checked){border-color:#32b8cf!important;background:#effafd}
        [data-bs-theme="dark"] body{background:#1b222d;color:#e5ebf3}
        [data-bs-theme="dark"] .app-main{background:#1b222d;color:#e5ebf3}
        [data-bs-theme="dark"] .card,[data-bs-theme="dark"] .atlas-card{background:#252f3d;color:#e5ebf3;border-color:#39485b}
        [data-bs-theme="dark"] .card-header,[data-bs-theme="dark"] .card-footer,[data-bs-theme="dark"] .bg-white{background:#2d3949!important;color:#e5ebf3!important;border-color:#3b4a5d!important}
        [data-bs-theme="dark"] .text-dark,[data-bs-theme="dark"] .item-judul,[data-bs-theme="dark"] .agenda-list-title{color:#e5ebf3!important}
        [data-bs-theme="dark"] .text-secondary,[data-bs-theme="dark"] .item-meta,[data-bs-theme="dark"] .agenda-list-meta{color:#b5c0ce!important}
        [data-bs-theme="dark"] .form-control,[data-bs-theme="dark"] .form-select,[data-bs-theme="dark"] .input-group-text{background-color:#202a37;color:#e5ebf3;border-color:#46566b}
        [data-bs-theme="dark"] .form-control::placeholder{color:#9aa8b9}
        [data-bs-theme="dark"] .table{--bs-table-color:#e5ebf3;--bs-table-bg:transparent;--bs-table-border-color:#3b4a5d}
        [data-bs-theme="dark"] .dropdown-menu{--bs-dropdown-bg:#293546;--bs-dropdown-color:#e5ebf3;--bs-dropdown-link-color:#e5ebf3;--bs-dropdown-link-hover-bg:#3a4a60;--bs-dropdown-border-color:#46566b}
        [data-bs-theme="dark"] .tugas-card,[data-bs-theme="dark"] .item-pohon,[data-bs-theme="dark"] .agenda-list-item{background:#2b3747!important;color:#e5ebf3;border-color:#43536a!important}
        [data-bs-theme="dark"] .item-anak{border-left-color:#46566b}
        [data-bs-theme="dark"] #kalender-agenda .fc{color:#e5ebf3;--fc-border-color:#435168;--fc-page-bg-color:#252f3d;--fc-neutral-bg-color:#303d4e;--fc-list-event-hover-bg-color:#35445a;--fc-today-bg-color:rgba(50,184,207,.13)}
        [data-bs-theme="dark"] #kalender-agenda .fc-toolbar-title,[data-bs-theme="dark"] #kalender-agenda .fc-col-header-cell-cushion,[data-bs-theme="dark"] #kalender-agenda .fc-daygrid-day-number{color:#e5ebf3!important}
        [data-bs-theme="dark"] .atlas-toast{background:#293546;color:#e5ebf3}
        @media(max-width:575.98px){.content-header h1{font-size:1.35rem}.atlas-table{min-width:850px}}
    </style>
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary<?= $atlasHomeAktif ? ' atlas-home-mobile' : '' ?>">
<div class="app-wrapper">
    <nav class="app-header navbar navbar-expand border-bottom">
        <div class="container-fluid">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Buka atau tutup menu"><i class="bi bi-list fs-4"></i></a>
                </li>
                <li class="nav-item d-none d-sm-block"><span class="nav-link fw-semibold text-white">Adaptive Task, Life & Activity System</span></li>
            </ul>
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item d-none d-md-block">
                    <span class="nav-link text-white small"><i class="bi bi-circle-fill text-success me-1"></i><?= esc(session()->get('workspace_nama') ?? 'ATLAS') ?></span>
                </li>
                <?php if (session()->get('workspace_kode') === 'OFFICE'): ?>
                <li class="nav-item dropdown">
                    <button class="btn nav-link text-white position-relative" id="tombolNotifikasi" data-bs-toggle="dropdown" aria-expanded="false" title="Notifikasi">
                        <i class="bi bi-bell fs-5"></i>
                        <span id="jumlahNotifikasi" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none">0</span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end p-0 shadow border-0 mt-2" style="width:min(360px, calc(100vw - 2rem));" aria-labelledby="tombolNotifikasi">
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                            <strong>Notifikasi</strong>
                            <button type="button" class="btn btn-link btn-sm text-decoration-none p-0" id="tandaiSemuaNotifikasi">Tandai semua dibaca</button>
                        </div>
                        <div id="daftarNotifikasiNavbar" class="list-group list-group-flush" style="max-height:360px;overflow:auto">
                            <div class="text-center text-secondary small py-4">Memuat notifikasi...</div>
                        </div>
                        <div class="border-top px-3 py-2 text-center small text-secondary">Notifikasi terbaru</div>
                    </div>
                </li>
                <?php endif ?>
                <li class="nav-item dropdown">
                    <button class="btn nav-link text-white" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Tampilan" aria-label="Pilih tema tampilan"><i class="bi bi-circle-half fs-5"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li><h6 class="dropdown-header">Tema tampilan</h6></li>
                        <li><button class="dropdown-item d-flex align-items-center gap-2" type="button" data-atlas-tema-pilih="light"><i class="bi bi-sun"></i> Terang <i class="bi bi-check ms-auto d-none" data-tema-centang="light"></i></button></li>
                        <li><button class="dropdown-item d-flex align-items-center gap-2" type="button" data-atlas-tema-pilih="dark"><i class="bi bi-moon-stars"></i> Gelap <i class="bi bi-check ms-auto d-none" data-tema-centang="dark"></i></button></li>
                        <li><button class="dropdown-item d-flex align-items-center gap-2" type="button" data-atlas-tema-pilih="auto"><i class="bi bi-circle-half"></i> Otomatis <i class="bi bi-check ms-auto d-none" data-tema-centang="auto"></i></button></li>
                    </ul>
                </li>
                <li class="nav-item">
                    <button class="btn nav-link text-white" type="button" id="atlasFullscreen" title="Layar penuh" aria-label="Aktifkan layar penuh"><i class="bi bi-fullscreen fs-5"></i></button>
                </li>
                <?php if (in_array(session()->get('workspace_kode'), ['HOME', 'OFFICE'], true)): ?>
                <li class="nav-item">
                    <button type="button" class="btn nav-link text-white" data-bs-toggle="modal" data-bs-target="#modalGantiWorkspace" title="Pindah ke workspace <?= session()->get('workspace_kode') === 'OFFICE' ? 'HOME' : 'OFFICE' ?>" aria-label="Pindah workspace">
                        <i class="bi bi-arrow-left-right fs-5"></i>
                    </button>
                </li>
                <li class="nav-item">
                    <form action="<?= site_url('workspace/keluar') ?>" method="post" class="m-0">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn nav-link text-white" title="Keluar dari workspace" aria-label="Keluar workspace">
                            <i class="bi bi-box-arrow-up-right fs-5"></i>
                        </button>
                    </form>
                </li>
                <?php endif; ?>
                <?php
                    $namaProfil = trim((string) (session()->get('nama_lengkap') ?? 'Pengguna ATLAS'));
                    $bagianNama = preg_split('/\\s+/', $namaProfil) ?: [];
                    $inisialProfil = strtoupper(mb_substr($bagianNama[0] ?? 'A', 0, 1) . (isset($bagianNama[1]) ? mb_substr($bagianNama[1], 0, 1) : ''));
                ?>
                <li class="nav-item dropdown ms-2">
                    <button class="atlas-profile-trigger" type="button" id="atlasProfilMenu" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Buka menu profil"><span class="atlas-profile-avatar"><?= esc($inisialProfil) ?></span></button>
                    <div class="dropdown-menu dropdown-menu-end atlas-profile-menu shadow-lg border-0 p-2 mt-2" aria-labelledby="atlasProfilMenu">
                        <div class="px-3 py-2 border-bottom mb-2"><div class="fw-bold text-dark"><?= esc($namaProfil) ?></div><div class="small text-secondary"><?= esc(session()->get('nama_pengguna') ?? '') ?></div></div>
                        <button type="button" class="dropdown-item rounded-3 py-2" data-bs-toggle="modal" data-bs-target="#modalPinHomeAkun"><i class="bi bi-shield-lock me-2"></i>Atur PIN Home</button>
                        <button type="button" class="dropdown-item rounded-3 py-2" data-bs-toggle="modal" data-bs-target="#modalUbahPassword"><i class="bi bi-key me-2"></i>Ubah Password</button>
                        <div class="dropdown-divider"></div>
                        <form action="<?= site_url('keluar') ?>" method="post" class="m-0"><?= csrf_field() ?><button type="submit" class="dropdown-item rounded-3 py-2 text-danger"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button></form>
                    </div>
                </li>
            </ul>
        </div>
    </nav>
    <?php if (in_array(session()->get('workspace_kode'), ['HOME', 'OFFICE'], true)): ?>
    <aside class="app-sidebar shadow" data-bs-theme="dark">
        <div class="sidebar-brand">
            <a href="<?= site_url('/') ?>" class="brand-link text-decoration-none"><span class="brand-text">ATLAS<span class="atlas-accent">.</span></span></a>
        </div>
        <div class="sidebar-wrapper">
            <nav class="mt-2">
                                <?php
                    $layananIzinMenu = new \App\Libraries\LayananHakAkses();
                    $penggunaMenuId = (int) session()->get('pengguna_id');
                    $workspaceMenuId = (int) session()->get('workspace_id');
                    $bolehMenu = static fn(string $kode): bool => $layananIzinMenu->boleh($penggunaMenuId, $workspaceMenuId, $kode);
                    $pemilikMenu = db_connect()->table('pengguna_workspace pw')
                        ->join('peran r', 'r.id = pw.peran_id')
                        ->where('pw.pengguna_id', $penggunaMenuId)
                        ->where('r.kode_peran', 'PEMILIK')
                        ->countAllResults() > 0;
                ?>
                    <ul class="nav sidebar-menu flex-column" role="menu">
                    <li class="nav-item">
                        <a href="<?= site_url('/') ?>" class="nav-link active"><i class="nav-icon bi bi-grid-1x2"></i><p>Beranda</p></a>
                    </li>
                    <?php if (session()->get('workspace_kode') === 'HOME'): ?>
                    <li class="nav-header">Module Home</li>

                    <?php if ($bolehMenu('keuangan.lihat')): ?>
                    <li class="nav-header">Saku Baiman</li>
                    <?php
                    $menuSakuBaiman = [
                        ['url' => 'home/saku-baiman', 'label' => 'Dashboard', 'ikon' => 'bi-columns-gap', 'path' => 'home/saku-baiman'],
                        ['url' => 'home/saku-baiman/transaksi', 'label' => 'Transaksi', 'ikon' => 'bi-arrow-left-right', 'path' => 'home/saku-baiman/transaksi'],
                        ['url' => 'home/saku-baiman/tabungan', 'label' => 'Tabungan', 'ikon' => 'bi-piggy-bank', 'path' => 'home/saku-baiman/tabungan'],
                        ['url' => 'home/saku-baiman/pemasukan-tetap', 'label' => 'Pemasukan Tetap', 'ikon' => 'bi-calendar-plus', 'path' => 'home/saku-baiman/pemasukan-tetap'],
                        ['url' => 'home/saku-baiman/pengeluaran-tetap', 'label' => 'Pengeluaran Tetap', 'ikon' => 'bi-calendar-check', 'path' => 'home/saku-baiman/pengeluaran-tetap'],
                        ['url' => 'home/saku-baiman/penutupan-buku', 'label' => 'Penutupan Buku', 'ikon' => 'bi-journal-check', 'path' => 'home/saku-baiman/penutupan-buku'],
                        ['url' => 'home/saku-baiman/laporan', 'label' => 'Laporan', 'ikon' => 'bi-bar-chart-line', 'path' => 'home/saku-baiman/laporan'],
                    ];
                    ?>
                    <?php foreach ($menuSakuBaiman as $item): ?>
                    <?php $aktifSaku = trim(uri_string(), '/') === $item['path'] || ($item['path'] !== 'home/saku-baiman' && str_starts_with(trim(uri_string(), '/'), $item['path'] . '/')); ?>
                    <li class="nav-item"><a href="<?= site_url($item['url']) ?>" class="nav-link<?= $aktifSaku ? ' active' : '' ?>"><i class="nav-icon bi <?= esc($item['ikon']) ?>"></i><p><?= esc($item['label']) ?></p></a></li>
                    <?php endforeach ?>
                    <?php endif ?>

                    <?php if ($bolehMenu('keuangan.lihat')): ?>
                    <li class="nav-header">Rekening</li>
                    <li class="nav-item"><a href="<?= site_url('home/saku-baiman/rekening') ?>" class="nav-link<?= str_starts_with(trim(uri_string(), '/'), 'home/saku-baiman/rekening') ? ' active' : '' ?>"><i class="nav-icon bi bi-bank"></i><p>Rekening</p></a></li>
                    <?php endif ?>

                    <?php if ($bolehMenu('belanja.lihat')): ?>
                    <li class="nav-header">Belanja</li>
                    <li class="nav-item"><a href="<?= site_url('home/daftar-belanja') ?>" class="nav-link<?= str_starts_with(trim(uri_string(), '/'), 'home/daftar-belanja') ? ' active' : '' ?>"><i class="nav-icon bi bi-cart-check"></i><p>Daftar Belanja</p></a></li>
                    <?php endif ?>

                    <?php if ($bolehMenu('rapor.lihat')): ?>
                    <?php $raporDashboardAktif = trim(uri_string(), '/') === 'home/rapor'; $raporKelolaAktif = trim(uri_string(), '/') === 'home/rapor/kelola'; ?>
                    <li class="nav-header">Rapor</li>
                    <li class="nav-item"><a href="<?= site_url('home/rapor') ?>" class="nav-link<?= $raporDashboardAktif ? ' active' : '' ?>"><i class="nav-icon bi bi-speedometer2"></i><p>Dashboard</p></a></li>
                    <li class="nav-item"><a href="<?= site_url('home/rapor/kelola') ?>" class="nav-link<?= $raporKelolaAktif ? ' active' : '' ?>"><i class="nav-icon bi bi-folder2-open"></i><p>Kelola Rapor</p></a></li>
                    <?php endif ?>
                    <?php endif ?>
                    <?php if (session()->get('workspace_kode') === 'OFFICE'): ?>
                    <li class="nav-header">MODUL OFFICE</li>
                    <?php if ($bolehMenu('agenda.lihat')): ?>
                    <li class="nav-item"><a href="<?= site_url('office/agenda') ?>" class="nav-link"><i class="nav-icon bi bi-calendar3"></i><p>Agenda</p></a></li>
                    <?php endif ?>
                    <?php if ($bolehMenu('tugas.lihat')): ?>
                    <li class="nav-item"><a href="<?= site_url('office/tugas') ?>" class="nav-link"><i class="nav-icon bi bi-list-check"></i><p>Tugas</p></a></li>
                    <?php endif ?>
                    <?php if ($bolehMenu('realisasi.lihat')): ?>
                    <?php $segmenAktif = trim(uri_string(), '/'); $realisasiAktif = str_starts_with($segmenAktif, 'office/realisasi-keuangan') || $segmenAktif === 'office/riwayat-perubahan'; ?>
                    <li class="nav-item<?= $realisasiAktif ? ' menu-open' : '' ?>">
                        <a href="#" class="nav-link<?= $realisasiAktif ? ' active' : '' ?>" data-lte-toggle="treeview" aria-expanded="<?= $realisasiAktif ? 'true' : 'false' ?>">
                            <i class="nav-icon bi bi-cash-stack"></i>
                            <p>Realisasi Keuangan <i class="nav-arrow bi bi-chevron-right"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item"><a href="<?= site_url('office/realisasi-keuangan') ?>" class="nav-link<?= $segmenAktif === 'office/realisasi-keuangan' ? ' active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Data Realisasi</p></a></li>
                            <?php if ($bolehMenu('realisasi.impor')): ?><li class="nav-item"><a href="<?= site_url('office/realisasi-keuangan/impor') ?>" class="nav-link<?= $segmenAktif === 'office/realisasi-keuangan/impor' ? ' active' : '' ?>"><i class="nav-icon bi bi-file-earmark-arrow-up"></i><p>Impor DPA / DPPA</p></a></li><?php endif ?>
                            <li class="nav-item"><a href="<?= site_url('office/realisasi-keuangan/arsip') ?>" class="nav-link<?= str_starts_with($segmenAktif, 'office/realisasi-keuangan/arsip') ? ' active' : '' ?>"><i class="nav-icon bi bi-archive"></i><p>Arsip DPA</p></a></li>
                            <li class="nav-item"><a href="<?= site_url('office/riwayat-perubahan') ?>" class="nav-link<?= $segmenAktif === 'office/riwayat-perubahan' ? ' active' : '' ?>"><i class="nav-icon bi bi-clock-history"></i><p>Riwayat Perubahan</p></a></li>
                        </ul>
                    </li>
                    <?php endif ?>
                    <?php if ($bolehMenu('saving.lihat')): ?>
                    <li class="nav-item"><a href="<?= site_url('office/saving') ?>" class="nav-link<?= str_starts_with(trim(uri_string(), '/'), 'office/saving') ? ' active' : '' ?>"><i class="nav-icon bi bi-wallet2"></i><p>Saving</p></a></li>
                    <?php endif ?>
                    <?php endif ?>
                    <?php if (session()->get('workspace_kode') === 'HOME'): ?>
                    <?php $sakuBaimanAktifMenu = str_starts_with(trim(uri_string(), '/'), 'home/saku-baiman'); ?>
                    <li class="nav-header">PENGATURAN</li>
                    <li class="nav-item<?= $sakuBaimanAktifMenu ? ' menu-open' : '' ?>">
                        <a href="#" class="nav-link<?= $sakuBaimanAktifMenu ? ' active' : '' ?>" data-lte-toggle="treeview" aria-expanded="<?= $sakuBaimanAktifMenu ? 'true' : 'false' ?>">
                            <i class="nav-icon bi bi-wallet2"></i><p>Saku Baiman <i class="nav-arrow bi bi-chevron-right"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item"><a href="<?= site_url('home/saku-baiman/kategori') ?>" class="nav-link<?= str_starts_with(trim(uri_string(), '/'), 'home/saku-baiman/kategori') ? ' active' : '' ?>"><i class="nav-icon bi bi-tags"></i><p>Kategori</p></a></li>
                            <li class="nav-item"><a href="<?= site_url('home/saku-baiman/anggaran') ?>" class="nav-link<?= str_starts_with(trim(uri_string(), '/'), 'home/saku-baiman/anggaran') ? ' active' : '' ?>"><i class="nav-icon bi bi-wallet"></i><p>Anggaran</p></a></li>
                        </ul>
                    </li>
                    <?php endif ?>
                    <?php if (session()->get('workspace_kode') === 'OFFICE' && $pemilikMenu): ?>
                    <li class="nav-header">PENGATURAN</li>
                    <?php endif ?>
                    <?php if ($pemilikMenu): ?>
                    <li class="nav-item"><a href="<?= site_url('peran-hak-akses') ?>" class="nav-link<?= str_starts_with(trim(uri_string(), '/'), 'peran-hak-akses') ? ' active' : '' ?>"><i class="nav-icon bi bi-shield-lock"></i><p>Peran dan Hak Akses</p></a></li>
                    <li class="nav-item"><a href="<?= site_url('pengguna') ?>" class="nav-link<?= str_starts_with(trim(uri_string(), '/'), 'pengguna') ? ' active' : '' ?>"><i class="nav-icon bi bi-people"></i><p>Manajemen Pengguna</p></a></li>
                    <?php endif ?>
                    <?php if (session()->get('workspace_kode') === 'OFFICE'): ?>
                    <?php if ($bolehMenu('agenda.lihat')): ?>
                    <li class="nav-item"><a href="<?= site_url('office/agenda/jenis') ?>" class="nav-link"><i class="nav-icon bi bi-tags"></i><p>Master Jenis Agenda</p></a></li>
                    <?php endif ?>
                    <?php if ($bolehMenu('petugas.lihat')): ?>
                    <li class="nav-item"><a href="<?= site_url('office/petugas') ?>" class="nav-link"><i class="nav-icon bi bi-person-badge"></i><p>Master Petugas</p></a></li>
                    <?php endif ?>
                    <?php endif ?>
                </ul>
            </nav>
        </div>
    </aside>
    <?php endif; ?>
    <main class="app-main">
        <?php if (uri_string() !== 'workspace'): ?><div class="app-content-header"><div class="container-fluid"><h3 class="mb-0"><?= esc($judul ?? 'Beranda') ?></h3></div></div><?php endif; ?>
        <div class="app-content"><div class="container-fluid"><?php if ($sakuBaimanAktif): ?><div class="saku-baiman-shell"><?= $this->renderSection('konten') ?></div><?php else: ?><?= $this->renderSection('konten') ?><?php endif; ?></div></div>
    </main>
    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index:1090">
        <?php foreach (['pesan_sukses' => 'success', 'pesan_gagal' => 'danger', 'pesan_info' => 'info'] as $kunci => $jenis): ?>
            <?php if ($isiPesan = session()->getFlashdata($kunci)): ?>
                <div class="toast atlas-toast align-items-center mb-2" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="4500">
                    <div class="d-flex">
                        <div class="toast-body d-flex align-items-center gap-2">
                            <i class="bi bi-<?= $jenis === 'success' ? 'check-circle-fill text-success' : ($jenis === 'danger' ? 'x-circle-fill text-danger' : 'info-circle-fill text-primary') ?> fs-5"></i>
                            <span><?= esc($isiPesan) ?></span>
                        </div>
                        <button type="button" class="btn-close me-3 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
                    </div>
                </div>
            <?php endif ?>
        <?php endforeach ?>
    </div>

    <?php if (in_array(session()->get('workspace_kode'), ['HOME', 'OFFICE'], true)): ?>
    <div class="modal fade" id="modalGantiWorkspace" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content rounded-4 border-0 shadow"><form action="<?= site_url('workspace/ganti') ?>" method="post"><?= csrf_field() ?><div class="modal-header border-0"><h5 class="modal-title fw-bold">Pindah Workspace</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div><div class="modal-body"><p class="mb-0 text-secondary">Anda akan berpindah ke <strong><?= session()->get('workspace_kode') === 'OFFICE' ? 'Home Workspace' : 'Office Workspace' ?></strong>.</p><?php if (session()->get('workspace_kode') === 'OFFICE'): ?><div class="mt-3"><label for="pinHomePindah" class="form-label fw-semibold">PIN Home</label><input type="password" class="form-control form-control-lg text-center" id="pinHomePindah" name="pin_home" inputmode="numeric" pattern="[0-9]+" autocomplete="off" required></div><?php endif; ?></div><div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Lanjutkan</button></div></form></div></div></div>
    <?php endif; ?>
    <div class="modal fade" id="modalPinHomeAkun" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content atlas-password-modal"><form action="<?= site_url('akun/pin-home') ?>" method="post"><?= csrf_field() ?><div class="modal-header border-0"><div><div class="small fw-bold text-uppercase atlas-password-eyebrow">Keamanan Akun</div><h5 class="modal-title fw-bold">Atur PIN Home</h5><p class="small text-secondary mb-0">PIN 6 digit ini melindungi akses ke Home Workspace dan PWA ATLAS Home.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div><div class="modal-body"><div class="mb-3"><label class="form-label fw-semibold" for="passwordAkunPin">Password Akun</label><input class="form-control" type="password" id="passwordAkunPin" name="password_akun" autocomplete="current-password" required></div><div class="mb-3"><label class="form-label fw-semibold" for="pinHomeBaru">PIN Home</label><input class="form-control" type="password" id="pinHomeBaru" name="pin_home" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="new-password" required></div><div><label class="form-label fw-semibold" for="konfirmasiPinHome">Ulangi PIN Home</label><input class="form-control" type="password" id="konfirmasiPinHome" name="konfirmasi_pin_home" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="new-password" required></div><p class="small text-secondary mt-3 mb-0">Demi keamanan, masukkan password akun untuk menyimpan atau mengganti PIN.</p></div><div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan PIN</button></div></form></div></div></div>
    <div class="modal fade" id="modalUbahPassword" tabindex="-1" aria-labelledby="judulModalUbahPassword" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content atlas-password-modal"><form id="formUbahPassword" action="<?= site_url('akun/ubah-password') ?>" method="post">
<?= csrf_field() ?>
<div class="modal-header border-0 pb-1"><div><div class="small fw-bold text-uppercase atlas-password-eyebrow">Keamanan Akun</div><h5 class="modal-title fw-bold" id="judulModalUbahPassword">Ubah Password</h5><p class="text-secondary small mb-0">Perbarui password untuk menjaga keamanan akun ATLAS.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
<div class="modal-body pt-3"><div class="mb-3"><label for="passwordLama" class="form-label fw-semibold">Password Lama</label><div class="input-group"><span class="input-group-text"><i class="bi bi-lock"></i></span><input type="password" class="form-control" id="passwordLama" name="password_lama" autocomplete="current-password" required></div></div>
<div class="mb-2"><label for="passwordBaru" class="form-label fw-semibold">Password Baru</label><div class="input-group"><span class="input-group-text"><i class="bi bi-shield-lock"></i></span><input type="password" class="form-control" id="passwordBaru" name="password_baru" autocomplete="new-password" required></div></div><div id="pesanUbahPassword" class="small mt-3 d-none" role="alert"></div></div>
<div class="modal-footer border-0 pt-0"><button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary rounded-3 px-3" id="tombolSimpanPassword"><i class="bi bi-check2-circle me-1"></i>Simpan Password</button></div></form></div></div></div>
    <footer class="app-footer small text-secondary"><strong>ATLAS</strong> &copy; <?= date('Y') ?>. Adaptive Task, Life & Activity System.</footer>
</div>
<script src="<?= base_url('assets/bootstrap/js/bootstrap.bundle.min.js') ?>?v=5.3.9"></script>
<script src="<?= base_url('assets/overlayscrollbars/js/overlayscrollbars.browser.es6.min.js') ?>?v=2.17.1"></script>
<script src="<?= base_url('assets/adminlte/js/adminlte.min.js') ?>?v=4.10.4"></script>
<script src="<?= base_url('assets/sweetalert2/sweetalert2.all.min.js') ?>?v=11.26.26"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.toast').forEach(function (elemen) {
        bootstrap.Toast.getOrCreateInstance(elemen).show();
    });

    function terapkanTemaATLAS(pilihan) {
        const efektif = pilihan === 'auto' ? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light') : pilihan;
        document.documentElement.setAttribute('data-bs-theme', efektif);
        document.documentElement.setAttribute('data-atlas-tema', pilihan);
        try { localStorage.setItem('atlas-tema', pilihan); } catch (e) {}
        document.querySelectorAll('[data-tema-centang]').forEach(function (ikon) {
            ikon.classList.toggle('d-none', ikon.dataset.temaCentang !== pilihan);
        });
    }
    const temaAwal = document.documentElement.getAttribute('data-atlas-tema') || 'auto';
    terapkanTemaATLAS(temaAwal);
    document.querySelectorAll('[data-atlas-tema-pilih]').forEach(function (tombol) {
        tombol.addEventListener('click', function () { terapkanTemaATLAS(this.dataset.atlasTemaPilih); });
    });
    if (window.matchMedia) {
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function () {
            if ((document.documentElement.getAttribute('data-atlas-tema') || 'auto') === 'auto') terapkanTemaATLAS('auto');
        });
    }

    const tombolFullscreen = document.getElementById('atlasFullscreen');
    if (tombolFullscreen) {
        const perbaruiFullscreen = function () {
            const aktif = Boolean(document.fullscreenElement);
            tombolFullscreen.innerHTML = aktif ? '<i class="bi bi-fullscreen-exit fs-5"></i>' : '<i class="bi bi-fullscreen fs-5"></i>';
            tombolFullscreen.title = aktif ? 'Keluar dari layar penuh' : 'Layar penuh';
            tombolFullscreen.setAttribute('aria-label', tombolFullscreen.title);
        };
        tombolFullscreen.addEventListener('click', async function () {
            try {
                if (document.fullscreenElement) await document.exitFullscreen();
                else await document.documentElement.requestFullscreen();
            } catch (error) {
                if (window.Swal) Swal.fire({icon:'warning',title:'Layar penuh tidak tersedia',text:'Browser tidak mengizinkan mode layar penuh pada halaman ini.'});
            }
        });
        document.addEventListener('fullscreenchange', perbaruiFullscreen);
        perbaruiFullscreen();
    }

    const tombolNotifikasi = document.getElementById('tombolNotifikasi');
    if (tombolNotifikasi) {
        const daftar = document.getElementById('daftarNotifikasiNavbar');
        const badge = document.getElementById('jumlahNotifikasi');
        const urlData = '<?= site_url('office/notifikasi/data') ?>';
        const urlJumlah = '<?= site_url('office/notifikasi/jumlah') ?>';
        const urlBaca = '<?= site_url('office/notifikasi') ?>';
        const urlBacaSemua = '<?= site_url('office/notifikasi/baca-semua') ?>';

        function perbaruiToken(data) {
            if (data.csrf_hash) document.querySelector('meta[name="csrf-hash"]').content = data.csrf_hash;
        }
        function perbaruiBadge(jumlah) {
            badge.textContent = jumlah;
            badge.classList.toggle('d-none', Number(jumlah) < 1);
        }
        function ambilToken() {
            const nama = document.querySelector('meta[name="csrf-name"]').content;
            const hash = document.querySelector('meta[name="csrf-hash"]').content;
            return [nama, hash];
        }
        async function muatNotifikasi() {
            try {
                const respons = await fetch(urlData, {headers: {'X-Requested-With': 'XMLHttpRequest'}});
                const hasil = await respons.json();
                if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Gagal memuat notifikasi.');
                perbaruiBadge(hasil.jumlah_belum_dibaca || 0);
                daftar.replaceChildren();
                if (!hasil.data.length) {
                    const kosong = document.createElement('div');
                    kosong.className = 'text-center text-secondary small py-4';
                    kosong.textContent = 'Belum ada notifikasi.';
                    daftar.appendChild(kosong);
                    return;
                }
                hasil.data.forEach(function (item) {
                    const tombol = document.createElement('button');
                    tombol.type = 'button';
                    tombol.className = 'list-group-item list-group-item-action text-start px-3 py-3' + (Number(item.status_baca) === 0 ? ' bg-light' : '');
                    const judul = document.createElement('div');
                    judul.className = 'fw-semibold small';
                    judul.textContent = item.judul;
                    const pesan = document.createElement('div');
                    pesan.className = 'small text-secondary text-truncate';
                    pesan.textContent = item.pesan;
                    const waktu = document.createElement('div');
                    waktu.className = 'small text-secondary mt-1';
                    waktu.textContent = item.dibuat_pada;
                    tombol.append(judul, pesan, waktu);
                    tombol.addEventListener('click', function () { tandaiDibaca(item.id, item.url_tujuan); });
                    daftar.appendChild(tombol);
                });
            } catch (error) {
                daftar.textContent = 'Notifikasi tidak dapat dimuat. Periksa koneksi Anda.';
            }
        }
        async function tandaiDibaca(id, tujuan) {
            try {
                const [nama, hash] = ambilToken();
                const data = new URLSearchParams();
                data.append(nama, hash);
                const respons = await fetch(urlBaca + '/' + encodeURIComponent(id) + '/baca', {
                    method: 'POST', headers: {'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded'}, body: data
                });
                const hasil = await respons.json();
                perbaruiToken(hasil);
                if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Gagal memperbarui notifikasi.');
                perbaruiBadge(hasil.jumlah_belum_dibaca || 0);
                if (tujuan) {
                    const alamat = new URL(tujuan, window.location.origin);
                    if (alamat.origin === window.location.origin) window.location.assign(alamat.href);
                }
                muatNotifikasi();
            } catch (error) {
                daftar.textContent = error.message || 'Notifikasi gagal diperbarui.';
            }
        }
        document.getElementById('tandaiSemuaNotifikasi').addEventListener('click', async function () {
            try {
                const [nama, hash] = ambilToken();
                const data = new URLSearchParams();
                data.append(nama, hash);
                const respons = await fetch(urlBacaSemua, {
                    method: 'POST', headers: {'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded'}, body: data
                });
                const hasil = await respons.json();
                perbaruiToken(hasil);
                if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Gagal memperbarui notifikasi.');
                perbaruiBadge(0);
                muatNotifikasi();
            } catch (error) {
                daftar.textContent = error.message || 'Notifikasi gagal diperbarui.';
            }
        });
        tombolNotifikasi.addEventListener('show.bs.dropdown', muatNotifikasi);
        async function muatJumlah() {
            try {
                const respons = await fetch(urlJumlah, {headers: {'X-Requested-With': 'XMLHttpRequest'}});
                const hasil = await respons.json();
                if (respons.ok && hasil.berhasil) perbaruiBadge(hasil.jumlah || 0);
            } catch (error) { /* Polling berikutnya akan mencoba kembali. */ }
        }
        muatJumlah();
        window.setInterval(muatJumlah, 30000);
    }

    const formPassword = document.getElementById('formUbahPassword');
    if (formPassword) {
        const tombolSimpan = document.getElementById('tombolSimpanPassword');
        const pesanPassword = document.getElementById('pesanUbahPassword');
        const modalPassword = document.getElementById('modalUbahPassword');
        formPassword.addEventListener('submit', async function (event) {
            event.preventDefault(); pesanPassword.className = 'small mt-3 d-none';
            tombolSimpan.disabled = true; tombolSimpan.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Menyimpan...';
            try {
                const respons = await fetch(formPassword.action, {method:'POST',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},body:new FormData(formPassword)});
                const hasil = await respons.json();
                if (hasil.csrf_hash) {
                    document.querySelector('meta[name="csrf-hash"]').content = hasil.csrf_hash;
                    const namaToken = document.querySelector('meta[name="csrf-name"]').content;
                    const inputToken = formPassword.querySelector('input[name="' + namaToken + '"]');
                    if (inputToken) inputToken.value = hasil.csrf_hash;
                }
                if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Password gagal diperbarui.');
                pesanPassword.textContent = hasil.pesan || 'Password berhasil diperbarui.'; pesanPassword.className = 'small mt-3 text-success'; formPassword.reset();
                window.setTimeout(function(){bootstrap.Modal.getOrCreateInstance(modalPassword).hide();pesanPassword.className='small mt-3 d-none';if(window.Swal)Swal.fire({toast:true,position:'top-end',icon:'success',title:hasil.pesan||'Password berhasil diperbarui.',showConfirmButton:false,timer:2800});},800);
            } catch(error) {pesanPassword.textContent=error.message||'Terjadi kesalahan jaringan.';pesanPassword.className='small mt-3 text-danger';}
            finally {tombolSimpan.disabled=false;tombolSimpan.innerHTML='<i class="bi bi-check2-circle me-1"></i>Simpan Password';}
        });
    }

    document.querySelectorAll('[data-konfirmasi]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (form.dataset.konfirmasiDisetujui === 'ya') return;
            event.preventDefault();
            Swal.fire({
                title: form.dataset.konfirmasi || 'Konfirmasi tindakan',
                text: form.dataset.konfirmasiTeks || 'Apakah Anda yakin ingin melanjutkan?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: form.dataset.konfirmasiAksi || 'Ya, lanjutkan',
                cancelButtonText: 'Batal',
                confirmButtonColor: form.dataset.konfirmasiWarna || '#24466d',
                cancelButtonColor: '#6c757d',
                reverseButtons: true,
                focusCancel: true,
                customClass: { popup: 'rounded-4', confirmButton: 'rounded-3 px-3', cancelButton: 'rounded-3 px-3' }
            }).then(function (hasil) {
                if (hasil.isConfirmed) {
                    form.dataset.konfirmasiDisetujui = 'ya';
                    form.requestSubmit();
                }
            });
        });
    });
});
</script>

<?php if ($atlasHomeAktif): ?>
<nav class="atlas-home-bottom-nav" aria-label="Navigasi ATLAS Home">
    <a href="<?= site_url('home/saku-baiman') ?>" class="<?= uri_string()==='home/saku-baiman'?'is-active':'' ?>"><i class="bi bi-grid-1x2"></i><span>Dashboard</span></a>
    <a href="<?= site_url('home/saku-baiman/transaksi') ?>" class="<?= str_starts_with(uri_string(),'home/saku-baiman/transaksi')?'is-active':'' ?>"><i class="bi bi-receipt"></i><span>Transaksi</span></a>
    <button type="button" class="nav-quick" data-bs-toggle="modal" data-bs-target="#atlasQuickExpenseModal"><span class="quick-circle"><i class="bi bi-plus-lg"></i></span><span>Pengeluaran</span></button>
    <a href="<?= site_url('home/saku-baiman/tabungan') ?>" class="<?= str_starts_with(uri_string(),'home/saku-baiman/tabungan')?'is-active':'' ?>"><i class="bi bi-wallet2"></i><span>Tabungan</span></a>
    <button type="button" data-bs-toggle="modal" data-bs-target="#atlasHomeMoreModal"><i class="bi bi-grid-3x3"></i><span>Lainnya</span></button>
</nav>

<div class="modal fade" id="atlasHomeMoreModal" tabindex="-1" aria-hidden="true">
 <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 rounded-4 shadow">
  <div class="modal-header"><h5 class="modal-title fw-bold">Menu ATLAS Home</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
  <div class="modal-body"><div class="atlas-home-more-grid">
   <a href="<?= site_url('home/saku-baiman/rekening') ?>"><i class="bi bi-bank"></i>Rekening</a>
   <a href="<?= site_url('home/daftar-belanja') ?>"><i class="bi bi-basket"></i>Belanja</a>
   <a href="<?= site_url('home/saku-baiman/pemasukan-tetap') ?>"><i class="bi bi-calendar-plus"></i>Pemasukan Tetap</a>
   <a href="<?= site_url('home/saku-baiman/pengeluaran-tetap') ?>"><i class="bi bi-calendar-minus"></i>Pengeluaran Tetap</a>
   <a href="<?= site_url('home/saku-baiman/penutupan-buku') ?>"><i class="bi bi-journal-check"></i>Penutupan Buku</a>
   <a href="<?= site_url('home/saku-baiman/laporan') ?>"><i class="bi bi-bar-chart-line"></i>Laporan</a>
   <a href="<?= site_url('home/rapor') ?>"><i class="bi bi-mortarboard"></i>Rapor</a>
   <a href="<?= site_url('home/pwa/perangkat') ?>"><i class="bi bi-phone"></i>Perangkat PWA</a>
  </div>
  <button type="button" id="atlasInstallPwa" class="btn btn-outline-primary w-100 mb-2" hidden><i class="bi bi-download me-2"></i>Pasang ATLAS Home</button>
  </div>
 </div></div>
</div>

<div class="modal fade atlas-quick-expense" id="atlasQuickExpenseModal" tabindex="-1" aria-labelledby="atlasQuickExpenseTitle" aria-hidden="true">
 <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
  <div class="modal-header"><div><div class="small text-white-50">CATAT CEPAT</div><h5 class="modal-title" id="atlasQuickExpenseTitle">Tambah Pengeluaran</h5></div><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
  <form id="atlasQuickExpenseForm" action="<?= site_url('home/saku-baiman/transaksi/quick-store') ?>" data-data-url="<?= site_url('home/saku-baiman/transaksi/quick-data') ?>" method="post">
   <div class="modal-body">
    <?= csrf_field() ?><input type="hidden" name="_quick_input" value="1"><input type="hidden" name="type" value="expense">
    <div class="mb-3"><label class="form-label fw-semibold" for="atlasQuickAmount">Nominal (Rp)</label><input class="form-control amount-field" id="atlasQuickAmount" type="number" name="items[0][amount]" min="1" step="1" inputmode="numeric" placeholder="0" required></div>
    <div class="mb-3"><label class="form-label fw-semibold" for="atlasQuickDate">Tanggal</label><input class="form-control" id="atlasQuickDate" type="date" name="transaction_date" value="<?= date('Y-m-d') ?>" required></div>
    <div class="mb-3"><label class="form-label fw-semibold" for="atlasQuickItem">Nama pengeluaran</label><input class="form-control" id="atlasQuickItem" name="items[0][item_name]" maxlength="150" placeholder="Contoh: Belanja makan" required></div>
    <div class="mb-3"><label class="form-label fw-semibold" for="atlasQuickCategory">Kategori</label><select class="form-select" id="atlasQuickCategory" name="items[0][category_id]" required><option value="">Pilih kategori</option></select></div>
    <div class="mb-3"><label class="form-label fw-semibold" for="atlasQuickSubcategory">Subkategori</label><select class="form-select" id="atlasQuickSubcategory" name="items[0][subcategory_id]" data-items="[]"><option value="">Tanpa subkategori</option></select></div>
    <div><label class="form-label fw-semibold" for="atlasQuickDescription">Keterangan (opsional)</label><textarea class="form-control" id="atlasQuickDescription" name="description" rows="2" placeholder="Tambahkan keterangan"></textarea></div>
   </div>
   <div class="modal-footer border-0 pt-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" id="atlasQuickSubmit" class="btn btn-primary px-4"><i class="bi bi-check2-circle me-2"></i>Simpan Pengeluaran</button></div>
  </form>
 </div></div>
</div>
<script src="<?= base_url('assets/js/atlas-home-mobile.js') ?>?v=1.0.0"></script>
<script>if('serviceWorker' in navigator){window.addEventListener('load',()=>navigator.serviceWorker.register('<?= base_url('home/service-worker.js') ?>',{scope:'<?= base_url('home/') ?>'}).catch(()=>{}));}</script>
<?php endif; ?>

</body>
</html>
