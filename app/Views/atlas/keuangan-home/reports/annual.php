<?= $this->extend('atlas/layout') ?><?= $this->section('content') ?>
<div class="card-saku panel mb-3 report-hero">
    <div class="panel-head flex-wrap">
        <div><div class="eyebrow">YEARLY INSIGHTS</div><h5 class="panel-title">Laporan Tahunan</h5><div class="panel-subtitle">Rekap pemasukan dan pengeluaran dari Januari sampai Desember.</div></div>
        <form method="get" class="filter-row"><input class="form-control" type="number" min="2000" max="2100" name="tahun" value="<?= esc($year) ?>"><button class="btn-soft" type="submit"><i class="bi bi-filter"></i> Tampilkan</button><a class="btn-saku" href="<?= site_url('laporan/tahunan/pdf?tahun=' . $year) ?>"><i class="bi bi-file-pdf"></i> PDF</a><a class="btn-saku" href="<?= site_url('laporan/tahunan/excel?tahun=' . $year) ?>"><i class="bi bi-file-earmark-excel"></i> Excel</a></form>
    </div>
</div>
<div class="row g-3 mb-3">
    <?php $totalIncome = array_sum(array_column($months, 'income')); $totalExpense = array_sum(array_column($months, 'expense')); ?>
    <div class="col-md-6"><div class="metric-card card-saku" style="--tint:#e4f5ed;--accent:#15966d"><div class="metric-top"><span class="metric-label">Total Pemasukan <?= esc($year) ?></span><span class="metric-icon"><i class="bi bi-graph-up-arrow"></i></span></div><div class="metric-value"><?= saku_rupiah($totalIncome) ?></div></div></div>
    <div class="col-md-6"><div class="metric-card card-saku" style="--tint:#fff0eb;--accent:#df765e"><div class="metric-top"><span class="metric-label">Total Pengeluaran <?= esc($year) ?></span><span class="metric-icon"><i class="bi bi-graph-down-arrow"></i></span></div><div class="metric-value"><?= saku_rupiah($totalExpense) ?></div></div></div>
</div>
<div class="card-saku panel"><div class="panel-head mb-3"><div><h5 class="panel-title">Rekap Januari–Desember</h5><div class="panel-subtitle">Pilih rincian pada bulan tertentu untuk melihat item transaksi dan anggarannya.</div></div></div><div class="table-responsive"><table class="table table-saku align-middle"><thead><tr><th>Bulan</th><th class="text-end">Pemasukan</th><th class="text-end">Pengeluaran</th><th class="text-end">Selisih</th><th class="text-end">Transaksi</th><th class="text-end">Rincian</th></tr></thead><tbody>
<?php foreach ($months as $month): ?><tr><td class="fw-bold"><?= esc($month['label']) ?></td><td class="text-end text-success"><?= saku_rupiah($month['income']) ?></td><td class="text-end text-danger"><?= saku_rupiah($month['expense']) ?></td><td class="text-end fw-semibold"><?= saku_rupiah($month['income'] - $month['expense']) ?></td><td class="text-end"><?= (int) $month['transaction_count'] ?></td><td class="text-end"><a class="btn-soft" href="<?= site_url('laporan?periode=' . $year . '-' . str_pad((string) $month['month'], 2, '0', STR_PAD_LEFT)) ?>">Lihat Bulan</a></td></tr><?php endforeach; ?>
<tr class="table-light fw-bold"><td>TOTAL</td><td class="text-end"><?= saku_rupiah($totalIncome) ?></td><td class="text-end"><?= saku_rupiah($totalExpense) ?></td><td class="text-end"><?= saku_rupiah($totalIncome - $totalExpense) ?></td><td class="text-end">—</td><td></td></tr>
</tbody></table></div></div>
<style>.report-hero{background:linear-gradient(125deg,#fff 0%,#f1f7ff 58%,#e9f8fa 100%);border:1px solid #dce8f4}.eyebrow{font-size:.68rem;letter-spacing:.16em;font-weight:800;color:#3285bb;margin-bottom:6px}@media(max-width:768px){.report-hero .filter-row{width:100%;flex-wrap:wrap}.report-hero .filter-row .form-control{flex:1 1 100%}}</style>
<?= $this->endSection() ?>
