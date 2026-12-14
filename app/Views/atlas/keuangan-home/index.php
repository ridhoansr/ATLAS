<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/keuangan-home.css') ?>?v=20261212-1">

<div class="d-flex flex-wrap align-items-center gap-3 mb-3">
    <div class="me-auto">
        <div class="text-secondary small">HOME / KEUANGAN</div>
        <h4 class="fw-semibold mb-1">Ringkasan Keuangan</h4>
        <div class="text-secondary small">Pantau pemasukan dan pengeluaran pribadi dalam satu tempat.</div>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <a href="<?= site_url('home/keuangan/transaksi') ?>" class="btn btn-primary btn-sm"><i class="bi bi-receipt me-1"></i> Daftar Transaksi</a>
        <a href="<?= site_url('home/keuangan/kategori') ?>" class="btn btn-light border btn-sm"><i class="bi bi-tags me-1"></i> Kategori</a>
        <input type="month" class="form-control form-control-sm keuangan-home-periode" id="keuanganHomePeriode" value="<?= date('Y-m') ?>" aria-label="Pilih periode">
    </div>
</div>

<div class="row g-3 mb-3" id="keuanganHomeRingkasan">
    <?php foreach (['Pemasukan','Pengeluaran','Selisih','Transaksi'] as $label): ?>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="atlas-card card keuangan-home-kartu h-100"><div class="card-body">
            <div class="placeholder-glow"><span class="placeholder col-7"></span></div>
            <div class="text-secondary small mt-3"><?= esc($label) ?></div>
        </div></div>
    </div>
    <?php endforeach ?>
</div>

<div class="atlas-card card">
    <div class="card-header bg-white border-0 px-3 pt-3">
        <h5 class="fw-semibold mb-1">Transaksi Terbaru</h5>
        <div class="small text-secondary">Maksimal 10 transaksi pada periode terpilih.</div>
    </div>
    <div class="card-body pt-0">
        <div class="table-responsive">
            <table class="table atlas-table align-middle mb-0">
                <thead><tr><th>Tanggal</th><th>Deskripsi</th><th>Jenis</th><th class="text-end">Jumlah</th></tr></thead>
                <tbody id="keuanganHomeTransaksi"><tr><td colspan="4" class="text-center text-secondary py-4"><span class="spinner-border spinner-border-sm me-2"></span>Memuat transaksi...</td></tr></tbody>
            </table>
        </div>
        <div class="text-center text-secondary small py-4 d-none" id="keuanganHomeKosong">
            <i class="bi bi-receipt fs-2 d-block mb-2"></i>
            Belum ada transaksi pada periode ini.
        </div>
    </div>
</div>

<script>
window.ATLAS_KEUANGAN_HOME = {
    dataUrl: <?= json_encode(site_url('home/keuangan/data')) ?>
};
</script>
<script src="<?= base_url('assets/js/keuangan-home.js') ?>?v=20261212-1"></script>
<?= $this->endSection() ?>
