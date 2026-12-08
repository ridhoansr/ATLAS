<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#172b4d">
<title><?= esc($judul) ?> | ATLAS</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
:root{--atlas-navy:#172b4d;--atlas-blue:#24466d;--atlas-cyan:#49b7c8}
body{background:#f3f6fa;color:#24364b}
.public-hero{background:radial-gradient(circle at 85% 20%,#327b98 0,transparent 32%),linear-gradient(120deg,var(--atlas-navy),var(--atlas-blue));color:#fff;border-radius:0 0 24px 24px}
.public-card{border:1px solid #e8edf3;border-radius:16px;box-shadow:0 8px 28px #172b4d0c}
.progress{height:8px;background:#edf1f5}.progress-bar{background:linear-gradient(90deg,#2878c7,#49b7c8)}
.task-code{font-size:.75rem;color:#8090a4}
.filter-tugas .form-control,.filter-tugas .form-select{min-width:0}
.filter-actions{display:flex;gap:10px}
.filter-actions .btn{white-space:nowrap}
.nav-tabs .nav-link{font-weight:600;color:#607086}
.nav-tabs .nav-link.active{color:#24466d;border-bottom:3px solid #32b8cf}
.task-card{transition:box-shadow .15s ease}
.task-card:hover{box-shadow:0 12px 32px #172b4d14}
@media(max-width:575px){.public-hero{border-radius:0 0 20px 20px}}
</style>
</head>
<body>
<header class="public-hero py-4 py-md-5 mb-4"><div class="container">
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
<form method="get" action="<?= site_url('tugas') ?>" class="filter-tugas">
<div class="row g-3 align-items-end">
<div class="col-12 col-md-4 col-xl-3">
<label for="tanggal_dari" class="form-label small fw-semibold">Tanggal mulai</label>
<input type="date" class="form-control" id="tanggal_dari" name="tanggal_dari" value="<?= esc($tanggalDariTampilan) ?>">
</div>
<div class="col-12 col-md-4 col-xl-3">
<label for="tanggal_sampai" class="form-label small fw-semibold">Tanggal akhir</label>
<input type="date" class="form-control" id="tanggal_sampai" name="tanggal_sampai" value="<?= esc($tanggalSampaiTampilan) ?>">
</div>
<div class="col-6 col-md-2 col-xl-2">
<label for="tahun" class="form-label small fw-semibold">Tahun</label>
<select class="form-select" id="tahun" name="tahun">
<?php for ($y=$tahunMaksimum; $y >= $tahunMinimum; $y--): ?>
<option value="<?= $y ?>" <?= (int)$filterTahun === $y ? 'selected' : '' ?>><?= $y ?></option>
<?php endfor ?>
</select>
</div>
<div class="col-6 col-md-2 col-xl-4">
<div class="filter-actions">
<button class="btn btn-primary flex-grow-1 px-3" type="submit"><i class="bi bi-search me-1"></i>Terapkan filter</button>
<a class="btn btn-outline-secondary px-3" href="<?= site_url('tugas') ?>" title="Reset filter">Reset</a>
</div>
</div>
</div>
<div class="form-text mt-2">Tanggal acuan arsip tugas adalah tanggal mulai tugas. Jika rentang tanggal dan tahun diisi bersamaan, tahun harus sesuai dengan kedua tanggal.</div>
</form>
</section>

<section class="public-card bg-white p-3 p-md-4 mb-3">
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
<div><h2 class="h5 fw-bold mb-1">Daftar Tugas Publik</h2><p class="small text-secondary mb-0">Tugas dikelompokkan berdasarkan progres dan jadwal pelaksanaan.</p></div>
<div class="input-group" style="max-width:420px"><span class="input-group-text bg-white"><i class="bi bi-search text-secondary"></i></span><input type="search" id="cariTugasPublik" class="form-control" placeholder="Cari tugas..." aria-label="Cari tugas"></div>
</div>
</section>
<?php
$tugasBerlangsung=[];$tugasAkanDatang=[];$tugasSelesai=[];
$hariIni=date('Y-m-d');
foreach($daftarTugas as $tugas){
    $progres=(float)($tugas['ringkasan']['progres']??0);
    if($progres>=100){$tugasSelesai[]=$tugas;continue;}
    if(!empty($tugas['tanggal_mulai']) && $tugas['tanggal_mulai']>$hariIni){$tugasAkanDatang[]=$tugas;continue;}
    $tugasBerlangsung[]=$tugas;
}
$bagianTugas=['berlangsung'=>['label'=>'Berlangsung','data'=>$tugasBerlangsung,'ikon'=>'bi-play-circle'],
'akan-datang'=>['label'=>'Akan Datang','data'=>$tugasAkanDatang,'ikon'=>'bi-calendar-event'],
'selesai'=>['label'=>'Selesai','data'=>$tugasSelesai,'ikon'=>'bi-check-circle']];
?>
<ul class="nav nav-tabs mb-3" id="tabTugasPublik" role="tablist">
<?php $indeks=0;foreach($bagianTugas as $kode=>$bagian): ?>
<li class="nav-item" role="presentation"><button class="nav-link <?= $indeks===0?'active':'' ?>" id="<?= $kode ?>-tab" data-bs-toggle="tab" data-bs-target="#panel-<?= $kode ?>" type="button" role="tab"><i class="bi <?= $bagian['ikon'] ?> me-1"></i><?= esc($bagian['label']) ?> <span class="badge text-bg-light ms-1"><?= count($bagian['data']) ?></span></button></li>
<?php $indeks++;endforeach ?>
</ul>
<div class="tab-content">
<?php $indeks=0;foreach($bagianTugas as $kode=>$bagian): ?>
<div class="tab-pane fade <?= $indeks===0?'show active':'' ?>" id="panel-<?= $kode ?>" role="tabpanel" tabindex="0">
<?php if(empty($bagian['data'])): ?>
<div class="public-card bg-white text-center text-secondary p-5">Belum ada tugas pada bagian <?= strtolower(esc($bagian['label'])) ?>.</div>
<?php else: ?>
<div class="row g-3 daftar-tugas-bagian">
<?php foreach($bagian['data'] as $tugas):
$progres=min(100,max(0,(float)($tugas['ringkasan']['progres']??0)));
$cari=strtolower(($tugas['judul_tugas']??'').' '.($tugas['deskripsi_publik']??'').' '.($tugas['prioritas']??''));
?>
<div class="col-12 col-lg-6 item-tugas-publik" data-cari="<?= esc($cari,'attr') ?>">
<article class="public-card task-card bg-white p-4 h-100 d-flex flex-column">
<div class="d-flex justify-content-between gap-2 mb-3"><span class="badge text-bg-light rounded-pill"><?= esc($tugas['prioritas']) ?></span><span class="task-code">TGS-<?= esc(str_pad((string)$tugas['id'],6,'0',STR_PAD_LEFT)) ?></span></div>
<h3 class="h5 fw-bold"><?= esc($tugas['judul_tugas']) ?></h3>
<?php if(!empty($tugas['deskripsi_publik'])): ?><p class="text-secondary"><?= nl2br(esc($tugas['deskripsi_publik'])) ?></p><?php endif ?>
<div class="small text-secondary mt-auto">Mulai: <?= esc($tugas['tanggal_mulai']?:'-') ?> <span class="mx-1">·</span> Tenggat: <?= esc($tugas['tenggat_waktu']?:'-') ?></div>
<div class="mt-3 pt-3 border-top">
<div class="d-flex justify-content-between align-items-center gap-2 small mb-2"><span class="fw-semibold">Progres pekerjaan</span><span class="text-secondary"><?= number_format($progres,2,',','.') ?>%</span></div>
<div class="progress"><div class="progress-bar" role="progressbar" style="width:<?= $progres ?>%" aria-valuenow="<?= $progres ?>" aria-valuemin="0" aria-valuemax="100"></div></div>
</div>
</article>
</div>
<?php endforeach ?>
</div>
<div class="public-card bg-white text-center text-secondary p-4 mt-3 d-none hasil-cari-kosong">Tidak ada tugas yang cocok dengan pencarian pada bagian ini.</div>
<?php endif ?>
</div>
<?php $indeks++;endforeach ?>
</div>
</main>
<footer class="container text-center small text-secondary pb-4">ATLAS · Adaptive Task, Life &amp; Activity System</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('cariTugasPublik')?.addEventListener('input',function(){
 const kata=this.value.trim().toLowerCase();
 document.querySelectorAll('.tab-pane').forEach(function(bagian){
  let terlihat=0;
  bagian.querySelectorAll('.item-tugas-publik').forEach(function(item){
   const cocok=item.dataset.cari.includes(kata);item.classList.toggle('d-none',!cocok);if(cocok)terlihat++;
  });
  bagian.querySelector('.hasil-cari-kosong')?.classList.toggle('d-none',terlihat!==0);
 });
});
</script>
</body>
</html>
