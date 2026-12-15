<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>

<div class="card-saku panel mb-3">
    <div class="panel-head flex-wrap">
        <div>
            <h5 class="panel-title">Anggaran Bulanan</h5>
            <div class="panel-subtitle">Pagu diteruskan otomatis dari periode sebelumnya. Perubahan berlaku mulai bulan terpilih dan bulan berikutnya.</div>
        </div>
        <form class="filter-row" method="get" action="<?= site_url('home/saku-baiman/anggaran') ?>">
            <label class="form-label mb-0" for="periodeAnggaran">Periode</label>
            <input id="periodeAnggaran" class="form-control" type="month" name="periode" value="<?= esc($period) ?>" required>
            <button class="btn-soft" type="submit"><i class="bi bi-funnel"></i> Tampilkan</button>
        </form>
    </div>
    <?php if (!empty($periodClosed)): ?>
        <div class="alert alert-warning mb-0">Periode ini sudah ditutup. Anggaran hanya dapat dilihat dan tidak dapat diubah.</div>
    <?php endif ?>
</div>

<div class="card-saku panel">
    <div class="panel-head flex-wrap">
        <div>
            <h5 class="panel-title mb-1">Monitoring Anggaran · <?= esc($period) ?></h5>
            <div class="panel-subtitle">Realisasi dihitung dari transaksi pengeluaran pada bulan yang dipilih.</div>
        </div>
        <div class="small-muted">Ubah pagu langsung pada kolom Pagu.</div>
    </div>
    <div class="table-responsive">
        <table class="table table-saku align-middle">
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th>Subkategori</th>
                    <th class="text-end" style="min-width:190px">Pagu (Rp)</th>
                    <th class="text-end">Realisasi</th>
                    <th class="text-end">Sisa</th>
                    <th style="min-width:175px">Progress</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r):
                $hasBudget = $r['budget'] !== null;
                $budget = $hasBudget ? (float) $r['budget'] : 0.0;
                $realization = (float) $r['realization'];
                $remain = $budget - $realization;
                $pct = $budget > 0 ? ($realization / $budget * 100) : 0;
                $isOver = $hasBudget && $realization > $budget;
                $isReached = $hasBudget && $realization == $budget;
                $isWarning = $hasBudget && !$isOver && !$isReached && $pct >= 80;
                $color = $isOver ? '#e77c68' : ($isWarning ? '#d2a24c' : '#16a69e');
                $sourcePeriod = ($r['source_year'] && $r['source_month'])
                    ? sprintf('%04d-%02d', $r['source_year'], $r['source_month']) : null;
            ?>
                <tr>
                    <td><?= esc($r['category_name']) ?></td>
                    <td class="fw-bold">
                        <?= esc($r['subcategory_name']) ?>
                        <?php if ($sourcePeriod && $sourcePeriod !== $period): ?>
                            <div class="small-muted fw-normal">Diteruskan dari <?= esc($sourcePeriod) ?></div>
                        <?php elseif (!$hasBudget): ?>
                            <div class="small-muted fw-normal">Belum ada pagu</div>
                        <?php endif ?>
                    </td>
                    <td class="text-end">
                        <?php if (!$periodClosed): ?>
                            <input form="budget-form-<?= (int) $r['subcategory_id'] ?>" class="form-control form-control-sm text-end ms-auto" style="max-width:145px" type="number" name="amount" min="0" step="1" value="<?= $hasBudget ? esc((string) (int) $budget) : '' ?>" placeholder="Masukkan pagu" required aria-label="Pagu <?= esc($r['subcategory_name']) ?>">
                        <?php else: ?>
                            <?= $hasBudget ? saku_rupiah($budget) : '<span class="small-muted">Belum diatur</span>' ?>
                        <?php endif ?>
                    </td>
                    <td class="text-end"><?= saku_rupiah($realization) ?></td>
                    <td class="text-end <?= $hasBudget && $remain < 0 ? 'text-danger fw-bold' : '' ?>"><?= $hasBudget ? saku_rupiah($remain) : '—' ?></td>
                    <td>
                        <?php if ($hasBudget): ?>
                            <div class="d-flex justify-content-between small-muted mb-1">
                                <span><?= number_format($pct, 1, ',', '.') ?>%</span>
                                <?php if ($isOver): ?><span class="text-danger fw-semibold">Terlampaui</span>
                                <?php elseif ($isReached): ?><span class="text-success fw-semibold">Tercapai</span>
                                <?php elseif ($isWarning): ?><span class="text-warning fw-semibold">Mendekati batas</span><?php endif ?>
                            </div>
                            <div class="progress-saku"><span style="width:<?= min(100, max(0, $pct)) ?>%;background:<?= $color ?>"></span></div>
                        <?php else: ?>
                            <span class="small-muted">Belum ada pagu</span>
                        <?php endif ?>
                    </td>
                    <td class="text-center">
                        <?php if (!$periodClosed): ?>
                                <form id="budget-form-<?= (int) $r['subcategory_id'] ?>" method="post" action="<?= site_url('home/saku-baiman/anggaran') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="period" value="<?= esc($period) ?>">
                                    <input type="hidden" name="subcategory_id" value="<?= (int) $r['subcategory_id'] ?>">
                                    <button class="btn-saku btn-sm" type="submit"><i class="bi bi-save"></i> Simpan</button>
                                </form>
                        <?php else: ?>
                            <span class="small-muted">Terkunci</span>
                        <?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?>
            <?php if (!$rows): ?>
                <tr><td colspan="7"><div class="empty-state"><i class="bi bi-wallet2"></i>Belum ada subkategori pengeluaran aktif.</div></td></tr>
            <?php endif ?>
            </tbody>
        </table>
    </div>
    <div class="small-muted mt-2">Catatan: 100% berarti anggaran tercapai. Status terlampaui hanya jika realisasi lebih besar dari pagu. Anggaran pada periode yang sudah ditutup tidak ikut berubah.</div>
</div>

<?= $this->endSection() ?>
