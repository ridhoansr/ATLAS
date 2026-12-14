<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/keuangan-home.css') ?>?v=20261212-2">
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <div class="me-auto"><div class="small text-secondary">HOME / KEUANGAN / MASTER</div><h4 class="fw-semibold mb-0">Kategori dan Subkategori</h4></div>
    <a href="<?= site_url('home/keuangan') ?>" class="btn btn-light border"><i class="bi bi-arrow-left me-1"></i> Ringkasan</a>
    <button class="btn btn-primary" id="tambahKategori"><i class="bi bi-plus-lg me-1"></i> Kategori</button>
    <button class="btn btn-outline-primary" id="tambahSubkategori"><i class="bi bi-plus-lg me-1"></i> Subkategori</button>
</div>
<div class="row g-3" id="daftarKategori"><div class="col-12"><div class="card atlas-card p-4 text-center text-secondary"><span class="spinner-border spinner-border-sm me-2"></span>Memuat kategori...</div></div></div>

<div class="modal fade" id="modalKategori" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form class="modal-content atlas-form-card" id="formKategori">
    <div class="modal-header border-0"><h5 class="modal-title fw-semibold" id="judulModalKategori">Tambah Kategori</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <input type="hidden" name="id" id="kategoriId">
        <div class="mb-3"><label class="form-label">Nama kategori</label><input class="form-control" name="nama" id="kategoriNama" maxlength="120" required></div>
        <div class="mb-3"><label class="form-label">Jenis</label><select class="form-select" name="jenis" id="kategoriJenis" required><option value="pengeluaran">Pengeluaran</option><option value="pemasukan">Pemasukan</option></select></div>
        <div><label class="form-label">Keterangan (opsional)</label><textarea class="form-control" name="keterangan" id="kategoriKeterangan" rows="2" maxlength="255"></textarea></div>
    </div>
    <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary" type="submit">Simpan Kategori</button></div>
</form></div></div>

<div class="modal fade" id="modalSubkategori" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form class="modal-content atlas-form-card" id="formSubkategori">
    <div class="modal-header border-0"><h5 class="modal-title fw-semibold" id="judulModalSubkategori">Tambah Subkategori</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <input type="hidden" name="id" id="subkategoriId">
        <div class="mb-3"><label class="form-label">Kategori induk</label><select class="form-select" name="kategori_id" id="subkategoriInduk" required></select></div>
        <div class="mb-3"><label class="form-label">Nama subkategori</label><input class="form-control" name="nama" id="subkategoriNama" maxlength="120" required></div>
        <div><label class="form-label">Keterangan (opsional)</label><textarea class="form-control" name="keterangan" id="subkategoriKeterangan" rows="2" maxlength="255"></textarea></div>
    </div>
    <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary" type="submit">Simpan Subkategori</button></div>
</form></div></div>

<script>
window.ATLAS_KATEGORI_HOME = {
    dataUrl: <?= json_encode(site_url('home/keuangan/kategori/data')) ?>,
    simpanKategoriUrl: <?= json_encode(site_url('home/keuangan/kategori/simpan')) ?>,
    simpanSubkategoriUrl: <?= json_encode(site_url('home/keuangan/subkategori/simpan')) ?>,
    statusUrl: <?= json_encode(site_url('home/keuangan/master/status')) ?>,
    csrfName: <?= json_encode(csrf_token()) ?>
};
</script>
<script src="<?= base_url('assets/js/kategori-keuangan-home.js') ?>?v=20261212-1"></script>
<?= $this->endSection() ?>
