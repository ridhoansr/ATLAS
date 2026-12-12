<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#172b4d">
<title><?= esc($judul) ?> | ATLAS</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
:root{--atlas-navy:#172b4d;--atlas-blue:#24466d;--atlas-cyan:#49b7c8}
body{background:#f3f6fa;color:#24364b}.public-hero{background:radial-gradient(circle at 85% 20%,#327b98 0,transparent 32%),linear-gradient(120deg,var(--atlas-navy),var(--atlas-blue));color:#fff;border-radius:0 0 24px 24px}
.public-card{border:1px solid #e8edf3;border-radius:16px;box-shadow:0 8px 28px #172b4d0c}.summary-card{height:100%;background:#fff;border:1px solid #e8edf3;border-radius:14px;padding:1rem 1.15rem}.summary-card .label{font-size:.78rem;color:#74849a;font-weight:600}.summary-card strong{display:block;font-size:1.35rem;color:#183b5b;margin-top:.35rem}.table-saving{min-width:720px;margin:0}.table-saving thead th{background:#f4f7fb;color:#5d6d80;font-size:.75rem;letter-spacing:.025em;white-space:nowrap;padding:1rem}.table-saving tbody td{padding:.85rem 1rem;vertical-align:middle}.table-saving .num{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}.table-saving .opening{background:#f8fafc;font-weight:600}.footer-note{color:#8795a7;font-size:.8rem}
@media(max-width:575px){.public-hero{border-radius:0 0 20px 20px}.public-hero h1{font-size:1.65rem}.summary-card strong{font-size:1.15rem}}
</style>
</head>
<body>
<header class="public-hero py-4 py-md-5 mb-4"><div class="container">
<div class="small text-info fw-semibold mb-3"><i class="bi bi-grid-1x2-fill me-1"></i> ATLAS · OFFICE</div>
<h1 class="display-6 fw-bold mb-2"><?= esc($kategori['nama_kategori']) ?></h1>
<p class="text-white-50 mb-0">Informasi pencatatan kas kategori · Tahun <?= esc($periode['tahun']) ?></p>
</div></header>
<main class="container pb-5">
<section class="row g-3 mb-3">
<div class="col-12 col-md-4"><div class="summary-card"><div class="label">SALDO AWAL</div><strong><?= esc('Rp ' . number_format((float)$kategori['saldo_awal'],0,',','.')) ?></strong><small class="text-secondary"><?= esc(date('d/m/Y',strtotime($kategori['tanggal_saldo_awal']))) ?></small></div></div>
<div class="col-12 col-md-4"><div class="summary-card"><div class="label">JUMLAH TRANSAKSI</div><strong><?= count($transaksi) ?></strong><small class="text-secondary">Transaksi tercatat pada periode ini</small></div></div>
<div class="col-12 col-md-4"><div class="summary-card"><div class="label">SALDO AKHIR</div><strong><?= esc('Rp ' . number_format($saldoAkhir,0,',','.')) ?></strong><small class="text-secondary">Per <?= esc($periode['tahun']) ?></small></div></div>
</section>
<section class="public-card bg-white p-3 p-md-4">
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
<div><h2 class="h5 fw-bold mb-1">Riwayat Transaksi</h2><p class="small text-secondary mb-0">Rincian pemasukan, pengeluaran, dan saldo berjalan.</p></div>
<span class="badge rounded-pill text-bg-light border px-3 py-2"><?= esc($periode['status'] === 'DITUTUP' ? 'Periode ditutup' : 'Periode berjalan') ?></span>
</div>
<div class="table-responsive"><table class="table table-saving align-middle">
<thead><tr><th>TANGGAL</th><th>ITEM / KETERANGAN</th><th class="text-end">MASUK (RP)</th><th class="text-end">KELUAR (RP)</th><th class="text-end">SALDO (RP)</th></tr></thead>
<tbody>
<tr class="opening"><td><?= esc(date('d/m/Y',strtotime($kategori['tanggal_saldo_awal']))) ?></td><td>Saldo Awal</td><td class="num"><?= esc(number_format((float)$kategori['saldo_awal'],0,',','.')) ?></td><td class="num">—</td><td class="num"><?= esc(number_format((float)$kategori['saldo_awal'],0,',','.')) ?></td></tr>
<?php if (!$transaksi): ?><tr><td colspan="5" class="text-center text-secondary py-5">Belum ada transaksi.</td></tr><?php else: foreach ($transaksi as $baris): ?>
<tr><td><?= esc(date('d/m/Y',strtotime($baris['tanggal']))) ?></td><td><?= esc($baris['item']) ?></td><td class="num"><?= (float)$baris['masuk'] > 0 ? esc(number_format((float)$baris['masuk'],0,',','.')) : '—' ?></td><td class="num"><?= (float)$baris['keluar'] > 0 ? esc(number_format((float)$baris['keluar'],0,',','.')) : '—' ?></td><td class="num fw-semibold"><?= esc(number_format((float)$baris['saldo'],0,',','.')) ?></td></tr>
<?php endforeach; endif; ?>
</tbody></table></div>
</section>
<p class="footer-note text-center mt-3 mb-0">Informasi ini ditampilkan untuk umum dalam mode baca-saja. ATLAS · OFFICE</p>
</main>
</body></html>
