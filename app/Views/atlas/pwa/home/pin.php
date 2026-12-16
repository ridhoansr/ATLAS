<!doctype html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#102e42"><meta name="csrf-name" content="<?= esc(csrf_token()) ?>">
<link rel="manifest" href="<?= base_url('home/manifest.webmanifest') ?>"><link rel="icon" href="<?= base_url('assets/img/logo.png') ?>">
<link href="<?= base_url('assets/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
<link href="<?= base_url('assets/css/atlas-home-pwa.css') ?>?v=1.0.0" rel="stylesheet">
<title><?= esc($judul) ?> | ATLAS</title></head>
<body class="pwa-auth-page">
<main class="pwa-auth-card">
    <div class="pwa-logo"><img src="<?= base_url('assets/img/logo.png') ?>" alt="ATLAS"></div>
    <div class="pwa-eyebrow">PERSONAL WORKSPACE</div><h1>ATLAS <span>HOME</span></h1>
    <p class="pwa-subtitle">Selamat datang kembali, <?= esc($namaPengguna) ?>.</p>
    <?php if (!empty($pesan)): ?><div class="pwa-alert" role="alert"><?= esc($pesan) ?></div><?php endif ?>
    <?php if ($pesanInfo = session()->getFlashdata('pesan_info')): ?><div class="pwa-alert pwa-info" role="status"><?= esc($pesanInfo) ?></div><?php endif ?>
    <form method="post" action="<?= site_url('home/pwa/buka') ?>" autocomplete="off">
        <?= csrf_field() ?>
        <label for="pinHome" class="pwa-label">PIN Home · 6 digit</label>
        <input id="pinHome" class="pwa-pin-input" type="password" name="pin_home" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="one-time-code" required autofocus aria-label="PIN Home enam digit">
        <button class="pwa-primary-button" type="submit">Buka ATLAS Home <i class="bi bi-arrow-right"></i></button>
    </form>
    <div class="pwa-footnote"><i class="bi bi-shield-lock"></i> Perangkat terdaftar · Koneksi aman</div>
</main>
<script>if('serviceWorker' in navigator){window.addEventListener('load',()=>navigator.serviceWorker.register('<?= base_url('home/service-worker.js') ?>',{scope:'<?= base_url('home/') ?>'}).catch(()=>{}));}</script>
</body></html>