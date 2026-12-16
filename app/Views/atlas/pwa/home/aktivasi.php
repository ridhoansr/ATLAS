<!doctype html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="theme-color" content="#102e42">
<link rel="manifest" href="<?= base_url('home/manifest.webmanifest') ?>"><link href="<?= base_url('assets/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet"><link href="<?= base_url('assets/css/atlas-home-pwa.css') ?>?v=1.0.0" rel="stylesheet"><title><?= esc($judul) ?> | ATLAS</title></head>
<body class="pwa-auth-page"><main class="pwa-auth-card">
<div class="pwa-logo"><img src="<?= base_url('assets/img/logo.png') ?>" alt="ATLAS"></div><div class="pwa-eyebrow">AKTIVASI PERANGKAT</div><h1>ATLAS <span>HOME</span></h1>
<p class="pwa-subtitle">Halo, <?= esc($namaPengguna) ?>. Daftarkan perangkat ini satu kali agar pembukaan berikutnya cukup menggunakan PIN.</p>
<?php if (!empty($pesan)): ?><div class="pwa-alert" role="alert"><?= esc($pesan) ?></div><?php endif ?>
<form method="post" action="<?= site_url('home/pwa/aktivasi') ?>" autocomplete="off">
<?= csrf_field() ?><label class="pwa-label" for="pinHome">Buat PIN Home (6 digit)</label><input class="pwa-pin-input" id="pinHome" type="password" name="pin_home" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" required>
<label class="pwa-label mt" for="konfirmasiPin">Konfirmasi PIN Home</label><input class="pwa-pin-input" id="konfirmasiPin" type="password" name="konfirmasi_pin_home" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" required>
<button class="pwa-primary-button" type="submit">Aktifkan Perangkat <i class="bi bi-shield-check"></i></button></form>
<div class="pwa-footnote"><i class="bi bi-info-circle"></i> Aktivasi menghubungkan perangkat ini ke akun ATLAS Anda.</div>
<a class="pwa-back-link" href="<?= site_url('home') ?>">Kembali ke HOME</a></main>
<script>if('serviceWorker' in navigator){window.addEventListener('load',()=>navigator.serviceWorker.register('<?= base_url('home/service-worker.js') ?>',{scope:'<?= base_url('home/') ?>'}).catch(()=>{}));}</script></body></html>