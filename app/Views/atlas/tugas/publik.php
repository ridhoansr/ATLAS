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
.search-box{max-width:420px}.task-code{font-size:.75rem;color:#8090a4}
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
<?php if (!empty($kesalahanFilter)): ?>
<div class="alert alert-warning public-card" role="alert"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc($kesalahanFilter) ?></div>
<?php endif ?>
<section class="public-card bg-white p-3 p-md-4 mb-3">
<form method="get" action="<?= site_url('tugas') ?>" id="filterTugasPublik">
<div class="fw-semibold mb-2"><i class="bi bi-funnel me-1"></i> Filter Waktu</div>
<div class="btn-group w-100 mb-3" role="group" aria-label="Mode filter waktu">
<input type="radio" class="btn-check" name="mode_filter" id="mode-rentang" value="rentang" autocomplete="off" <?= ($tanggalDari !== '' || $tanggalSampai !== '' || (!isset($_GET['tahun']) && !isset($_GET['tanggal_dari']))) ? 'checked' : '' ?>>
<label class="btn btn-outline-primary" for="mode-rentang">Rentang tanggal</label>
<input type="radio" class="btn-check" name="mode_filter" id="mode-tahun" value="tahun" autocomplete="off" <?= ($tanggalDari === '' && $tanggalSampai === '' && isset($_GET['tahun'])) ? 'checked' : '' ?>>
<label class="btn btn-outline-primary" for="mode-tahun">Tahun</label>
</div>
<div id="filter-rentang-tugas" class="row g-3">
<div class="col-12 col-md-6"><label for="tanggal_dari" class="form-label small fw-semibold">Tanggal mulai</label><input type="date" class="form-control" id="tanggal_dari" name="tanggal_dari" value="<?= esc($tanggalDari ?: date('Y-01-01')) ?>"></div>
<div class="col-12 col-md-6"><label for="tanggal_sampai" class="form-label small fw-semibold">Tanggal akhir</label><input type="date" class="form-control" id="tanggal_sampai" name="tanggal_sampai" value="<?= esc($tanggalSampai ?: date('Y-12-31')) ?>"></div>
</div>
<div id="filter-tahun-tugas" class="d-none">
<label for="tahun" class="form-label small fw-semibold">Pilih tahun</label>
<select class="form-select" id="tahun" name="tahun" disabled>
<?php for ($y = $tahunMaksimum; $y >= $tahunMinimum; $y--): ?>
<option value="<?= $y ?>" <?= (int) ($filterTahun ?: date('Y')) === $y ? 'selected' : '' ?>><?= $y ?></option>
<?php endfor ?>
</select>
</div>
<div class="d-flex gap-2 mt-3">
<button class="btn btn-primary flex-grow-1" type="submit"><i class="bi bi-search me-1"></i> Terapkan filter</button>
<a class="btn btn-outline-secondary" href="<?= site_url('tugas') ?>">Reset</a>
</div>
<small class="text-secondary d-block mt-2">Tanggal acuan arsip tugas adalah tanggal mulai tugas.</small>
</form>
</section>
<section class="public-card bg-white p-3 p-md-4 mb-3">
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
<div><h2 class="h5 fw-bold mb-1">Daftar Tugas Publik</h2><p class="small text-secondary mb-0">Tugas dengan progres 100% otomatis masuk ke bagian selesai.</p></div>
<div class="input-group search-box"><span class="input-group-text bg-white"><i class="bi bi-search text-secondary"></i></span><input type="search" id="cariTugasPublik" class="form-control" placeholder="Cari tugas..." aria-label="Cari tugas"></div>
</div>
</section>
<?php
$tugasBerlangsung = [];
$tugasSelesai = [];
foreach ($daftarTugas as $tugas) {
    if ((float) ($tugas['ringkasan']['progres'] ?? 0) >= 100) {
        $tugasSelesai[] = $tugas;
    } else {
        $tugasBerlangsung[] = $tugas;
    }
}
?>
<ul class="nav nav-pills gap-2 mb-3" id="tabTugasPublik" role="tablist">
<li class="nav-item" role="presentation"><button class="nav-link active" id="berlangsung-tab" data-bs-toggle="pill" data-bs-target="#berlangsung" type="button" role="tab">Berlangsung <span class="badge text-bg-light ms-1"><?= count($tugasBerlangsung) ?></span></button></li>
<li class="nav-item" role="presentation"><button class="nav-link" id="selesai-tab" data-bs-toggle="pill" data-bs-target="#selesai" type="button" role="tab">Selesai <span class="badge text-bg-light ms-1"><?= count($tugasSelesai) ?></span></button></li>
</ul>
<div class="tab-content">
<?php foreach (['berlangsung' => $tugasBerlangsung, 'selesai' => $tugasSelesai] as $bagian => $daftarBagian): ?>
<div class="tab-pane fade <?= $bagian === 'berlangsung' ? 'show active' : '' ?>" id="<?= $bagian ?>" role="tabpanel">
<div class="row g-3 daftar-tugas-bagian">
<?php if (!$daftarBagian): ?>
<div class="col-12"><div class="public-card bg-white text-center text-secondary p-5">Belum ada tugas pada bagian ini.</div></div>
<?php else: foreach ($daftarBagian as $tugas): ?>
<div class="col-12 col-lg-6 item-tugas-publik" data-cari="<?= esc(strtolower(($tugas['judul_tugas'] ?? '') . ' ' . ($tugas['deskripsi_publik'] ?? '') . ' ' . ($tugas['prioritas'] ?? '')), 'attr') ?>">
<article class="public-card bg-white p-4 h-100 d-flex flex-column">
<div class="d-flex justify-content-between gap-2 mb-3"><span class="badge text-bg-light rounded-pill"><?= esc($tugas['prioritas']) ?></span><span class="task-code">TGS-<?= esc(str_pad((string) $tugas['id'], 6, '0', STR_PAD_LEFT)) ?></span></div>
<h3 class="h5 fw-bold"><?= esc($tugas['judul_tugas']) ?></h3>
<?php if (!empty($tugas['deskripsi_publik'])): ?><p class="text-secondary"><?= nl2br(esc($tugas['deskripsi_publik'])) ?></p><?php endif ?>
<div class="small text-secondary mt-auto">Mulai: <?= esc($tugas['tanggal_mulai'] ?: '-') ?> <span class="mx-1">·</span> Tenggat: <?= esc($tugas['tenggat_waktu'] ?: '-') ?></div>
<div class="mt-3 pt-3 border-top">
<div class="d-flex justify-content-between align-items-center gap-2 small mb-2"><span class="fw-semibold">Progres pekerjaan</span><span class="text-secondary"><?= esc($tugas['ringkasan']['status']) ?> · <?= number_format((float) $tugas['ringkasan']['progres'], 2, ',', '.') ?>%</span></div>
<div class="progress"><div class="progress-bar" role="progressbar" style="width:<?= min(100, max(0, (float) $tugas['ringkasan']['progres'])) ?>%" aria-valuenow="<?= min(100, max(0, (float) $tugas['ringkasan']['progres'])) ?>" aria-valuemin="0" aria-valuemax="100"></div></div>
</div>
</article></div>
<?php endforeach; endif ?>
</div>
<div class="public-card bg-white text-center text-secondary p-4 mt-3 d-none hasil-cari-kosong">Tidak ada tugas yang cocok dengan pencarian pada bagian ini.</div>
</div>
<?php endforeach ?>
</div>
</main>
<footer class="container text-center small text-secondary pb-4">ATLAS · Adaptive Task, Life &amp; Activity System</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    const rentang = document.getElementById('mode-rentang');
    const tahun = document.getElementById('mode-tahun');
    const bagianRentang = document.getElementById('filter-rentang-tugas');
    const bagianTahun = document.getElementById('filter-tahun-tugas');
    const inputTanggal = [document.getElementById('tanggal_dari'), document.getElementById('tanggal_sampai')];
    const inputTahun = document.getElementById('tahun');
    function ubahMode() {
        const pakaiRentang = rentang.checked;
        bagianRentang.classList.toggle('d-none', !pakaiRentang);
        bagianTahun.classList.toggle('d-none', pakaiRentang);
        inputTanggal.forEach(el => el.disabled = !pakaiRentang);
        inputTahun.disabled = pakaiRentang;
    }
    rentang.addEventListener('change', ubahMode);
    tahun.addEventListener('change', ubahMode);
    ubahMode();
})();
document.getElementById('cariTugasPublik')?.addEventListener('input', function () {
    const kata = this.value.trim().toLowerCase();
    document.querySelectorAll('.tab-pane').forEach(function (bagian) {
        let terlihat = 0;
        bagian.querySelectorAll('.item-tugas-publik').forEach(function (item) {
            const cocok = item.dataset.cari.includes(kata);
            item.classList.toggle('d-none', !cocok);
            if (cocok) terlihat++;
        });
        bagian.querySelector('.hasil-cari-kosong')?.classList.toggle('d-none', terlihat !== 0);
    });
});
</script>
</body>
</html>
