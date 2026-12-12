<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/keuangan-home.css') ?>?v=20261212-3">
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <div class="me-auto"><div class="small text-secondary">HOME / KEUANGAN</div><h4 class="fw-semibold mb-0">Daftar Transaksi</h4><div class="small text-secondary">Kelola pemasukan dan pengeluaran dengan beberapa rincian dalam satu transaksi.</div></div>
    <a href="<?= site_url('home/keuangan') ?>" class="btn btn-light border"><i class="bi bi-arrow-left me-1"></i> Ringkasan</a>
    <button class="btn btn-success" id="tambahPemasukan"><i class="bi bi-plus-lg me-1"></i> Pemasukan</button>
    <button class="btn btn-primary" id="tambahPengeluaran"><i class="bi bi-plus-lg me-1"></i> Pengeluaran</button>
</div>
<div class="card atlas-card p-3 mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-sm-4 col-md-3"><label for="filterPeriode" class="form-label small fw-semibold">Periode</label><input type="month" class="form-control" id="filterPeriode" value="<?= date('Y-m') ?>"></div>
        <div class="col-auto"><button class="btn btn-outline-primary" id="terapkanFilter"><i class="bi bi-funnel me-1"></i> Filter</button></div>
        <div class="col-auto"><button class="btn btn-light border" id="resetFilter">Reset</button></div>
    </div>
</div>
<div class="card atlas-card">
    <div class="card-header bg-white border-0 p-3"><div class="fw-semibold">Transaksi</div><div class="small text-secondary">Daftar transaksi sesuai periode yang dipilih.</div></div>
    <div class="card-body pt-0"><div class="table-responsive"><table class="table atlas-table align-middle mb-0"><thead><tr><th>Tanggal</th><th>Jenis</th><th>Deskripsi</th><th>Kategori</th><th>Subkategori</th><th>Item</th><th class="text-end">Total</th><th class="text-end">Aksi</th></tr></thead><tbody id="daftarTransaksi"><tr><td colspan="8" class="text-center text-secondary py-5"><span class="spinner-border spinner-border-sm me-2"></span>Memuat transaksi...</td></tr></tbody></table></div></div>
</div>

<div class="modal fade" id="modalTransaksi" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><form class="modal-content atlas-form-card" id="formTransaksi" enctype="multipart/form-data">
    <div class="modal-header border-0"><div><h5 class="modal-title fw-semibold" id="judulModalTransaksi">Transaksi Baru</h5><div class="small text-secondary">Masukkan satu atau beberapa item transaksi.</div></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <input type="hidden" name="id" id="transaksiId">
        <div class="row g-3 mb-3">
            <div class="col-md-3"><label class="form-label">Jenis transaksi</label><select class="form-select" name="jenis" id="transaksiJenis" required><option value="pengeluaran">Pengeluaran</option><option value="pemasukan">Pemasukan</option></select></div>
            <div class="col-md-3"><label class="form-label">Tanggal</label><input class="form-control" type="date" name="tanggal_transaksi" id="transaksiTanggal" value="<?= date('Y-m-d') ?>" required></div>
            <div class="col-md-6"><label class="form-label">Deskripsi</label><input class="form-control" name="deskripsi" id="transaksiDeskripsi" maxlength="255" placeholder="Contoh: Belanja bulanan"></div>
            <div class="col-12"><label class="form-label">Catatan</label><textarea class="form-control" name="catatan" id="transaksiCatatan" rows="2"></textarea></div>
        </div>
        <div class="d-flex align-items-center justify-content-between mb-2"><strong>Rincian transaksi</strong><button type="button" class="btn btn-sm btn-outline-primary" id="tambahRincian"><i class="bi bi-plus-lg me-1"></i> Tambah Item</button></div>
        <div id="wadahRincian"></div>
        <div class="d-flex justify-content-end align-items-center gap-3 border-top pt-3 mt-3"><span class="text-secondary">Total transaksi</span><strong class="fs-4 text-primary" id="totalTransaksi">Rp0</strong></div>
        <div class="mt-3"><label class="form-label">Bukti transaksi (PDF/JPG/PNG/WebP, maks. 4 MB)</label><input class="form-control" type="file" name="bukti" accept=".pdf,.jpg,.jpeg,.png,.webp" id="transaksiBukti"></div>
    </div>
    <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary" id="simpanTransaksi"><i class="bi bi-check-lg me-1"></i> Simpan Transaksi</button></div>
</form></div></div>

<div class="modal fade" id="modalDetailTransaksi" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content atlas-form-card"><div class="modal-header border-0"><h5 class="modal-title fw-semibold">Detail Transaksi</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body" id="isiDetailTransaksi"></div></div></div></div>
<script>
window.ATLAS_TRANSAKSI_HOME = {
 dataUrl: <?= json_encode(site_url('home/keuangan/transaksi/data')) ?>,
 formUrl: <?= json_encode(site_url('home/keuangan/transaksi/formulir')) ?>,
 simpanUrl: <?= json_encode(site_url('home/keuangan/transaksi/simpan')) ?>,
 detailUrl: <?= json_encode(site_url('home/keuangan/transaksi/detail')) ?>,
 buktiUrl: <?= json_encode(site_url('home/keuangan/transaksi/bukti')) ?>,
 hapusUrl: <?= json_encode(site_url('home/keuangan/transaksi/hapus')) ?>,
 csrfName: <?= json_encode(csrf_token()) ?>
};
</script>
<script src="<?= base_url('assets/js/transaksi-keuangan-home.js') ?>?v=20261212-1"></script>
<?= $this->endSection() ?>
