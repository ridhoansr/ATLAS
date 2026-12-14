<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>

<?php
$bulanDipilih = (int) $bulan;
$tahunDipilih = (int) $tahun;
?>

<style>
    /* Filter periode Tabungan: lebar kontrol konsisten dan responsif. */
    .savings-period-panel {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        align-items: end;
        gap: 18px;
    }
    .savings-period-copy { min-width: 0; }
    .savings-period-form {
        display: grid;
        grid-template-columns: minmax(150px, 180px) 112px auto;
        align-items: end;
        gap: 10px;
        margin: 0;
    }
    .savings-period-field { min-width: 0; }
    .savings-period-field .form-select {
        width: 100%;
        min-width: 0;
        min-height: 44px;
    }
    .savings-period-submit {
        min-height: 44px;
        white-space: nowrap;
        justify-content: center;
    }
    @media (max-width: 767.98px) {
        .savings-period-panel { grid-template-columns: minmax(0, 1fr); gap: 14px; }
        .savings-period-form {
            grid-template-columns: minmax(0, 1fr) 112px;
            width: 100%;
            gap: 10px;
        }
        .savings-period-submit { grid-column: 1 / -1; width: 100%; }
    }
    @media (max-width: 359.98px) {
        .savings-period-form { grid-template-columns: minmax(0, 1fr); }
        .savings-period-submit { grid-column: auto; }
    }
</style>

<div class="card-saku panel mb-3">
    <div class="savings-period-panel">
        <div class="savings-period-copy">
            <h5 class="panel-title mb-1">Periode Tabungan</h5>
            <div class="text-muted small">Pilih bulan untuk melihat aktivitas dan riwayat transfer. Saldo akhir tetap dihitung secara akumulatif sampai akhir periode.</div>
        </div>
        <form method="get" action="<?= site_url('tabungan') ?>" class="savings-period-form">
            <div class="savings-period-field">
                <label for="filterBulan" class="form-label small mb-1">Bulan</label>
                <select class="form-select" id="filterBulan" name="bulan">
                    <?php foreach ([1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'] as $nomor=>$nama): ?>
                        <option value="<?= $nomor ?>" <?= $bulanDipilih === $nomor ? 'selected' : '' ?>><?= esc($nama) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="savings-period-field">
                <label for="filterTahun" class="form-label small mb-1">Tahun</label>
                <select class="form-select" id="filterTahun" name="tahun">
                    <?php foreach ($daftarTahun as $pilihanTahun): ?>
                        <option value="<?= $pilihanTahun ?>" <?= $tahunDipilih === (int) $pilihanTahun ? 'selected' : '' ?>><?= $pilihanTahun ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <button type="submit" class="btn-saku savings-period-submit"><i class="bi bi-funnel"></i> Tampilkan</button>
        </form>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6 col-xl-3">
        <div class="card-saku metric-card" style="--tint:#f0ebfa;--accent:#8974be">
            <div class="metric-top"><span class="metric-label">Saldo Akhir Periode</span><span class="metric-icon"><i class="bi bi-piggy-bank"></i></span></div>
            <div class="metric-value"><?= saku_rupiah($saldoAkhirPeriode) ?></div>
            <div class="metric-caption">Akumulasi saldo sampai <?= esc($namaPeriode) ?></div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card-saku metric-card" style="--tint:#e4f5ed;--accent:#18966b">
            <div class="metric-top"><span class="metric-label">Transfer Masuk</span><span class="metric-icon"><i class="bi bi-arrow-down-left-circle"></i></span></div>
            <div class="metric-value"><?= saku_rupiah($totalMasukBulan) ?></div>
            <div class="metric-caption">Aktivitas bulan <?= esc($namaPeriode) ?></div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card-saku metric-card" style="--tint:#fff0eb;--accent:#df765e">
            <div class="metric-top"><span class="metric-label">Kembali ke Kas</span><span class="metric-icon"><i class="bi bi-arrow-up-right-circle"></i></span></div>
            <div class="metric-value"><?= saku_rupiah($totalKembaliBulan) ?></div>
            <div class="metric-caption">Aktivitas bulan <?= esc($namaPeriode) ?></div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card-saku metric-card" style="--tint:#e9f2fb;--accent:#2869a5">
            <div class="metric-top"><span class="metric-label">Penambahan Bersih</span><span class="metric-icon"><i class="bi bi-graph-up-arrow"></i></span></div>
            <div class="metric-value"><?= saku_rupiah($penambahanBersihBulan) ?></div>
            <div class="metric-caption">Masuk dikurangi kembali pada bulan ini</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card-saku panel">
            <h5 class="panel-title mb-3">Catat Transfer</h5>
            <form method="post" action="<?= site_url('tabungan/simpan') ?>">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label">Tanggal</label>
                    <input class="form-control" type="date" name="movement_date" value="<?= esc($tanggalForm) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Jenis Transfer</label>
                    <select class="form-select" name="direction" required>
                        <option value="in">Kas Utama → Tabungan</option>
                        <option value="out">Tabungan → Kas Utama</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Nominal (Rp)</label>
                    <input class="form-control" type="number" min="1" step="1" name="amount" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Keterangan</label>
                    <input class="form-control" name="description" placeholder="Contoh: Alokasi tabungan <?= esc($namaPeriode) ?>" required>
                </div>
                <button class="btn-saku" type="submit"><i class="bi bi-arrow-left-right"></i> Simpan Transfer</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card-saku panel">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="panel-title mb-1">Riwayat Transfer</h5>
                    <div class="text-muted small">Periode: <?= esc($namaPeriode) ?></div>
                </div>
                <span class="badge-soft badge-income"><?= count($rows) ?> transaksi</span>
            </div>
            <div class="table-responsive">
                <table class="table table-saku align-middle">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Jenis</th>
                            <th>Keterangan</th>
                            <th class="text-end">Nominal</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td><?= saku_date($r['movement_date']) ?></td>
                                <td><span class="badge-soft <?= $r['direction'] === 'in' ? 'badge-income' : 'badge-expense' ?>"><?= $r['direction'] === 'in' ? 'Masuk Tabungan' : 'Kembali ke Kas' ?></span></td>
                                <td><?= esc($r['description']) ?></td>
                                <td class="text-end fw-bold"><?= saku_rupiah($r['amount']) ?></td>
                                <td class="text-center">
                                    <form method="post" action="<?= site_url('tabungan/' . $r['id'] . '/hapus') ?>" data-confirm="Hapus catatan transfer ini? Saldo tabungan akan dihitung ulang.">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn-danger-soft" aria-label="Hapus transfer"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach ?>
                        <?php if (!$rows): ?>
                            <tr>
                                <td colspan="5"><div class="empty-state"><i class="bi bi-piggy-bank"></i>Belum ada transfer pada <?= esc($namaPeriode) ?>.</div></td>
                            </tr>
                        <?php endif ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
