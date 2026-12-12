<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= base_url('assets/css/transaksi-saku-baiman.css') ?>?v=20261212-1">
<div class="card-saku panel transaksi-saku">
    <div class="panel-head flex-wrap">
        <div>
            <h5 class="panel-title">Daftar Transaksi</h5>
            <div class="panel-subtitle">Kelola pemasukan dan pengeluaran.</div>
        </div>
        <div class="page-actions">
            <a class="btn-saku" href="<?= site_url('home/keuangan/transaksi/tambah?jenis=income') ?>"><i class="bi bi-plus-circle"></i>Tambah Pemasukan</a>
            <a class="btn-saku" href="<?= site_url('home/keuangan/transaksi/tambah?jenis=expense') ?>"><i class="bi bi-plus-circle"></i>Tambah Pengeluaran</a>
        </div>
    </div>
    <form class="filter-row mb-3" id="filterTransaksi">
        <input class="form-control" type="month" name="periode" id="periodeTransaksi" value="<?= esc($periode ?? '') ?>">
        <button class="btn-soft" type="submit"><i class="bi bi-funnel"></i>Filter</button>
        <a class="btn-soft" href="<?= site_url('home/keuangan/transaksi') ?>">Reset</a>
    </form>
    <div class="table-responsive">
        <table class="table table-saku align-middle">
            <thead><tr><th>Tanggal</th><th>Jenis</th><th>Deskripsi</th><th>Kategori</th><th>Subkategori</th><th>Item</th><th class="text-end">Total</th><th class="text-end">Aksi</th></tr></thead>
            <tbody id="daftarTransaksi"><tr><td colspan="8"><div class="empty-state"><span class="spinner-border spinner-border-sm"></span>Memuat transaksi...</div></td></tr></tbody>
        </table>
    </div>
</div>
<script>
window.ATLAS_TRANSAKSI_HOME = {
 dataUrl: <?= json_encode(site_url('home/keuangan/transaksi/data')) ?>,
 detailUrl: <?= json_encode(site_url('home/keuangan/transaksi/rincian')) ?>,
 editUrl: <?= json_encode(site_url('home/keuangan/transaksi')) ?>,
 hapusUrl: <?= json_encode(site_url('home/keuangan/transaksi/hapus')) ?>,
 csrfName: <?= json_encode(csrf_token()) ?>,
 csrfHash: <?= json_encode(csrf_hash()) ?>
};
</script>
<script src="<?= base_url('assets/js/transaksi-keuangan-home.js') ?>?v=20261212-2"></script>
<?= $this->endSection() ?>