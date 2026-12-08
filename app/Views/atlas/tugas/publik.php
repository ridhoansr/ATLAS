<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#172b4d">
<title><?= esc($judul) ?> | ATLAS</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
:root{--atlas-navy:#172b4d;--atlas-blue:#24466d;--atlas-cyan:#49b7c8}
body{background:#f3f6fa;color:#24364b}.public-hero{background:radial-gradient(circle at 85% 20%,#327b98 0,transparent 32%),linear-gradient(120deg,var(--atlas-navy),var(--atlas-blue));color:white;border-radius:0 0 28px 28px}
.public-card{border:1px solid #e8edf3;border-radius:18px;box-shadow:0 8px 28px #172b4d0c}.progress{height:8px;background:#edf1f5}.progress-bar{background:linear-gradient(90deg,#2878c7,#49b7c8)}
.search-box{max-width:420px}.task-code{font-size:.75rem;color:#8090a4}.empty-state{border:1px dashed #ccd6e2;border-radius:16px}
@media(max-width:575px){.public-hero{border-radius:0 0 20px 20px}}
</style>
</head>
<body>
<header class="public-hero py-5 mb-4"><div class="container">
<div class="small text-info fw-semibold mb-3"><i class="bi bi-grid-1x2-fill me-1"></i> ATLAS · OFFICE</div>
<h1 class="display-6 fw-bold mb-2">Informasi Progres Tugas</h1>
<p class="text-white-50 mb-4">Pantau perkembangan pekerjaan yang telah ditetapkan untuk dapat dilihat publik.</p>
<nav class="d-flex flex-wrap gap-2">
<a href="<?= site_url('agenda') ?>" class="btn btn-outline-light btn-sm rounded-pill px-3"><i class="bi bi-calendar3 me-1"></i> Agenda</a>
<a href="<?= site_url('tugas') ?>" class="btn btn-light btn-sm rounded-pill px-3"><i class="bi bi-list-check me-1"></i> Progres Tugas</a>
</nav>
</div></header>
<main class="container pb-5">
<section class="public-card bg-white p-3 p-md-4 mb-3">
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
<div><h2 class="h5 fw-bold mb-1">Daftar Tugas Publik</h2><p class="small text-secondary mb-0">Hanya tugas dengan visibilitas publik yang ditampilkan.</p></div>
<div class="input-group search-box"><span class="input-group-text bg-white"><i class="bi bi-search text-secondary"></i></span><input type="search" id="cariTugasPublik" class="form-control" placeholder="Cari tugas..." aria-label="Cari tugas"></div>
</div></section>
<div class="row g-3" id="daftarTugasPublik">
<?php if (!$daftarTugas): ?>
<div class="col-12"><div class="public-card bg-white text-center text-secondary p-5"><i class="bi bi-clipboard2-x fs-1 d-block mb-2"></i>Belum ada informasi tugas publik.</div></div>
<?php else: foreach ($daftarTugas as $tugas): ?>
<div class="col-12 col-lg-6 item-tugas-publik" data-cari="<?= esc(strtolower(($tugas['judul_tugas'] ?? '') . ' ' . ($tugas['deskripsi_publik'] ?? '') . ' ' . ($tugas['prioritas'] ?? '')), 'attr') ?>">
<article class="public-card bg-white p-4 h-100 d-flex flex-column">
<div class="d-flex justify-content-between gap-2 mb-3"><span class="badge text-bg-light rounded-pill"><?= esc($tugas['prioritas']) ?></span><span class="task-code">TGS-<?= esc(str_pad((string)$tugas['id'],6,'0',STR_PAD_LEFT)) ?></span></div>
<h3 class="h5 fw-bold"><?= esc($tugas['judul_tugas']) ?></h3>
<?php if (!empty($tugas['deskripsi_publik'])): ?><p class="text-secondary"><?= nl2br(esc($tugas['deskripsi_publik'])) ?></p><?php endif ?>
<div class="small text-secondary mt-auto">Mulai: <?= esc($tugas['tanggal_mulai'] ?: '-') ?> <span class="mx-1">·</span> Tenggat: <?= esc($tugas['tenggat_waktu'] ?: '-') ?></div>
<div class="mt-3 pt-3 border-top">
<div class="d-flex justify-content-between align-items-center gap-2 small mb-2"><span class="fw-semibold">Progres pekerjaan</span><span class="text-secondary"><?= esc($tugas['ringkasan']['status']) ?> · <?= number_format((float)$tugas['ringkasan']['progres'],2,',','.') ?>%</span></div>
<div class="progress"><div class="progress-bar" role="progressbar" style="width:<?= min(100,max(0,(float)$tugas['ringkasan']['progres'])) ?>%" aria-valuenow="<?= min(100,max(0,(float)$tugas['ringkasan']['progres'])) ?>" aria-valuemin="0" aria-valuemax="100"></div></div>
</div>
</article></div>
<?php endforeach; endif ?>
</div>
<div id="tugasPublikKosong" class="public-card bg-white text-center text-secondary p-4 mt-3 d-none">Tidak ada tugas yang cocok dengan pencarian.</div>
</main>
<footer class="container text-center small text-secondary pb-4">ATLAS · Adaptive Task, Life &amp; Activity System</footer>
<script>
document.getElementById('cariTugasPublik')?.addEventListener('input',function(){
const kata=this.value.trim().toLowerCase();let terlihat=0;
document.querySelectorAll('.item-tugas-publik').forEach(function(item){const cocok=item.dataset.cari.includes(kata);item.classList.toggle('d-none',!cocok);if(cocok)terlihat++;});
document.getElementById('tugasPublikKosong')?.classList.toggle('d-none',terlihat!==0);
});
</script>
</body></html>
