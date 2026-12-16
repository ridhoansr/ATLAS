<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<div class="card-saku panel mb-3 report-hero">
    <div class="panel-head flex-wrap">
        <div class="report-heading">
            <div class="eyebrow">FINANCIAL OVERVIEW</div>
            <h5 class="panel-title">Laporan Bulanan</h5>
            <div class="panel-subtitle">Ringkasan pemasukan, pengeluaran, rincian item transaksi, dan realisasi anggaran.</div>
        </div>
        <form method="get" class="filter-row">
            <input class="form-control" type="month" name="periode" value="<?= esc($data['period']) ?>" aria-label="Periode laporan">
            <button class="btn-soft" type="submit"><i class="bi bi-filter"></i> Tampilkan</button>
            <a class="btn-saku" href="<?= site_url('home/saku-baiman/laporan/pdf?periode=' . $data['period']) ?>"><i class="bi bi-file-pdf"></i> PDF</a>
        </form>
    </div>
</div>
<div class="row g-3 mb-3 report-metrics">
    <div class="col-12 col-md-6">
        <div class="metric-card card-saku" style="--tint:#e4f5ed;--accent:#15966d">
            <div class="metric-top"><span class="metric-label">Total Pemasukan</span><span class="metric-icon"><i class="bi bi-arrow-down-left-circle"></i></span></div>
            <div class="metric-value"><?= saku_rupiah($data['income']) ?></div>
            <div class="small-muted mt-2">Akumulasi pemasukan selama <?= esc($data['periodLabel']) ?></div>
        </div>
    </div>
    <div class="col-12 col-md-6">
        <div class="metric-card card-saku" style="--tint:#fff0eb;--accent:#df765e">
            <div class="metric-top"><span class="metric-label">Total Pengeluaran</span><span class="metric-icon"><i class="bi bi-arrow-up-right-circle"></i></span></div>
            <div class="metric-value"><?= saku_rupiah($data['expense']) ?></div>
            <div class="small-muted mt-2">Akumulasi pengeluaran selama <?= esc($data['periodLabel']) ?></div>
        </div>
    </div>
</div>
<div class="card-saku panel mb-3">
    <div class="panel-head mb-3"><div><h5 class="panel-title">Rincian Transaksi</h5><div class="panel-subtitle">Setiap item ditampilkan bersama kategori dan subkategori masing-masing.</div></div><span class="report-count"><?= count($data['transactions']) ?> transaksi</span></div>
    <div class="table-responsive report-table-wrap">
        <table class="table table-saku align-middle">
            <thead><tr><th>Tanggal</th><th>Jenis</th><th>Deskripsi</th><th>Nama Item</th><th>Kategori</th><th>Subkategori</th><th class="text-end">Nominal Item</th></tr></thead>
            <tbody>
            <?php foreach ($data['transactions'] as $transaction): ?>
                <?php $items = $data['itemsByTransaction'][(int) $transaction['id']] ?? []; ?>
                <?php if (!$items): ?>
                    <tr><td><?= saku_date($transaction['transaction_date']) ?></td><td><span class="report-pill <?= $transaction['type'] === 'income' ? 'income' : 'expense' ?>"><?= $transaction['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran' ?></span></td><td><?= esc($transaction['description']) ?></td><td><?= esc($transaction['description']) ?></td><td>-</td><td>-</td><td class="text-end fw-bold"><?= saku_rupiah($transaction['total_amount']) ?></td></tr>
                <?php else: ?>
                    <?php foreach ($items as $index => $item): ?>
                        <tr>
                            <td><?= $index === 0 ? saku_date($transaction['transaction_date']) : '<span class="text-muted">↳</span>' ?></td>
                            <td><?= $index === 0 ? '<span class="report-pill ' . ($transaction['type'] === 'income' ? 'income' : 'expense') . '">' . ($transaction['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran') . '</span>' : '' ?></td>
                            <td><?= $index === 0 ? esc($transaction['description']) : '<span class="text-muted">Item lanjutan</span>' ?></td>
                            <td><?= esc($item['item_name']) ?></td><td><?= esc($item['category_name']) ?></td><td><?= esc($item['subcategory_name']) ?></td>
                            <td class="text-end fw-semibold"><?= saku_rupiah($item['amount']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="report-total-row"><td colspan="6" class="text-end">Total transaksi #<?= (int) $transaction['id'] ?></td><td class="text-end fw-bold"><?= saku_rupiah($transaction['total_amount']) ?></td></tr>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if (!$data['transactions']): ?><tr><td colspan="7" class="text-center small-muted py-4">Belum ada transaksi pada periode ini.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="card-saku panel">
    <div class="panel-head mb-3"><div><h5 class="panel-title">Realisasi Anggaran</h5><div class="panel-subtitle">Perbandingan pagu dan realisasi untuk setiap subkategori.</div></div></div>
    <div class="table-responsive report-table-wrap">
        <table class="table table-saku align-middle"><thead><tr><th>Kategori</th><th>Subkategori</th><th class="text-end">Pagu</th><th class="text-end">Realisasi</th><th class="text-end">Sisa</th><th style="min-width:150px">Progress</th></tr></thead>
        <tbody>
        <?php foreach ($data['budgets'] as $budget): ?>
            <?php
                $amount = (float) $budget['budget'];
                $realization = (float) $budget['realization'];
                $percent = $amount > 0 ? ($realization / $amount) * 100 : 0;
                $over = $realization > $amount;
                $reached = $realization == $amount;
                $progressClass = $over ? 'bg-danger' : (($percent >= 80 && !$reached) ? 'bg-warning' : 'bg-success');
            ?>
            <tr><td><?= esc($budget['category_name']) ?></td><td class="fw-semibold"><?= esc($budget['subcategory_name']) ?></td><td class="text-end"><?= saku_rupiah($amount) ?></td><td class="text-end"><?= saku_rupiah($realization) ?></td><td class="text-end fw-semibold <?= $over ? 'text-danger' : '' ?>"><?= saku_rupiah($amount - $realization) ?></td><td><div class="progress report-progress"><div class="progress-bar <?= $progressClass ?>" style="width:<?= min(100, max(0, $percent)) ?>%"></div></div><small class="small-muted"><?= number_format($percent, 1, ',', '.') ?>% · <?= $over ? 'Terlampaui' : ($reached ? 'Tercapai' : ($percent >= 80 ? 'Mendekati batas' : 'Dalam batas')) ?></small></td></tr>
        <?php endforeach; ?>
        <?php if (!$data['budgets']): ?><tr><td colspan="6" class="text-center small-muted py-4">Belum ada anggaran pada periode ini.</td></tr><?php endif; ?>
        </tbody></table>
    </div>
</div>
<style>
.report-hero{background:linear-gradient(125deg,#fff 0%,#f1f7ff 58%,#e9f8fa 100%);border:1px solid #dce8f4;min-width:0;width:100%;max-width:100%}
.report-hero .panel-head{display:flex;align-items:center;justify-content:space-between;gap:1rem;min-width:0}
.report-heading{min-width:0;flex:1 1 260px}
.report-hero .filter-row{display:flex;flex-direction:row;align-items:center;justify-content:flex-end;flex-wrap:wrap;gap:.5rem;margin-left:auto;min-width:0}
.report-hero .filter-row input{width:215px;min-width:0;flex:1 1 170px}
.report-hero .filter-row button,.report-hero .filter-row a{flex:0 0 auto;white-space:nowrap}
.eyebrow{font-size:.68rem;letter-spacing:.16em;font-weight:800;color:#3285bb;margin-bottom:6px}
.report-count{background:#eaf2fc;color:#285c99;border-radius:99px;padding:7px 12px;font-size:.78rem;font-weight:700;white-space:nowrap}
.report-pill{display:inline-flex;padding:5px 9px;border-radius:99px;font-size:.72rem;font-weight:700;white-space:nowrap}
.report-pill.income{background:#e2f6ed;color:#16865e}.report-pill.expense{background:#fff0eb;color:#c75d4b}
.report-total-row td{background:#f3f7fc;color:#43546a;font-size:.82rem;border-top:0}
.report-progress{height:7px;border-radius:20px;background:#e9eef5;margin:2px 0 5px}.report-progress .progress-bar{border-radius:20px}
.report-table-wrap{width:100%;max-width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch}
.report-table-wrap table{min-width:720px}
@media(max-width:767.98px){
 .report-hero .panel-head{align-items:stretch;flex-direction:column}
 .report-hero .filter-row{display:grid;grid-template-columns:minmax(0,1fr);width:100%;margin:8px 0 0;justify-content:stretch}
 .report-hero .filter-row input,.report-hero .filter-row button,.report-hero .filter-row a{width:100%;max-width:100%;min-width:0;justify-content:center}
 .report-metrics>[class*="col-"]{width:100%;max-width:100%}
 .report-count{align-self:flex-start}
}
</style>
<?= $this->endSection() ?>
