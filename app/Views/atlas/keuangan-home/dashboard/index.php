<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>

<form class="filter-row dashboard-filter mb-3" method="get">
    <label class="form-label mb-0" for="dashboard-period">Periode</label>
    <input id="dashboard-period" class="form-control" type="month" name="periode" value="<?= esc($period) ?>">
    <button class="btn-saku" type="submit"><i class="bi bi-funnel"></i>Terapkan</button>
</form>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card-saku metric-card" style="--tint:#e8f0fc;--accent:#2769b4">
            <div class="metric-top"><span class="metric-label">Saldo Berjalan</span><span class="metric-icon"><i class="bi bi-wallet2"></i></span></div>
            <div class="metric-value"><?= saku_rupiah($runningBalance) ?></div>
            <div class="metric-caption">Sisa saldo periode terpilih</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card-saku metric-card" style="--tint:#e4f5ed;--accent:#18966b">
            <div class="metric-top"><span class="metric-label">Pemasukan</span><span class="metric-icon"><i class="bi bi-arrow-down-left-circle"></i></span></div>
            <div class="metric-value"><?= saku_rupiah($income) ?></div>
            <div class="metric-caption">Total pemasukan bulan ini</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card-saku metric-card" style="--tint:#fff0eb;--accent:#df765e">
            <div class="metric-top"><span class="metric-label">Pengeluaran</span><span class="metric-icon"><i class="bi bi-arrow-up-right-circle"></i></span></div>
            <div class="metric-value"><?= saku_rupiah($expense) ?></div>
            <div class="metric-caption">Total pengeluaran bulan ini</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card-saku metric-card" style="--tint:#f0ebfa;--accent:#8974be">
            <div class="metric-top"><span class="metric-label">Tabungan Bulan Ini</span><span class="metric-icon"><i class="bi bi-piggy-bank"></i></span></div>
            <div class="metric-value"><?= saku_rupiah($savingBalance) ?></div>
            <div class="metric-caption">Tabungan pada periode terpilih</div>
        </div>
    </div>
</div>

<!-- Baris 1: Komposisi pemasukan dan pengeluaran berdampingan -->
<div class="row g-3 mb-3 dashboard-chart-row">
    <div class="col-12 col-lg-6">
        <section class="card-saku panel chart-panel h-100">
            <div class="panel-head"><div><h5 class="panel-title">Komposisi Pemasukan</h5><div class="panel-subtitle">Persentase tiap kategori pemasukan</div></div></div>
            <div class="chart-wrap chart-wrap-donut"><canvas id="incomeDonut" aria-label="Grafik komposisi pemasukan"></canvas></div>
        </section>
    </div>
    <div class="col-12 col-lg-6">
        <section class="card-saku panel chart-panel h-100">
            <div class="panel-head"><div><h5 class="panel-title">Komposisi Pengeluaran</h5><div class="panel-subtitle">Persentase pengeluaran berdasarkan kategori</div></div></div>
            <div class="chart-wrap chart-wrap-donut"><canvas id="expenseDonut" aria-label="Grafik komposisi pengeluaran"></canvas></div>
        </section>
    </div>
</div>

<!-- Baris 2: Pengeluaran per subkategori dan tren bulanan berdampingan -->
<div class="row g-3 mb-3 dashboard-chart-row">
    <div class="col-12 col-lg-6">
        <section class="card-saku panel chart-panel h-100">
            <div class="panel-head"><div><h5 class="panel-title">Pengeluaran per Subkategori</h5><div class="panel-subtitle">Pilih kategori untuk melihat rincian pengeluaran</div></div></div>
            <form method="get" class="dashboard-chart-filter">
                <input type="hidden" name="periode" value="<?= esc($period) ?>">
                <label class="visually-hidden" for="dashboard-category">Pilih kategori</label>
                <select id="dashboard-category" class="form-select form-select-sm" name="kategori" onchange="this.form.submit()">
                    <option value="0">Semua kategori</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= $selectedCategory === (int)$c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
                    <?php endforeach ?>
                </select>
            </form>
            <div class="chart-wrap chart-wrap-donut"><canvas id="subDonut" aria-label="Grafik pengeluaran per subkategori"></canvas></div>
        </section>
    </div>
    <div class="col-12 col-lg-6">
        <section class="card-saku panel chart-panel h-100">
            <div class="panel-head"><div><h5 class="panel-title">Tren Pemasukan &amp; Pengeluaran</h5><div class="panel-subtitle">Perbandingan enam bulan terakhir</div></div></div>
            <div class="chart-wrap chart-wrap-trend"><canvas id="trendChart" aria-label="Grafik tren pemasukan dan pengeluaran"></canvas></div>
        </section>
    </div>
</div>

<!-- Baris 3: Monitoring anggaran memenuhi lebar konten -->
<section class="card-saku panel dashboard-budget-panel mb-3">
    <div class="panel-head">
        <div><h5 class="panel-title">Monitoring Anggaran</h5><div class="panel-subtitle">Realisasi terhadap pagu pada periode terpilih</div></div>
        <?php if (empty($isRekap)): ?><a class="btn-saku" href="<?= site_url('anggaran?periode=' . $period) ?>"><i class="bi bi-wallet"></i>Kelola Anggaran</a><?php endif ?>
    </div>
    
<?php if ($budgets): ?>
    <div class="budget-grid">
        <?php foreach ($budgets as $b):
            $pct = (float)$b['budget'] > 0
                ? (float)$b['realization'] / (float)$b['budget'] * 100
                : 0;

            $col = $pct >= 100
                ? '#e77c68'
                : ($pct >= 80 ? '#d2a24c' : '#16a69e');

            $subcategories = array_filter(
                array_map('trim', explode(',', (string)$b['subcategory_name']))
            );
        ?>
            <div class="budget-item">

                <div class="budget-item-head">
                    <div class="budget-name">
                        <span class="budget-category">
                            <?= esc($b['category_name']) ?>
                        </span>
                        <span class="budget-separator">:</span>
                        <strong>
                            <?= esc($b['subcategory_name']) ?>
                        </strong>
                    </div>

                    <div class="budget-percent" style="color:<?= $col ?>">
                        <?= number_format($pct, 1, ',', '.') ?>%
                    </div>
                </div>

                <div class="budget-values">
                    <div>
                        <span class="budget-value-label">Realisasi</span>
                        <strong><?= saku_rupiah($b['realization']) ?></strong>
                    </div>
                    <div class="text-end">
                        <span class="budget-value-label">Pagu Anggaran</span>
                        <strong><?= saku_rupiah($b['budget']) ?></strong>
                    </div>
                </div>

                <div class="progress-saku budget-progress">
                    <span style="width:<?= min(100, max(0, $pct)) ?>%;background:<?= $col ?>"></span>
                </div>

               
<?php if ($pct > 100): ?>
    <div class="budget-status status-over">
        <i class="bi bi-exclamation-triangle-fill"></i>
        Anggaran terlampaui
    </div>
<?php elseif ($pct == 100): ?>
    <div class="budget-status status-reached">
        <i class="bi bi-check-circle-fill"></i>
        Anggaran tercapai
    </div>
<?php elseif ($pct >= 80): ?>
    <div class="budget-status status-warning">
        <i class="bi bi-exclamation-circle"></i>
        Mendekati batas anggaran
    </div>
<?php endif ?>

                <?php if ($subcategories): ?>
                    <div class="budget-subcategories">
                        <span class="budget-sub-label">SUBKATEGORI</span>
                        <div class="budget-chips">
                            <?php foreach ($subcategories as $sub): ?>
                                <span class="budget-chip"><?= esc($sub) ?></span>
                            <?php endforeach ?>
                        </div>
                    </div>
                <?php endif ?>

            </div>
        <?php endforeach ?>
    </div>
<?php else: ?>
    <div class="empty-state">
        <i class="bi bi-wallet2"></i>
        Belum ada anggaran untuk periode ini.
        <?php if (empty($isRekap)): ?>
            <br>
            <a class="btn-saku mt-3" href="<?= site_url('anggaran?periode=' . $period) ?>">
                Kelola Anggaran
            </a>
        <?php endif ?>
    </div>
<?php endif ?>
</section>

<!-- Baris 4: Transaksi terbaru -->
<section class="card-saku panel dashboard-recent-panel">
    <div class="panel-head"><div><h5 class="panel-title">Transaksi Terbaru</h5><div class="panel-subtitle">Delapan transaksi terakhir</div></div><?php if (empty($isRekap)): ?><a class="btn-soft" href="<?= site_url('transaksi') ?>">Lihat Semua <i class="bi bi-arrow-right"></i></a><?php endif ?></div>
    <div class="table-responsive">
        <table class="table table-saku align-middle">
            <thead><tr><th>Tanggal</th><th>Jenis</th><th>Deskripsi</th><th class="text-end">Nominal</th><?php if (empty($isRekap)): ?><th></th><?php endif ?></tr></thead>
            <tbody>
                <?php foreach ($recent as $r): ?>
                    <tr>
                        <td><?= saku_date($r['transaction_date']) ?></td>
                        <td><span class="badge-soft <?= $r['type'] === 'income' ? 'badge-income' : 'badge-expense' ?>"><?= $r['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran' ?></span></td>
                        <td><?= esc($r['description']) ?></td>
                        <td class="text-end fw-bold text-nowrap"><?= saku_rupiah($r['total_amount']) ?></td>
                        <?php if (empty($isRekap)): ?><td class="text-end"><a class="btn-soft" href="<?= site_url('transaksi/' . $r['id']) ?>">Detail</a></td><?php endif ?>
                    </tr>
                <?php endforeach ?>
                <?php if (!$recent): ?><tr><td colspan="<?= empty($isRekap) ? 5 : 4 ?>"><div class="empty-state"><i class="bi bi-receipt"></i>Belum ada transaksi.</div></td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
</section>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(() => {
    const colors = ['#2868B4', '#16A69E', '#D2AD64', '#E77C68', '#8974BE', '#69A88B', '#5DB4C8', '#E1A75D', '#57718F', '#A3B8C9'];
    const money = value => 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Number(value || 0));
    const safeData = value => Array.isArray(value) ? value : [];
    const incomeRows = safeData(<?= json_encode($incomeByCategory, JSON_NUMERIC_CHECK | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>);
    const expenseRows = safeData(<?= json_encode($expenseByCategory, JSON_NUMERIC_CHECK | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>);
    const subcategoryRows = safeData(<?= json_encode($expenseBySubcategory, JSON_NUMERIC_CHECK | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>);
    const trendLabels = <?= json_encode($trendLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const trendIncome = <?= json_encode($trendIncome, JSON_NUMERIC_CHECK) ?>;
    const trendExpense = <?= json_encode($trendExpense, JSON_NUMERIC_CHECK) ?>;

    function showEmpty(canvasId, message) {
        const canvas = document.getElementById(canvasId);
        if (!canvas) return;
        const wrap = canvas.parentElement;
        wrap.innerHTML = '<div class="chart-empty"><span class="chart-empty-icon"><i class="bi bi-pie-chart"></i></span><span>' + message + '</span></div>';
    }

    if (!window.Chart) {
        document.querySelectorAll('.chart-wrap').forEach(wrap => {
            wrap.innerHTML = '<div class="chart-empty chart-empty-error"><span class="chart-empty-icon"><i class="bi bi-exclamation-triangle"></i></span><span>Library grafik tidak berhasil dimuat. Muat ulang halaman atau periksa koneksi internet.</span></div>';
        });
        return;
    }

    Chart.defaults.font.family = 'DM Sans, sans-serif';
    Chart.defaults.color = '#718198';

    const percentLabels = {
        id: 'sakuPercentLabels',
        afterDatasetsDraw(chart) {
            if (chart.config.type !== 'doughnut') return;
            const values = chart.data.datasets[0]?.data || [];
            const total = values.reduce((sum, value) => sum + Number(value || 0), 0);
            if (!total) return;
            const ctx = chart.ctx;
            ctx.save();
            ctx.font = '700 10px DM Sans';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            chart.getDatasetMeta(0).data.forEach((arc, index) => {
                const value = Number(values[index] || 0);
                const pct = value / total * 100;
                if (pct < 5) return;
                const point = arc.tooltipPosition();
                ctx.fillStyle = '#ffffff';
                ctx.shadowColor = 'rgba(0,0,0,.25)';
                ctx.shadowBlur = 3;
                ctx.fillText(pct.toFixed(0) + '%', point.x, point.y);
            });
            ctx.restore();
        }
    };

    function makeDonut(canvasId, rows, emptyMessage) {
        const canvas = document.getElementById(canvasId);
        if (!canvas) return;
        const validRows = rows.filter(row => Number(row.total || 0) > 0);
        if (!validRows.length) {
            showEmpty(canvasId, emptyMessage);
            return;
        }
        new Chart(canvas, {
            type: 'doughnut',
            data: {
                labels: validRows.map(row => row.name),
                datasets: [{
                    data: validRows.map(row => Number(row.total || 0)),
                    backgroundColor: validRows.map((row, index) => colors[index % colors.length]),
                    borderColor: '#ffffff', borderWidth: 3, hoverOffset: 8, spacing: 2
                }]
            },
            plugins: [percentLabels],
            options: {
                responsive: true, maintainAspectRatio: false, cutout: '62%',
                layout: { padding: { top: 5, right: 8, bottom: 2, left: 8 } },
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, boxHeight: 8, padding: 14, font: { size: 11 } } },
                    tooltip: { callbacks: { label(context) {
                        const total = context.dataset.data.reduce((sum, value) => sum + Number(value || 0), 0);
                        const pct = total ? Number(context.raw) / total * 100 : 0;
                        return context.label + ': ' + money(context.raw) + ' (' + pct.toFixed(1) + '%)';
                    } } }
                }
            }
        });
    }

    makeDonut('incomeDonut', incomeRows, 'Belum ada data pemasukan pada periode ini.');
    makeDonut('expenseDonut', expenseRows, 'Belum ada data pengeluaran pada periode ini.');
    makeDonut('subDonut', subcategoryRows, 'Belum ada rincian pengeluaran untuk kategori ini.');

    const trendCanvas = document.getElementById('trendChart');
    if (trendCanvas) {
        new Chart(trendCanvas, {
            type: 'line',
            data: {
                labels: trendLabels,
                datasets: [
                    { label: 'Pemasukan', data: trendIncome, borderColor: '#16A69E', backgroundColor: 'rgba(22,166,158,.12)', fill: true, tension: .38, borderWidth: 3, pointRadius: 3, pointHoverRadius: 5 },
                    { label: 'Pengeluaran', data: trendExpense, borderColor: '#E77C68', backgroundColor: 'rgba(231,124,104,.10)', fill: true, tension: .38, borderWidth: 3, pointRadius: 3, pointHoverRadius: 5 }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', padding: 16, font: { size: 11 } } },
                    tooltip: { callbacks: { label: context => context.dataset.label + ': ' + money(context.raw) } }
                },
                scales: {
                    y: { beginAtZero: true, grid: { color: 'rgba(125,145,170,.14)' }, ticks: { maxTicksLimit: 5, callback: value => money(value) } },
                    x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true } }
                }
            }
        });
    }
})();
</script>
<?= $this->endSection() ?>
