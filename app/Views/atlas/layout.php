<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="ATLAS - Adaptive Task, Life & Activity System">
    <meta name="theme-color" content="#172b4d">
    <title><?= esc($judul ?? 'ATLAS') ?> | ATLAS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0/dist/css/adminlte.min.css" rel="stylesheet">
    <style>
        :root{--atlas-navy:#172b4d;--atlas-blue:#24466d;--atlas-cyan:#32b8cf;--atlas-surface:#f3f6fa}
        body{background:var(--atlas-surface)}
        .app-header,.app-sidebar{background:var(--atlas-navy)!important}
        .app-sidebar .brand-link,.app-sidebar .nav-link{color:#eaf2fb}
        .app-sidebar .nav-link.active{background:rgba(50,184,207,.18);color:#fff}
        .brand-text{font-weight:700;letter-spacing:.12em}
        .atlas-accent{color:var(--atlas-cyan)}
        .atlas-card{border:0;border-radius:1rem;box-shadow:0 8px 28px rgba(23,43,77,.07)}
        .atlas-icon{width:58px;height:58px;display:grid;place-items:center;border-radius:16px;font-size:1.6rem}
        @media(max-width:575.98px){.content-header h1{font-size:1.35rem}}
    </style>
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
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
                <li class="nav-item">
                    <a class="nav-link text-white" href="<?= site_url('workspace') ?>" title="Ganti workspace"><i class="bi bi-arrow-left-right"></i></a>
                </li>
                <li class="nav-item">
                    <form action="<?= site_url('keluar') ?>" method="post" class="m-0">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-outline-light">Keluar</button>
                    </form>
                </li>
            </ul>
        </div>
    </nav>
    <aside class="app-sidebar shadow" data-bs-theme="dark">
        <div class="sidebar-brand">
            <a href="<?= site_url('/') ?>" class="brand-link text-decoration-none"><span class="brand-text">ATLAS<span class="atlas-accent">.</span></span></a>
        </div>
        <div class="sidebar-wrapper">
            <nav class="mt-2">
                <ul class="nav sidebar-menu flex-column" role="menu">
                    <li class="nav-item">
                        <a href="<?= site_url('/') ?>" class="nav-link active"><i class="nav-icon bi bi-grid-1x2"></i><p>Beranda</p></a>
                    </li>
                    <li class="nav-header">PENGELOLAAN</li>
                    <li class="nav-item"><a href="<?= site_url('pengguna') ?>" class="nav-link"><i class="nav-icon bi bi-people"></i><p>Manajemen Pengguna</p></a></li>
                    <li class="nav-header">WORKSPACE</li>
                    <li class="nav-item">
                        <a href="<?= site_url('home') ?>" class="nav-link"><i class="nav-icon bi bi-house-door"></i><p>HOME</p></a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= site_url('office') ?>" class="nav-link"><i class="nav-icon bi bi-briefcase"></i><p>OFFICE</p></a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= site_url('workspace') ?>" class="nav-link"><i class="nav-icon bi bi-arrow-left-right"></i><p>Ganti Workspace</p></a>
                    </li>
                </ul>
            </nav>
        </div>
    </aside>
    <main class="app-main">
        <div class="app-content-header"><div class="container-fluid"><h3 class="mb-0"><?= esc($judul ?? 'Beranda') ?></h3></div></div>
        <div class="app-content"><div class="container-fluid"><?= $this->renderSection('konten') ?></div></div>
    </main>
    <footer class="app-footer small text-secondary"><strong>ATLAS</strong> &copy; <?= date('Y') ?>. Adaptive Task, Life & Activity System.</footer>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0/dist/js/adminlte.min.js"></script>
</body>
</html>
