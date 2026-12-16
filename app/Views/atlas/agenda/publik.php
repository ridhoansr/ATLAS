<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#172b4d">
<title><?= esc($judul) ?> | ATLAS</title>
<link href="<?= base_url('assets/adminlte/css/adminlte.min.css') ?>?v=4.10.4" rel="stylesheet">
<link href="<?= base_url('assets/bootstrap-icons/bootstrap-icons.min.css') ?>?v=1.13.2" rel="stylesheet">
<link href="<?= base_url('assets/sweetalert2/sweetalert2.min.css') ?>?v=11.26.26" rel="stylesheet">
<style>
:root{--atlas-navy:#172b4d;--atlas-blue:#24466d;--atlas-cyan:#49b7c8}
body{background:#f3f6fa;color:#24364b}
.public-hero{background:radial-gradient(circle at 85% 20%,#327b98 0,transparent 32%),linear-gradient(120deg,var(--atlas-navy),var(--atlas-blue));color:#fff;border-radius:0 0 24px 24px}
.public-card{border:1px solid #e8edf3;border-radius:16px;box-shadow:0 8px 28px #172b4d0c}
.agenda-intel{position:relative;overflow:hidden;background:linear-gradient(135deg,#fff 0%,#f8fbff 62%,#eef8fa 100%);border:1px solid #e3edf4;border-radius:18px;box-shadow:0 10px 30px rgba(23,43,77,.07)}.agenda-intel:after{content:"";position:absolute;width:220px;height:220px;right:-90px;top:-120px;border-radius:50%;background:rgba(73,183,200,.09);pointer-events:none}.agenda-stat{height:100%;position:relative;overflow:hidden;border:1px solid #e8eef4;border-radius:15px;background:rgba(255,255,255,.94);padding:17px;box-shadow:0 5px 18px rgba(23,43,77,.035)}.agenda-stat:after{content:"";position:absolute;width:74px;height:74px;right:-28px;top:-28px;border-radius:50%;background:var(--stat-soft,#eaf7f8)}.agenda-stat-icon{width:38px;height:38px;border-radius:12px;display:grid;place-items:center;background:var(--stat-soft,#eaf7f8);color:var(--stat-color,#258da0);font-size:1.05rem}.agenda-stat-value{font-size:1.8rem;line-height:1.2;font-weight:750;letter-spacing:-.04em;color:#1c3854}.agenda-stat-label{font-size:.76rem;letter-spacing:.055em;text-transform:uppercase;font-weight:700;color:#718197}.agenda-chart-card{height:100%;border:1px solid #e8eef4;border-radius:15px;background:#fff;padding:18px}.agenda-donut{width:154px;height:154px;max-width:100%;border-radius:50%;display:grid;place-items:center;margin:6px auto 14px;background:conic-gradient(#249b91 0deg var(--selesai-angle),#d5a34b var(--selesai-angle) var(--datang-angle),#4388bd var(--datang-angle) 360deg);position:relative}.agenda-donut:before{content:"";position:absolute;inset:13px;background:#fff;border-radius:50%}.agenda-donut-center{position:relative;text-align:center;z-index:1}.agenda-donut-center strong{display:block;font-size:1.65rem;line-height:1.1;color:#1c3854}.agenda-legend{display:flex;justify-content:center;flex-wrap:wrap;gap:12px;font-size:.76rem;color:#68798c}.agenda-legend i{display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:5px}.agenda-month-chart{display:flex;align-items:end;gap:clamp(6px,1.4vw,16px);height:176px;padding:12px 4px 0;border-bottom:1px solid #e8eef4}.agenda-month-item{min-width:0;flex:1;display:flex;flex-direction:column;align-items:center;justify-content:end;height:100%;gap:7px}.agenda-month-bar-wrap{height:132px;width:min(100%,34px);display:flex;align-items:end;background:#f2f6fa;border-radius:8px 8px 3px 3px;overflow:hidden}.agenda-month-bar{width:100%;min-height:3px;border-radius:8px 8px 3px 3px;background:linear-gradient(180deg,#51c5cf,#28618b);box-shadow:0 3px 10px rgba(40,97,139,.14)}.agenda-month-count{font-size:.72rem;font-weight:700;color:#36536e}.agenda-month-label{font-size:.7rem;color:#718197;white-space:nowrap}@media(max-width:575px){.agenda-stat{padding:13px}.agenda-stat-value{font-size:1.55rem}.agenda-chart-card{padding:14px}.agenda-donut{width:132px;height:132px}.agenda-month-chart{gap:5px}.agenda-month-label{font-size:.62rem}}/* Animasi dan interaksi visual dashboard Agenda */
.agenda-stat{transition:transform .28s cubic-bezier(.2,.8,.2,1),box-shadow .28s ease,border-color .28s ease;animation:agendaRise .65s both}
.agenda-stat:nth-child(2){animation-delay:.08s}.agenda-stat:nth-child(3){animation-delay:.16s}.agenda-stat:nth-child(4){animation-delay:.24s}
.agenda-stat:hover{transform:translateY(-5px);box-shadow:0 15px 32px rgba(23,64,91,.12);border-color:#c9e6eb}
.agenda-stat-icon{transition:transform .3s ease,box-shadow .3s ease}
.agenda-stat:hover .agenda-stat-icon{transform:rotate(-7deg) scale(1.08);box-shadow:0 0 0 5px rgba(73,183,200,.10)}
.agenda-stat-value{font-variant-numeric:tabular-nums}
.agenda-chart-card{transition:transform .28s ease,box-shadow .28s ease,border-color .28s ease}
.agenda-chart-card:hover{transform:translateY(-3px);box-shadow:0 15px 34px rgba(23,64,91,.09);border-color:#cde5eb}
.agenda-donut-svg{display:block;width:164px;height:164px;margin:8px auto 12px;overflow:visible}
.agenda-donut-track{fill:none;stroke:#edf2f6;stroke-width:15}
.agenda-donut-segment{fill:none;stroke-width:15;stroke-linecap:round;transform:rotate(-90deg);transform-origin:60px 60px;stroke-dasharray:0 314.16;animation:agendaDonutDraw 1.25s cubic-bezier(.2,.7,.2,1) forwards;transition:stroke-width .2s ease,filter .2s ease,opacity .2s ease;cursor:pointer}
.agenda-donut-segment:hover{stroke-width:21;filter:drop-shadow(0 0 5px currentColor);opacity:1}
.agenda-donut-segment.is-muted{opacity:.28}
.agenda-donut-center{pointer-events:none;text-align:center;display:flex;flex-direction:column;align-items:center;justify-content:center;width:100%;height:100%;overflow:visible;white-space:nowrap}.agenda-donut-center strong{display:block;font-size:1.55rem;line-height:1.05;margin-bottom:3px}.agenda-donut-center span{display:block;font-size:.55rem!important;line-height:1.1;letter-spacing:.015em;color:#718197;white-space:nowrap}
.agenda-month-item{cursor:pointer}
.agenda-month-bar{transform:scaleY(0);transform-origin:bottom;animation:agendaBarGrow .85s cubic-bezier(.2,.75,.25,1) forwards;transition:filter .2s ease,opacity .2s ease}
.agenda-month-item:hover .agenda-month-bar{filter:brightness(1.12) drop-shadow(0 0 7px rgba(54,183,187,.55));opacity:1}
.agenda-month-item:hover .agenda-month-count{color:#1596a6;transform:translateY(-2px)}
.agenda-month-count{transition:transform .2s ease,color .2s ease}
.agenda-month-item:focus-visible{outline:2px solid #36b7bb;outline-offset:4px;border-radius:8px}
.agenda-chart-tooltip{position:fixed;z-index:1080;pointer-events:none;padding:8px 11px;border-radius:9px;background:#102942;color:#fff;font-size:12px;line-height:1.45;box-shadow:0 8px 24px rgba(10,32,51,.24);opacity:0;transform:translateY(5px);transition:opacity .14s ease,transform .14s ease}
.agenda-chart-tooltip.show{opacity:1;transform:translateY(0)}
@keyframes agendaRise{from{opacity:0;transform:translateY(13px)}to{opacity:1;transform:translateY(0)}}
@keyframes agendaDonutDraw{to{stroke-dasharray:var(--dash) 314.16}}
@keyframes agendaBarGrow{to{transform:scaleY(1)}}
@media(prefers-reduced-motion:reduce){.agenda-stat,.agenda-stat-icon,.agenda-chart-card,.agenda-donut-segment,.agenda-month-bar,.agenda-month-count{animation:none!important;transition:none!important}.agenda-donut-segment{stroke-dasharray:var(--dash) 314.16}}
.filter-agenda .form-control,.filter-agenda .form-select{min-width:0}
.filter-actions{display:flex;gap:10px;align-items:end}
.filter-actions .btn{white-space:nowrap}
#kalender-agenda-publik{min-height:420px}
#kalender-agenda-publik .fc-daygrid-day-number{color:#202b38;text-decoration:none!important}
#kalender-agenda-publik .fc-col-header-cell-cushion{color:#202b38;text-decoration:none!important}
#kalender-agenda-publik .fc-highlight{background:rgba(65,145,220,.28)!important}
#kalender-agenda-publik .fc-day-sat,#kalender-agenda-publik .fc-day-sun{background-color:rgba(220,53,69,.045)}
#kalender-agenda-publik .fc-day-sat .fc-daygrid-day-number,#kalender-agenda-publik .fc-day-sun .fc-daygrid-day-number,#kalender-agenda-publik .fc-col-header-cell.fc-day-sat .fc-col-header-cell-cushion,#kalender-agenda-publik .fc-col-header-cell.fc-day-sun .fc-col-header-cell-cushion{color:#dc3545!important;font-weight:700}
#kalender-agenda-publik .fc-event.event-libur-nasional{background:#dc3545!important;border-color:#dc3545!important;color:#fff!important}
#kalender-agenda-publik .fc-event.event-cuti-bersama{background:#e69a27!important;border-color:#e69a27!important;color:#30200a!important}
#kalender-agenda-publik .fc-event.event-libur-nasional .fc-event-title,#kalender-agenda-publik .fc-event.event-cuti-bersama .fc-event-title{font-weight:650}
.agenda-publik-list-item{display:flex;gap:14px;padding:14px;border:1px solid #e8edf3;border-radius:12px;background:#fff}
.agenda-publik-date{flex:0 0 58px;text-align:center;border-radius:10px;background:#eef5fa;padding:8px;color:#24466d}
.agenda-publik-date strong{display:block;font-size:1.35rem;line-height:1.3}
.agenda-publik-meta{display:flex;flex-wrap:wrap;gap:12px;color:#6c7a89;font-size:.82rem}
.agenda-publik-meta i{margin-right:4px}
#agenda-publik-tab .nav-link{border-radius:999px;font-size:.875rem}
#agenda-publik-tab .nav-link.active{background:#24466d}
.agenda-publik-list-item[hidden]{display:none!important}
#agenda-publik-tab .nav-link{border-radius:999px;font-size:.875rem}
#agenda-publik-tab .nav-link.active{background:#24466d}
.agenda-publik-list-item[hidden]{display:none!important}
.fc .fc-toolbar-title{font-size:1.25rem;font-weight:650}
.fc .fc-button-primary{background:#24466d;border-color:#24466d}
.fc .fc-button-primary:hover,.fc .fc-button-primary:focus{background:#172b4d;border-color:#172b4d}
@media(max-width:767px){#kalender-agenda-publik{min-height:360px}.fc .fc-toolbar{flex-wrap:wrap;gap:8px}.fc .fc-toolbar-title{font-size:1rem}.filter-actions{margin-top:4px}}
</style>
</head>
<body>
<header class="public-hero py-4 py-md-5 mb-4">
<div class="container">
<div class="small text-info fw-semibold mb-2"><i class="bi bi-grid-1x2-fill me-1"></i> ATLAS · OFFICE</div>
<h1 class="h2 fw-bold mb-2">Agenda Kegiatan</h1>
<p class="text-white-50 mb-3">Informasi jadwal dan kegiatan yang dipublikasikan oleh ATLAS.</p>
<nav class="d-flex flex-wrap gap-2">
<a href="<?= site_url('agenda') ?>" class="btn btn-light btn-sm rounded-pill px-3"><i class="bi bi-calendar3 me-1"></i>Agenda</a>
<a href="<?= site_url('tugas') ?>" class="btn btn-outline-light btn-sm rounded-pill px-3"><i class="bi bi-list-check me-1"></i>Progres Tugas</a>
</nav>
</div>
</header>
<main class="container pb-5">
<?php if (!empty($kesalahanFilter)): ?>
<div class="alert alert-warning public-card" role="alert"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc($kesalahanFilter) ?></div>
<?php endif ?>
<?php
$totalStat = (int) ($ringkasan['total'] ?? 0);
$berlangsungStat = (int) ($ringkasan['berlangsung'] ?? 0);
$datangStat = (int) ($ringkasan['akan_datang'] ?? 0);
$selesaiStat = (int) ($ringkasan['selesai'] ?? 0);
$persenSelesai = $totalStat > 0 ? ($selesaiStat / $totalStat) * 360 : 0;
$persenDatang = $totalStat > 0 ? (($selesaiStat + $datangStat) / $totalStat) * 360 : 0;
$nilaiMaksBulanan = max(1, ...array_column($grafikBulanan ?? [], 'jumlah'));
?>
<section class="agenda-intel p-3 p-md-4 mb-3">
 <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 position-relative">
  <div><div class="small fw-bold text-uppercase mb-1" style="letter-spacing:.12em;color:#2698a7"><i class="bi bi-activity me-1"></i>Activity Intelligence</div><h2 class="h5 fw-bold mb-1" style="color:#1c3854">Ringkasan Aktivitas</h2><p class="small text-secondary mb-0">Statistik agenda pada periode dan pencarian yang dipilih.</p></div>
  <span class="badge rounded-pill px-3 py-2" style="background:#e8f5f7;color:#247e8d"><i class="bi bi-broadcast me-1"></i>Data diperbarui saat halaman dimuat</span>
 </div>
 <div class="row g-3 mb-3 position-relative">
  <div class="col-6 col-xl-3"><div class="agenda-stat" style="--stat-color:#287da8;--stat-soft:#e9f4fa"><div class="d-flex justify-content-between align-items-start mb-3"><span class="agenda-stat-icon"><i class="bi bi-calendar2-week"></i></span><span class="small text-secondary">01</span></div><div class="agenda-stat-value"><?= number_format($totalStat,0,',','.') ?></div><div class="agenda-stat-label mt-1">Total Agenda</div></div></div>
  <div class="col-6 col-xl-3"><div class="agenda-stat" style="--stat-color:#b58a38;--stat-soft:#fbf4e5"><div class="d-flex justify-content-between align-items-start mb-3"><span class="agenda-stat-icon"><i class="bi bi-hourglass-split"></i></span><span class="small text-secondary">02</span></div><div class="agenda-stat-value"><?= number_format($berlangsungStat,0,',','.') ?></div><div class="agenda-stat-label mt-1">Berlangsung</div></div></div>
  <div class="col-6 col-xl-3"><div class="agenda-stat" style="--stat-color:#4388bd;--stat-soft:#eaf2fa"><div class="d-flex justify-content-between align-items-start mb-3"><span class="agenda-stat-icon"><i class="bi bi-calendar-event"></i></span><span class="small text-secondary">03</span></div><div class="agenda-stat-value"><?= number_format($datangStat,0,',','.') ?></div><div class="agenda-stat-label mt-1">Akan Datang</div></div></div>
  <div class="col-6 col-xl-3"><div class="agenda-stat" style="--stat-color:#249b91;--stat-soft:#e8f6f2"><div class="d-flex justify-content-between align-items-start mb-3"><span class="agenda-stat-icon"><i class="bi bi-check2-circle"></i></span><span class="small text-secondary">04</span></div><div class="agenda-stat-value"><?= number_format($selesaiStat,0,',','.') ?></div><div class="agenda-stat-label mt-1">Selesai</div></div></div>
 </div>
 <div class="row g-3 position-relative">
  <div class="col-12 col-lg-4"><div class="agenda-chart-card"><div class="fw-bold mb-1" style="color:#1c3854">Komposisi Agenda</div><div class="small text-secondary">Distribusi berdasarkan status pelaksanaan</div>
   <svg class="agenda-donut-svg" id="agendaStatusDonut" viewBox="0 0 120 120" role="img" aria-label="Komposisi status agenda">
    <circle class="agenda-donut-track" cx="60" cy="60" r="50"></circle>
    <g id="agendaDonutSegments"></g>
    <foreignObject x="25" y="35" width="70" height="50"><div xmlns="http://www.w3.org/1999/xhtml" class="agenda-donut-center"><strong><?= number_format($totalStat,0,',','.') ?></strong><span class="small text-secondary">Agenda</span></div></foreignObject>
   </svg>
   <div class="agenda-legend"><span><i style="background:#4388bd"></i>Berlangsung</span><span><i style="background:#d5a34b"></i>Akan datang</span><span><i style="background:#249b91"></i>Selesai</span></div>
  </div></div>
  <div class="col-12 col-lg-8"><div class="agenda-chart-card"><div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2"><div><div class="fw-bold" style="color:#1c3854">Aktivitas Bulanan</div><div class="small text-secondary">Jumlah kejadian agenda per bulan · maksimal 12 bulan terakhir pada rentang</div></div><span class="badge text-bg-light">Tren kegiatan</span></div>
   <?php if (!empty($grafikBulanan)): ?><div class="agenda-month-chart">
    <?php foreach ($grafikBulanan as $loopIndex => $bulan): $tinggi = max(3, ((int) $bulan['jumlah'] / $nilaiMaksBulanan) * 100); ?>
     <div class="agenda-month-item" tabindex="0" role="img" aria-label="<?= esc($bulan['label']) ?>, <?= (int) $bulan['jumlah'] ?> agenda" data-tooltip="<?= esc($bulan['label']) ?>|<?= (int) $bulan['jumlah'] ?> agenda" style="animation-delay:<?= number_format(($loopIndex ?? 0)*.055,3,'.','') ?>s"><span class="agenda-month-count"><?= (int) $bulan['jumlah'] ?></span><div class="agenda-month-bar-wrap"><div class="agenda-month-bar" style="height:<?= number_format($tinggi,2,'.','') ?>%;animation-delay:<?= number_format(($loopIndex ?? 0)*.055,3,'.','') ?>s"></div></div><span class="agenda-month-label"><?= esc($bulan['label']) ?></span></div>
    <?php endforeach ?>
   </div><?php else: ?><div class="d-flex align-items-center justify-content-center text-secondary text-center" style="height:176px">Belum ada data agenda pada periode ini.</div><?php endif ?>
  </div></div>
 </div>
</section>

<section class="public-card bg-white p-3 p-md-4 mb-3">
<form method="get" action="<?= site_url('agenda') ?>" class="filter-agenda">
<div class="row g-3 align-items-end">
<div class="col-12 col-md-4 col-xl-3">
<label for="agenda-publik-q" class="form-label small fw-semibold">Pencarian</label>
<input type="search" class="form-control form-control-sm" id="agenda-publik-q" name="q" value="<?= esc($kataKunci) ?>" placeholder="Cari agenda...">
</div>
<div class="col-6 col-md-4 col-xl-2">
<label for="agenda-publik-status" class="form-label small fw-semibold">Status</label>
<select class="form-select form-select-sm" id="agenda-publik-status" name="status">
<option value="">Semua status</option>
<?php foreach (['TERJADWAL'=>'Terjadwal','BERLANGSUNG'=>'Berlangsung','SELESAI'=>'Selesai','DITUNDA'=>'Ditunda'] as $nilai=>$label): ?>
<option value="<?= esc($nilai) ?>" <?= $filterStatus === $nilai ? 'selected' : '' ?>><?= esc($label) ?></option>
<?php endforeach ?>
</select>
</div>
<div class="col-6 col-md-4 col-xl-2">
<label for="agenda-publik-jenis" class="form-label small fw-semibold">Jenis</label>
<select class="form-select form-select-sm" id="agenda-publik-jenis" name="jenis_agenda_id">
<option value="">Semua jenis</option>
<?php foreach ($daftarJenis as $jenis): ?>
<option value="<?= (int) $jenis['id'] ?>" <?= $filterJenis === (int) $jenis['id'] ? 'selected' : '' ?>><?= esc($jenis['nama_jenis']) ?></option>
<?php endforeach ?>
</select>
</div>
<div class="col-6 col-md-3 col-xl-2">
<label for="agenda-publik-tahun" class="form-label small fw-semibold">Tahun</label>
<select class="form-select form-select-sm" id="agenda-publik-tahun" name="tahun">
<option value="TANGGAL" <?= $filterTahun === 'TANGGAL' ? 'selected' : '' ?>>Sesuai Tanggal Dipilih</option>
<?php for ($y=$tahunMaksimum; $y >= $tahunMinimum; $y--): ?>
<option value="<?= $y ?>" <?= (int)$filterTahun === $y ? 'selected' : '' ?>><?= $y ?></option>
<?php endfor ?>
</select>
</div>
<div class="col-6 col-md-5 col-xl-3">
<div class="filter-actions">
<button class="btn btn-sm btn-primary flex-grow-1 px-3" type="submit"><i class="bi bi-search me-1"></i>Terapkan filter</button>
<a class="btn btn-sm btn-outline-secondary px-3" href="<?= site_url('agenda') ?>" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
</div>
</div>
<div class="col-6 col-md-3 col-xl-3">
<label for="agenda-publik-dari" class="form-label small fw-semibold">Tanggal mulai</label>
<input type="date" class="form-control form-control-sm" id="agenda-publik-dari" name="tanggal_dari" value="<?= esc($tanggalDari) ?>">
</div>
<div class="col-6 col-md-3 col-xl-3">
<label for="agenda-publik-sampai" class="form-label small fw-semibold">Tanggal akhir</label>
<input type="date" class="form-control form-control-sm" id="agenda-publik-sampai" name="tanggal_sampai" value="<?= esc($tanggalSampai) ?>">
</div>
<div class="col-12 col-md-6 col-xl-6 d-flex align-items-end">
<div class="form-text">Gunakan rentang tanggal atau tahun. Jika keduanya dipilih, tahun harus sesuai dengan tanggal mulai dan akhir.</div>
</div>
</div>
</form>
</section>

<section class="public-card bg-white mb-3">
<div class="p-3 p-md-4 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
<div><h2 class="h5 fw-bold mb-1">Kalender Agenda</h2><p class="small text-secondary mb-0">Kalender publik · hanya dapat dilihat</p></div>
<div class="d-flex align-items-center gap-3">
<button type="button" class="btn btn-sm btn-outline-primary px-3" id="agenda-publik-pilih-rentang"><i class="bi bi-calendar-range me-1"></i>Pilih Rentang</button>
<span class="badge text-bg-light"><?= count($daftarAgenda) ?> agenda</span>
</div>
</div>
<div class="p-3 p-md-4"><div class="d-flex flex-wrap gap-3 small mb-3"><span><i class="bi bi-square-fill text-danger me-1"></i>Sabtu/Minggu dan Libur Nasional</span><span><i class="bi bi-square-fill me-1" style="color:#e69a27"></i>Cuti Bersama</span></div><div id="kalender-agenda-publik"></div></div>
</section>

<section class="public-card bg-white p-3 p-md-4">
<div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 fw-bold mb-0">Daftar Agenda</h2><span class="small text-secondary" id="agenda-publik-jumlah"><?= count($daftarAgenda) ?> agenda</span></div>
<ul class="nav nav-pills nav-fill gap-2 mb-3" id="agenda-publik-tab" role="tablist">
<li class="nav-item" role="presentation"><button class="nav-link active" type="button" data-kelompok="BERLANGSUNG">Berlangsung</button></li>
<li class="nav-item" role="presentation"><button class="nav-link" type="button" data-kelompok="DATANG">Akan Datang</button></li>
<li class="nav-item" role="presentation"><button class="nav-link" type="button" data-kelompok="SELESAI">Selesai</button></li>
</ul>
<div class="small text-secondary mb-3">Agenda tahun <?= esc($filterTahun) ?> yang belum ditandai selesai, termasuk agenda yang tanggalnya telah lewat.</div>
<div id="agenda-publik-daftar-kosong" class="text-center text-secondary py-4 d-none">Tidak ada agenda pada kelompok ini untuk tahun <?= esc($filterTahun) ?>.</div>
<?php if (!empty($daftarAgenda)): ?>
<div class="d-grid gap-2">
<?php foreach ($daftarAgenda as $agenda): $tanggal=strtotime($agenda['tanggal_mulai']); $kelompokAgenda=($agenda['status']==='SELESAI'?'SELESAI':($agenda['tanggal_mulai'] > date('Y-m-d')?'DATANG':'BERLANGSUNG')); $statusTampilan=$kelompokAgenda==='BERLANGSUNG'?'BERLANGSUNG':$agenda['status']; ?>
<article class="agenda-publik-list-item" data-kelompok="<?= esc($kelompokAgenda) ?>">
<div class="agenda-publik-date"><strong><?= esc(date('d',$tanggal)) ?></strong><span class="small text-uppercase"><?= esc(date('M Y',$tanggal)) ?></span></div>
<div class="flex-grow-1 min-w-0">
<div class="d-flex flex-wrap align-items-center gap-2 mb-1"><strong><?= esc($agenda['judul']) ?></strong><span class="badge text-bg-light"><?= esc($agenda['jenis']) ?></span><span class="badge text-bg-secondary"><?= esc(str_replace('_',' ',$statusTampilan)) ?></span></div>
<?php if ($agenda['deskripsi'] !== ''): ?><p class="text-secondary small mb-2"><?= nl2br(esc($agenda['deskripsi'])) ?></p><?php endif ?>
<div class="agenda-publik-meta">
<span><i class="bi bi-calendar3"></i><?= esc(date('d/m/Y',strtotime($agenda['tanggal_mulai']))) ?><?= $agenda['tanggal_selesai'] !== $agenda['tanggal_mulai'] ? ' – '.esc(date('d/m/Y',strtotime($agenda['tanggal_selesai']))) : '' ?></span>
<span><i class="bi bi-clock"></i><?= (int)$agenda['sepanjang_hari'] === 1 ? 'Sepanjang hari' : esc(substr((string)($agenda['waktu_mulai'] ?? '--:--'),0,5).(!empty($agenda['waktu_selesai']) ? ' – '.substr($agenda['waktu_selesai'],0,5) : '')) ?></span>
<?php if ($agenda['lokasi'] !== ''): ?><span><i class="bi bi-geo-alt"></i><?= esc($agenda['lokasi']) ?></span><?php endif ?>
</div>
</div>
</article>
<?php endforeach ?>
</div>
<?php endif ?>
</section>
</main>
<footer class="container text-center small text-secondary pb-4">ATLAS · Adaptive Task, Life &amp; Activity System</footer>
<script src="<?= base_url('assets/fullcalendar/index.global.min.js') ?>?v=6.1.22"></script>
<script src="<?= base_url('assets/fullcalendar/locales-all.global.min.js') ?>?v=6.1.22"></script>
<script src="<?= base_url('assets/sweetalert2/sweetalert2.all.min.js') ?>?v=11.26.26"></script>
<script>
document.addEventListener('DOMContentLoaded',function(){
 const data=<?= json_encode($daftarAgenda,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;
 const el=document.getElementById('kalender-agenda-publik');
 const inputDari=document.getElementById('agenda-publik-dari');
 const inputSampai=document.getElementById('agenda-publik-sampai');
 const tombol=document.getElementById('agenda-publik-pilih-rentang');
 const filterTahun=document.getElementById('agenda-publik-tahun');
 const formFilter=document.querySelector('.filter-agenda');
 if(filterTahun&&formFilter){
  [inputDari,inputSampai].forEach(input=>input.addEventListener('change',()=>{if(inputDari.value||inputSampai.value)filterTahun.value='TANGGAL';}));
  filterTahun.addEventListener('change',()=>{if(filterTahun.value!=='TANGGAL'){inputDari.value='';inputSampai.value='';}});
 }
 if(!el||typeof FullCalendar==='undefined')return;
 let modeRentang=false,tanggalAwal=null;
 const events=data.map((a,i)=>({id:String(a.id)+'-'+i,title:a.judul,start:a.sepanjang_hari?a.tanggal_mulai:a.tanggal_mulai+(a.waktu_mulai?'T'+a.waktu_mulai:''),end:a.sepanjang_hari?a.tanggal_selesai:(a.waktu_selesai?a.tanggal_selesai+'T'+a.waktu_selesai:undefined),allDay:Boolean(a.sepanjang_hari),backgroundColor:a.warna||'#2878C7',borderColor:a.warna||'#2878C7',extendedProps:a}));
 const kalender=new FullCalendar.Calendar(el,{
  initialView:'dayGridMonth',initialDate:<?= json_encode($tanggalKalenderAwal) ?>,locale:'id',height:'auto',firstDay:1,dayMaxEvents:3,
  headerToolbar:{left:'prev,next today',center:'title',right:'dayGridMonth,timeGridWeek,timeGridDay,listMonth'},
  buttonText:{today:'Hari ini',month:'Bulan',week:'Minggu',day:'Hari',list:'Daftar'},
events:async function(info,success,failure){
 try{
  const tanggalLokal=d=>d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0');
  const awal=tanggalLokal(info.start);
  const akhir=tanggalLokal(new Date(info.end.getFullYear(),info.end.getMonth(),info.end.getDate()-1));
  const parameter=new URLSearchParams({start:awal,end:akhir});
  const respons=await fetch("<?= site_url('agenda/hari-libur') ?>".replace(/^"|"$/g,'' )+'?'+parameter.toString(),{headers:{'Accept':'application/json'}});
  const hasil=await respons.json();
  if(!respons.ok||!hasil.berhasil)throw new Error(hasil.pesan||'Data hari libur gagal dimuat.');
  const eventLibur=(hasil.data||[]).map((item,i)=>{
   const nasional=item.jenis_libur==='LIBUR_NASIONAL';
   return {id:'libur-'+item.tanggal_libur+'-'+i,title:item.keterangan,start:item.tanggal_libur,allDay:true,backgroundColor:nasional?'#dc3545':'#e69a27',borderColor:nasional?'#dc3545':'#e69a27',classNames:[nasional?'event-libur-nasional':'event-cuti-bersama'],extendedProps:{tipe_event:'HARI_LIBUR',jenis_libur:item.jenis_libur,keterangan:item.keterangan}};
  });
  success(events.concat(eventLibur));
 }catch(error){console.warn('Hari libur publik gagal dimuat:',error);success(events);}
},
  dateClick:function(info){
   if(!modeRentang)return;
   const tanggal=info.dateStr.slice(0,10);
   if(!tanggalAwal){
    tanggalAwal=tanggal;inputDari.value=tanggal;inputSampai.value='';
    kalender.getEventById('agenda-publik-rentang')?.remove();
    kalender.addEvent({id:'agenda-publik-rentang',start:tanggal,end:tanggal,display:'background',color:'rgba(65,145,220,.28)'});
    return;
   }
   let awal=tanggalAwal,akhir=tanggal;if(akhir<awal)[awal,akhir]=[akhir,awal];
   kalender.getEventById('agenda-publik-rentang')?.remove();
   const bagianAkhir=akhir.split('-').map(Number);
   const hariBerikutnya=new Date(bagianAkhir[0],bagianAkhir[1]-1,bagianAkhir[2]+1);
   const akhirEksklusif=hariBerikutnya.getFullYear()+'-'+String(hariBerikutnya.getMonth()+1).padStart(2,'0')+'-'+String(hariBerikutnya.getDate()).padStart(2,'0');
   kalender.addEvent({id:'agenda-publik-rentang',start:awal,end:akhirEksklusif,display:'background',color:'rgba(65,145,220,.28)'});
   inputDari.value=awal;inputSampai.value=akhir;tanggalAwal=null;modeRentang=false;
   tombol.classList.remove('active');tombol.innerHTML='<i class="bi bi-calendar-range me-1"></i>Pilih Rentang';
   Swal.fire({toast:true,position:'top-end',icon:'success',title:'Rentang tanggal dipilih. Tekan Terapkan filter.',showConfirmButton:false,timer:2400});
  },
  eventClick:function(info){
   const a=info.event.extendedProps;
   if(a.tipe_event==='HARI_LIBUR'){Swal.fire({title:a.jenis_libur==='CUTI_BERSAMA'?'Cuti Bersama':'Libur Nasional',text:a.keterangan,icon:'info',confirmButtonText:'Tutup',confirmButtonColor:'#24466d'});return;}
   const aman=s=>String(s??'').replace(/[&<>"]/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[ch]));
   const tanggal=a.tanggal_mulai+(a.tanggal_selesai!==a.tanggal_mulai?' – '+a.tanggal_selesai:'');
   const waktu=a.sepanjang_hari?'Sepanjang hari':(a.waktu_mulai||'Waktu belum ditentukan')+(a.waktu_selesai?' – '+a.waktu_selesai:'');
   Swal.fire({title:aman(a.judul),html:'<div class="text-start"><p><span class="badge text-bg-light">'+aman(a.jenis)+'</span></p><p><i class="bi bi-calendar3 me-2"></i>'+aman(tanggal)+'</p><p><i class="bi bi-clock me-2"></i>'+aman(waktu)+'</p>'+(a.lokasi?'<p><i class="bi bi-geo-alt me-2"></i>'+aman(a.lokasi)+'</p>':'')+(a.deskripsi?'<div class="border-top pt-3 text-secondary">'+aman(a.deskripsi).replace(/\n/g,'<br>')+'</div>':'')+'</div>',confirmButtonText:'Tutup',confirmButtonColor:'#24466d'});
  }
 });
 kalender.render();
 // Kelompok daftar publik mengikuti status selesai dan tanggal agenda.
  const daftarPublik=document.getElementById('agenda-publik-daftar-kosong');
  const jumlahPublik=document.getElementById('agenda-publik-jumlah');
  const tabPublik=document.getElementById('agenda-publik-tab');
  const itemPublik=Array.from(document.querySelectorAll('.agenda-publik-list-item'));
  function tampilkanKelompokPublik(kelompok){
   let terlihat=0;
   itemPublik.forEach(item=>{
    const tampil=item.dataset.kelompok===kelompok;
    item.hidden=!tampil;
    if(tampil)terlihat++;
   });
   jumlahPublik.textContent=terlihat+' agenda';
   daftarPublik.classList.toggle('d-none',terlihat>0);
   tabPublik.querySelectorAll('[data-kelompok]').forEach(tab=>tab.classList.toggle('active',tab.dataset.kelompok===kelompok));
  }
  tabPublik.addEventListener('click',function(event){
   const tab=event.target.closest('[data-kelompok]');
   if(tab)tampilkanKelompokPublik(tab.dataset.kelompok);
  });
  tampilkanKelompokPublik('BERLANGSUNG');
  tombol.addEventListener('click',function(){
  modeRentang=!modeRentang;tanggalAwal=null;kalender.getEventById('agenda-publik-rentang')?.remove();this.classList.toggle('active',modeRentang);
  this.innerHTML=modeRentang?'<i class="bi bi-x-circle me-1"></i>Batal pilih rentang':'<i class="bi bi-calendar-range me-1"></i>Pilih Rentang';
  if(modeRentang)Swal.fire({toast:true,position:'top-end',icon:'info',title:'Klik tanggal awal, lalu tanggal akhir pada kalender.',showConfirmButton:false,timer:2600});
 });
});
</script>
<script>
document.addEventListener('DOMContentLoaded',function(){
 const tooltip=document.createElement('div');tooltip.className='agenda-chart-tooltip';tooltip.setAttribute('role','status');document.body.appendChild(tooltip);
 function showTip(el,event){const parts=(el.dataset.tooltip||'').split('|');tooltip.textContent=parts[0]+': '+(parts[1]||'');tooltip.classList.add('show');moveTip(event,el);}
 function moveTip(event,el){const r=el.getBoundingClientRect();const x=event&&event.clientX?event.clientX:r.left+r.width/2;const y=event&&event.clientY?event.clientY:r.top;tooltip.style.left=Math.min(window.innerWidth-tooltip.offsetWidth-10,Math.max(10,x+12))+'px';tooltip.style.top=Math.max(8,y-tooltip.offsetHeight-12)+'px';}
 function hideTip(){tooltip.classList.remove('show');}
 document.querySelectorAll('.agenda-month-item[data-tooltip]').forEach(el=>{
  el.addEventListener('mouseenter',e=>showTip(el,e));el.addEventListener('mousemove',e=>moveTip(e,el));el.addEventListener('mouseleave',hideTip);
  el.addEventListener('focus',()=>showTip(el));el.addEventListener('blur',hideTip);
 });
 const data=[
  {label:'Berlangsung',value:<?= $berlangsungStat ?>,color:'#4388bd'},
  {label:'Akan datang',value:<?= $datangStat ?>,color:'#d5a34b'},
  {label:'Selesai',value:<?= $selesaiStat ?>,color:'#249b91'}
 ];
 const total=data.reduce((n,x)=>n+x.value,0),radius=50,circ=2*Math.PI*radius,group=document.getElementById('agendaDonutSegments');
 if(group&&total>0){
  let offset=0;
  data.forEach(item=>{
   if(!item.value)return;
   const length=item.value/total*circ;
   const circle=document.createElementNS('http://www.w3.org/2000/svg','circle');
   circle.setAttribute('class','agenda-donut-segment');circle.setAttribute('cx','60');circle.setAttribute('cy','60');circle.setAttribute('r',radius);circle.setAttribute('stroke',item.color);circle.setAttribute('color',item.color);
   circle.style.setProperty('--dash',length);circle.style.strokeDashoffset=String(-offset);
   circle.dataset.tooltip=item.label+'|'+item.value+' agenda ('+Math.round(item.value/total*100)+'%)';
   circle.setAttribute('tabindex','0');circle.setAttribute('role','img');circle.setAttribute('aria-label',circle.dataset.tooltip);
   circle.addEventListener('mouseenter',e=>showTip(circle,e));circle.addEventListener('mousemove',e=>moveTip(e,circle));circle.addEventListener('mouseleave',hideTip);
   circle.addEventListener('focus',()=>showTip(circle));circle.addEventListener('blur',hideTip);
   group.appendChild(circle);offset+=length;
  });
 }
 const reduced=window.matchMedia&&window.matchMedia('(prefers-reduced-motion: reduce)').matches;
 if(!reduced){
  document.querySelectorAll('.agenda-stat-value').forEach(el=>{
   const target=Number(el.textContent.replace(/[^0-9]/g,''));if(!target)return;
   const start=performance.now(),duration=850;
   function tick(now){const p=Math.min(1,(now-start)/duration),ease=1-Math.pow(1-p,3);el.textContent=new Intl.NumberFormat('id-ID').format(Math.round(target*ease));if(p<1)requestAnimationFrame(tick);}
   requestAnimationFrame(tick);
  });
 }
});
</script>
</body>
</html>
