<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<div class="container-fluid py-3" id="halamanPemetaan"
 data-url-dpa="<?= site_url('office/realisasi-keuangan/dpa') ?>"
 data-url-data="<?= site_url('office/realisasi-keuangan/pemetaan/data') ?>"
 data-url-simpan="<?= site_url('office/realisasi-keuangan/pemetaan/simpan') ?>"
 data-url-validasi="<?= site_url('office/realisasi-keuangan/pemetaan') ?>">
 <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div><h1 class="h4 mb-1">Pemetaan Rekening Antarversi</h1><div class="small text-secondary">Hubungkan rekening lama dan baru tanpa memindahkan transaksi historis.</div></div>
  <a class="btn btn-outline-secondary btn-sm" href="<?= site_url('office/realisasi-keuangan') ?>"><i class="bi bi-arrow-left me-1"></i>Data Realisasi</a>
 </div>
 <div class="card atlas-card mb-3"><div class="card-body">
  <label class="form-label" for="pilihDpaPemetaan">Dokumen DPA</label><select class="form-select" id="pilihDpaPemetaan"><option value="">Memuat dokumen...</option></select>
  <div class="alert alert-info small mt-3 mb-0"><strong>Ketentuan:</strong> SAMA dan BERUBAH akan menyamakan identitas setelah disetujui. PECAH dan GABUNG hanya dicatat sebagai hubungan; nominal realisasi tidak dialokasikan otomatis.</div>
 </div></div>
 <div class="card atlas-card mb-3"><div class="card-header bg-transparent"><strong>Buat Pemetaan</strong></div><div class="card-body">
  <div class="row g-3">
   <div class="col-12 col-lg-5"><label class="form-label">Rekening asal (versi lama)</label><select class="form-select" id="rekeningAsal"><option value="">Pilih rekening asal</option></select></div>
   <div class="col-12 col-lg-5"><label class="form-label">Rekening tujuan (versi baru)</label><select class="form-select" id="rekeningTujuan"><option value="">Pilih rekening tujuan</option></select></div>
   <div class="col-12 col-lg-2"><label class="form-label">Jenis</label><select class="form-select" id="jenisPemetaan"><option value="SAMA">Sama</option><option value="BERUBAH">Berubah</option><option value="PECAH">Pecah</option><option value="GABUNG">Gabung</option></select></div>
   <div class="col-12"><label class="form-label">Catatan pemeriksaan</label><input class="form-control" id="catatanPemetaan" maxlength="2000" placeholder="Alasan atau keterangan pemetaan"></div>
   <div class="col-12 text-end"><button class="btn btn-primary" id="simpanPemetaan" type="button"><i class="bi bi-link-45deg me-1"></i>Catat Pemetaan</button></div>
  </div>
 </div></div>
 <div class="card atlas-card"><div class="card-header bg-transparent"><strong>Daftar Pemetaan dan Pemeriksaan</strong></div><div class="card-body p-0"><div class="table-responsive">
  <table class="table atlas-table align-middle mb-0"><thead><tr><th>Asal</th><th>Tujuan</th><th>Jenis</th><th>Status</th><th>Catatan</th><th class="text-end">Tindakan</th></tr></thead><tbody id="daftarPemetaan"><tr><td colspan="6" class="text-center text-secondary py-4">Pilih DPA.</td></tr></tbody></table>
 </div></div></div>
</div>
<script src="<?= base_url('assets/js/dpa-pemetaan.js') ?>?v=1.0.0"></script>
<?= $this->endSection() ?>
