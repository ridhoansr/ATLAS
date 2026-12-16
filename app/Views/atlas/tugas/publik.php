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

/* Task Intelligence Dashboard */
:root{--task-navy:#142d49;--task-cyan:#39b8c2;--task-blue:#397eae;--task-gold:#c69b4d}
.task-stat{height:100%;border:2px solid rgba(255,255,255,.98);border-radius:17px;padding:17px;position:relative;overflow:hidden;box-shadow:0 5px 18px rgba(25,59,87,.075),inset 0 1px 0 rgba(255,255,255,.9);transition:transform .28s cubic-bezier(.2,.8,.2,1),box-shadow .28s ease,border-color .28s ease;animation:taskRise .65s both}
.task-stat:nth-child(2){animation-delay:.08s}.task-stat:nth-child(3){animation-delay:.16s}.task-stat:nth-child(4){animation-delay:.24s}
.task-stat:hover{transform:translateY(-5px);border-color:#fff;box-shadow:0 15px 32px rgba(23,54,78,.15),0 0 0 1px rgba(73,183,200,.18),inset 0 1px 0 #fff}
.task-stat:after{content:"";position:absolute;inset:0;pointer-events:none;border-radius:inherit;background:linear-gradient(135deg,rgba(255,255,255,.34),transparent 58%);opacity:.8}
.task-stat-icon{position:relative;z-index:1;border:1px solid rgba(255,255,255,.95);box-shadow:0 3px 9px rgba(25,59,87,.07)}
.task-stat-value,.task-stat-label{position:relative;z-index:1}
.task-stat-icon{width:39px;height:39px;border-radius:12px;display:grid;place-items:center;font-size:1.05rem;background:rgba(255,255,255,.7)}
.task-stat-value{font-size:1.85rem;font-weight:800;letter-spacing:-.045em;line-height:1.15;color:#193b57;font-variant-numeric:tabular-nums}
.task-stat-label{font-size:.72rem;text-transform:uppercase;letter-spacing:.07em;font-weight:800;color:#587187}
.task-insight{background:#fff;border:1px solid #e7edf3;border-radius:17px;padding:19px;height:100%;box-shadow:0 8px 26px rgba(23,43,77,.045);transition:transform .25s ease,box-shadow .25s ease}
.task-insight:hover{transform:translateY(-3px);box-shadow:0 14px 30px rgba(23,43,77,.09)}
.task-donut{width:176px;height:176px;margin:10px auto 14px;position:relative;display:grid;place-items:center;filter:drop-shadow(0 6px 14px rgba(42,121,147,.14));transition:filter .25s ease,transform .25s ease}
.task-donut:hover{filter:drop-shadow(0 8px 18px rgba(42,121,147,.28));transform:scale(1.025)}
.task-donut-svg{width:100%;height:100%;overflow:visible}
.task-donut-track{fill:none;stroke:#eaf0f4;stroke-width:11}
.task-donut-ring{fill:none;stroke-width:11;stroke-linecap:round;transform:rotate(-90deg);transform-origin:60px 60px;stroke-dasharray:0 314.16;animation:taskRingDraw 1.25s cubic-bezier(.2,.7,.25,1) forwards;transition:stroke-width .2s ease,filter .2s ease;cursor:pointer}
.task-donut-ring:hover{stroke-width:15;filter:drop-shadow(0 0 5px currentColor)}
.task-donut-ring:focus-visible{outline:none;stroke-width:15;filter:drop-shadow(0 0 5px currentColor)}
.task-donut-center{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;z-index:1;pointer-events:none}
.task-donut-center strong{display:block;font-size:1.9rem;line-height:1.1;color:#183a56}
.task-donut-center span{font-size:.67rem;color:#7c8c9b;letter-spacing:.04em}
.task-chart-tooltip{position:fixed;z-index:1080;pointer-events:none;padding:8px 11px;border-radius:9px;background:#102942;color:#fff;font-size:12px;line-height:1.45;box-shadow:0 8px 24px rgba(10,32,51,.24);opacity:0;transform:translateY(5px);transition:opacity .14s ease,transform .14s ease}
.task-chart-tooltip.show{opacity:1;transform:translateY(0)}
.task-chart-tooltip strong{color:#70d5dc}
.task-legend{display:flex;justify-content:center;gap:12px;flex-wrap:wrap;font-size:.72rem;color:#718397}
.task-legend i{display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:5px}
.task-month-chart{height:174px;display:flex;align-items:end;gap:clamp(7px,1.5vw,17px);padding:10px 4px 0;border-bottom:1px solid #e9eef3}
.task-month-item{flex:1;min-width:0;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:end;gap:7px;cursor:pointer}
.task-month-track{height:126px;width:min(100%,36px);display:flex;align-items:end;background:#eff4f7;border-radius:8px 8px 3px 3px;overflow:hidden}
.task-month-bar{width:100%;height:var(--bar-height);transform:scaleY(0);transform-origin:bottom;border-radius:8px 8px 3px 3px;background:linear-gradient(180deg,#62d3d4,#327da9);box-shadow:0 0 14px rgba(57,184,194,.15);animation:taskBarGrow .85s cubic-bezier(.2,.75,.25,1) forwards;animation-delay:var(--bar-delay,0s);transition:filter .2s ease}
.task-month-item:hover .task-month-bar{filter:brightness(1.15) drop-shadow(0 0 7px rgba(57,184,194,.65))}
.task-month-item:hover .task-month-count{color:#168f9d;transform:translateY(-2px)}
.task-month-count{font-size:.72rem;font-weight:800;color:#38546d;transition:transform .2s ease,color .2s ease}
.task-month-label{font-size:.68rem;color:#718397;white-space:nowrap}
.task-progress-list{display:grid;gap:15px}
.task-progress-row{padding-bottom:13px;border-bottom:1px solid #edf1f4}
.task-progress-row:last-child{padding-bottom:0;border-bottom:0}
.task-progress-track{height:8px;border-radius:99px;background:#eaf0f4;overflow:hidden}
.task-progress-fill{height:100%;width:var(--progress);border-radius:99px;background:linear-gradient(90deg,#347fae,#45c0c4);transform:scaleX(0);transform-origin:left;animation:taskProgressIn .9s ease forwards;animation-delay:.2s}
.task-search-empty{display:none}
.task-chart-tooltip{position:fixed;z-index:1080;pointer-events:none;padding:8px 11px;border-radius:9px;background:#102942;color:white;font-size:12px;box-shadow:0 8px 24px rgba(10,32,51,.24);opacity:0;transform:translateY(5px);transition:opacity .14s ease,transform .14s ease}
.task-chart-tooltip.show{opacity:1;transform:translateY(0)}
@keyframes taskRise{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:translateY(0)}}
@keyframes taskRingDraw{to{stroke-dasharray:var(--ring-dash) 314.16}}
@keyframes taskBarGrow{to{transform:scaleY(1)}}
@keyframes taskProgressIn{to{transform:scaleX(1)}}
@media(max-width:575px){.task-stat{padding:13px}.task-stat-value{font-size:1.55rem}.task-insight{padding:14px}.task-donut{width:150px;height:150px}.task-month-chart{gap:5px}.task-month-label{font-size:.61rem}}
@media(prefers-reduced-motion:reduce){.task-stat,.task-donut-ring,.task-month-bar,.task-progress-fill{animation:none!important;transition:none!important}.task-donut-ring{stroke-dasharray:var(--ring-dash) 314.16}.task-month-bar,.task-progress-fill{transform:none}}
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
$totalTugasStat = (int) ($statistik['total'] ?? 0);
$berlangsungStat = (int) ($statistik['berlangsung'] ?? 0);
$datangStat = (int) ($statistik['akan_datang'] ?? 0);
$selesaiStat = (int) ($statistik['selesai'] ?? 0);
$doneAngle = $totalTugasStat > 0 ? ($selesaiStat / $totalTugasStat) * 360 : 0;
$upcomingAngle = $totalTugasStat > 0 ? (($selesaiStat + $datangStat) / $totalTugasStat) * 360 : 0;
$nilaiGrafikBulanan = array_map('intval', array_column($grafikBulanan ?? [], 'jumlah'));
$maksBulanan = $nilaiGrafikBulanan ? max(1, max($nilaiGrafikBulanan)) : 1;
?>
<section class="row g-3 mb-3">
 <div class="col-6 col-xl-3"><div class="task-stat" style="background:#eaf4fa;color:#287da8"><div class="d-flex justify-content-between mb-3"><span class="task-stat-icon"><i class="bi bi-list-check"></i></span><span class="small opacity-75">01</span></div><div class="task-stat-value" data-count="<?= $totalTugasStat ?>">0</div><div class="task-stat-label mt-1">Total Tugas</div></div></div>
 <div class="col-6 col-xl-3"><div class="task-stat" style="background:#fbf3e5;color:#b58a38"><div class="d-flex justify-content-between mb-3"><span class="task-stat-icon"><i class="bi bi-activity"></i></span><span class="small opacity-75">02</span></div><div class="task-stat-value" data-count="<?= $berlangsungStat ?>">0</div><div class="task-stat-label mt-1">Berlangsung</div></div></div>
 <div class="col-6 col-xl-3"><div class="task-stat" style="background:#edf0fa;color:#6579b8"><div class="d-flex justify-content-between mb-3"><span class="task-stat-icon"><i class="bi bi-calendar-event"></i></span><span class="small opacity-75">03</span></div><div class="task-stat-value" data-count="<?= $datangStat ?>">0</div><div class="task-stat-label mt-1">Akan Datang</div></div></div>
 <div class="col-6 col-xl-3"><div class="task-stat" style="background:#e8f5f0;color:#239b83"><div class="d-flex justify-content-between mb-3"><span class="task-stat-icon"><i class="bi bi-check-circle"></i></span><span class="small opacity-75">04</span></div><div class="task-stat-value" data-count="<?= $selesaiStat ?>">0</div><div class="task-stat-label mt-1">Selesai</div></div></div>
</section>

<section class="row g-3 mb-3">
 <div class="col-12 col-lg-5"><div class="task-insight">
  <div class="small fw-bold text-uppercase mb-1" style="letter-spacing:.12em;color:#2999a7">WORK PERFORMANCE</div><h2 class="h5 fw-bold mb-1" style="color:#193b57">Overall Task Progress</h2><p class="small text-secondary mb-2">Rata-rata progres tugas utama pada periode terpilih.</p>
  <div class="task-donut" data-task-chart="overall" data-task-tooltip="Progres rata-rata|<?= number_format((float)($progresKeseluruhan ?? 0),0,',','.') ?>% dari seluruh tugas"><svg class="task-donut-svg" viewBox="0 0 120 120" role="img" aria-label="Progres rata-rata <?= number_format((float)($progresKeseluruhan ?? 0),0,',','.') ?> persen"><circle class="task-donut-track" cx="60" cy="60" r="50"></circle><circle class="task-donut-ring" cx="60" cy="60" r="50" stroke="url(#taskProgressGradient)" style="--ring-dash:<?= number_format(((float)($progresKeseluruhan ?? 0))/100*314.16,2,'.','') ?>"/><defs><linearGradient id="taskProgressGradient" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#347fae"/><stop offset="100%" stop-color="#48c6c8"/></linearGradient></defs></svg><div class="task-donut-center"><strong><?= number_format((float)($progresKeseluruhan ?? 0),0,',','.') ?>%</strong><span>PROGRES RATA-RATA</span></div></div>
  <div class="task-legend"><span><i style="background:#4389b8"></i>Berlangsung</span><span><i style="background:#d5a64f"></i>Akan datang</span><span><i style="background:#279b88"></i>Selesai</span></div>
 </div></div>
 <div class="col-12 col-lg-7"><div class="task-insight">
  <div class="small fw-bold text-uppercase mb-1" style="letter-spacing:.12em;color:#2999a7">TASK DISTRIBUTION</div><h2 class="h5 fw-bold mb-1" style="color:#193b57">Komposisi Tugas</h2><p class="small text-secondary mb-3">Distribusi tugas berdasarkan status pelaksanaan.</p>
  <div class="d-flex align-items-center gap-3 flex-wrap">
   <div class="task-donut task-distribution-donut" style="width:142px;height:142px;flex:0 0 142px;margin:0"><svg class="task-donut-svg" viewBox="0 0 120 120" role="img" aria-label="Distribusi <?= $totalTugasStat ?> tugas"><circle class="task-donut-track" cx="60" cy="60" r="50"></circle><g id="taskDistributionSegments"></g></svg><div class="task-donut-center"><strong><?= $totalTugasStat ?></strong><span>TUGAS</span></div></div>
   <div class="flex-grow-1 small">
    <div class="d-flex justify-content-between mb-2"><span><i class="bi bi-circle-fill me-1" style="font-size:.55rem;color:#4389b8"></i>Berlangsung</span><strong><?= $berlangsungStat ?></strong></div>
    <div class="d-flex justify-content-between mb-2"><span><i class="bi bi-circle-fill me-1" style="font-size:.55rem;color:#d5a64f"></i>Akan datang</span><strong><?= $datangStat ?></strong></div>
    <div class="d-flex justify-content-between"><span><i class="bi bi-circle-fill me-1" style="font-size:.55rem;color:#279b88"></i>Selesai</span><strong><?= $selesaiStat ?></strong></div>
   </div>
  </div>
 </div></div>
</section>

<section class="row g-3 mb-3">
 <div class="col-12 col-lg-7"><div class="task-insight">
  <div class="small fw-bold text-uppercase mb-1" style="letter-spacing:.12em;color:#2999a7">MONTHLY TASK ACTIVITY</div><h2 class="h5 fw-bold mb-1" style="color:#193b57">Aktivitas Bulanan</h2><p class="small text-secondary mb-2">Jumlah tugas berdasarkan tanggal mulai.</p>
  <?php if (!empty($grafikBulanan)): ?><div class="task-month-chart">
   <?php foreach ($grafikBulanan as $i => $bulan): $tinggi=max(3,((int)$bulan['jumlah']/$maksBulanan)*100); ?>
    <div class="task-month-item" tabindex="0" role="img" aria-label="<?= esc($bulan['label']) ?>, <?= (int)$bulan['jumlah'] ?> tugas" data-task-tooltip="<?= esc($bulan['label']) ?>|<?= (int)$bulan['jumlah'] ?> tugas" style="--bar-delay:<?= number_format($i*.06,2,'.','') ?>s"><span class="task-month-count"><?= (int)$bulan['jumlah'] ?></span><div class="task-month-track"><div class="task-month-bar" style="--bar-height:<?= number_format($tinggi,2,'.','') ?>%"></div></div><span class="task-month-label"><?= esc($bulan['label']) ?></span></div>
   <?php endforeach ?>
  </div><?php else: ?><div class="text-center text-secondary py-5">Belum ada data tugas pada periode ini.</div><?php endif ?>
 </div></div>
 <div class="col-12 col-lg-5"><div class="task-insight">
  <div class="small fw-bold text-uppercase mb-1" style="letter-spacing:.12em;color:#2999a7">PROGRESS MONITORING</div><h2 class="h5 fw-bold mb-1" style="color:#193b57">Pantauan Progres</h2><p class="small text-secondary mb-3">Tugas yang sedang dalam proses.</p>
  <?php if (!empty($tugasPrioritasProgres)): ?><div class="task-progress-list">
   <?php foreach ($tugasPrioritasProgres as $item): ?><div class="task-progress-row"><div class="d-flex justify-content-between gap-2 mb-2"><span class="small fw-semibold text-truncate"><?= esc($item['judul']) ?></span><strong class="small text-nowrap"><?= number_format($item['progres'],0,',','.') ?>%</strong></div><div class="task-progress-track"><div class="task-progress-fill" style="--progress:<?= number_format($item['progres'],2,'.','') ?>%"></div></div></div><?php endforeach ?>
  </div><?php else: ?><div class="text-center text-secondary py-4">Belum ada tugas yang memiliki progres.</div><?php endif ?>
 </div></div>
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
<script>
document.addEventListener('DOMContentLoaded',function(){
 const reduced=window.matchMedia&&window.matchMedia('(prefers-reduced-motion: reduce)').matches;
 document.querySelectorAll('.task-stat-value[data-count]').forEach(el=>{
  const target=Number(el.dataset.count||0);
  if(reduced){el.textContent=new Intl.NumberFormat('id-ID').format(target);return;}
  const start=performance.now(),duration=850;
  function tick(now){const p=Math.min(1,(now-start)/duration),ease=1-Math.pow(1-p,3);el.textContent=new Intl.NumberFormat('id-ID').format(Math.round(target*ease));if(p<1)requestAnimationFrame(tick);}
  requestAnimationFrame(tick);
 });
 const tip=document.createElement('div');tip.className='task-chart-tooltip';document.body.appendChild(tip);
 function showChartTip(el,e){tip.innerHTML=(el.dataset.taskTooltip||'').replace('|',': <strong>')+'</strong>';tip.classList.add('show');moveChartTip(el,e);}
 function moveChartTip(el,e){const r=el.getBoundingClientRect(),x=e&&e.clientX?e.clientX:r.left+r.width/2,y=e&&e.clientY?e.clientY:r.top;tip.style.left=Math.min(innerWidth-tip.offsetWidth-10,Math.max(10,x+12))+'px';tip.style.top=Math.max(8,y-tip.offsetHeight-12)+'px';}
 function bindChartTip(el){el.addEventListener('mouseenter',e=>showChartTip(el,e));el.addEventListener('mousemove',e=>moveChartTip(el,e));el.addEventListener('mouseleave',()=>tip.classList.remove('show'));el.addEventListener('focus',()=>showChartTip(el));el.addEventListener('blur',()=>tip.classList.remove('show'));}
 document.querySelectorAll('[data-task-chart]').forEach(bindChartTip);
 const segmentData=[
  {label:'Berlangsung',value:<?= $berlangsungStat ?>,color:'#4389b8'},
  {label:'Akan datang',value:<?= $datangStat ?>,color:'#d5a64f'},
  {label:'Selesai',value:<?= $selesaiStat ?>,color:'#279b88'}
 ];
 const totalSegments=segmentData.reduce((n,item)=>n+item.value,0),circ=2*Math.PI*50,group=document.getElementById('taskDistributionSegments');
 if(group&&totalSegments>0){
  let offset=0;
  segmentData.forEach(item=>{
   if(!item.value)return;
   const length=item.value/totalSegments*circ;
   const circle=document.createElementNS('http://www.w3.org/2000/svg','circle');
   circle.setAttribute('class','task-donut-ring');circle.setAttribute('cx','60');circle.setAttribute('cy','60');circle.setAttribute('r','50');circle.setAttribute('stroke',item.color);circle.setAttribute('color',item.color);
   circle.style.setProperty('--ring-dash',length);circle.style.strokeDashoffset=String(-offset);
   circle.dataset.taskTooltip=item.label+'|'+item.value+' tugas ('+Math.round(item.value/totalSegments*100)+'%)';
   circle.setAttribute('tabindex','0');circle.setAttribute('role','img');circle.setAttribute('aria-label',circle.dataset.taskTooltip);
   bindChartTip(circle);group.appendChild(circle);offset+=length;
  });
 }

 function show(el,e){tip.textContent=(el.dataset.taskTooltip||'').replace('|',': ');tip.classList.add('show');move(el,e);}
 function move(el,e){const r=el.getBoundingClientRect(),x=e&&e.clientX?e.clientX:r.left+r.width/2,y=e&&e.clientY?e.clientY:r.top;tip.style.left=Math.min(innerWidth-tip.offsetWidth-10,Math.max(10,x+12))+'px';tip.style.top=Math.max(8,y-tip.offsetHeight-12)+'px';}
 document.querySelectorAll('[data-task-tooltip]').forEach(el=>{el.addEventListener('mouseenter',e=>show(el,e));el.addEventListener('mousemove',e=>move(el,e));el.addEventListener('mouseleave',()=>tip.classList.remove('show'));el.addEventListener('focus',()=>show(el));el.addEventListener('blur',()=>tip.classList.remove('show'));});
});
</script>
</body>
</html>
