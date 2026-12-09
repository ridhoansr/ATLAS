<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<div class="container-fluid py-3" id="halamanArsipDpa"
     data-url-daftar="<?= site_url('office/realisasi-keuangan/arsip/daftar') ?>"
     data-url-detail="<?= site_url('office/realisasi-keuangan/arsip') ?>">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h4 mb-1">Arsip DPA</h1>
            <div class="text-secondary small">Dokumen DPA/DPPA yang telah ditutup buku beserta rincian rekening dan riwayat realisasi.</div>
        </div>
        <span class="badge text-bg-secondary"><i class="bi bi-lock me-1"></i>Hanya baca</span>
    </div>

    <div class="card atlas-card mb-3">
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-2"><label for="filterTahunArsip" class="form-label small">Tahun anggaran</label><select id="filterTahunArsip" class="form-select"><option value="">Semua tahun</option></select></div>
                <div class="col-12 col-md-4"><label for="filterSubkegiatanArsip" class="form-label small">Kode subkegiatan</label><select id="filterSubkegiatanArsip" class="form-select"><option value="">Semua subkegiatan</option></select></div>
                <div class="col-12 col-md-4"><label for="cariArsip" class="form-label small">Cari dokumen / kegiatan</label><input id="cariArsip" class="form-control" type="search" placeholder="Nomor DPA atau uraian kegiatan"></div>
                <div class="col-12 col-md-2"><button type="button" class="btn btn-outline-secondary w-100" id="resetFilterArsip"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset filter</button></div>
            </div>
        </div>
    </div>
    <div class="card atlas-card mb-3">
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
            <strong>Daftar arsip dokumen</strong>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="muatUlangArsip"><i class="bi bi-arrow-clockwise me-1"></i>Muat ulang</button>
        </div>
        <div class="table-responsive">
            <table class="table atlas-table align-middle mb-0">
                <thead><tr><th>Dokumen / Kegiatan</th><th>Versi</th><th class="text-end">Pagu</th><th class="text-end">Realisasi aktif</th><th class="text-center">Rekening</th><th class="text-center">Transaksi</th><th></th></tr></thead>
                <tbody id="isiDaftarArsip"><tr><td colspan="7" class="text-center text-secondary py-4">Memuat arsip...</td></tr></tbody>
            </table>
        </div>
    </div>

    <div class="card atlas-card d-none" id="panelDetailArsip">
        <div class="card-header bg-transparent d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div><strong id="judulDetailArsip">Rincian arsip</strong><div class="small text-secondary" id="subjudulDetailArsip"></div></div>
            <span class="badge text-bg-secondary">Mode baca-saja</span>
        </div>
        <div class="card-body">
            <div class="row g-3 mb-3">
                <div class="col-12 col-md-4"><div class="rounded-3 bg-body-tertiary p-3"><div class="small text-secondary">Total pagu</div><div class="fs-5 fw-bold" id="arsipTotalPagu">Rp0</div></div></div>
                <div class="col-12 col-md-4"><div class="rounded-3 bg-body-tertiary p-3"><div class="small text-secondary">Total realisasi aktif</div><div class="fs-5 fw-bold text-success" id="arsipTotalRealisasi">Rp0</div></div></div>
                <div class="col-12 col-md-4"><div class="rounded-3 bg-body-tertiary p-3"><div class="small text-secondary">Sisa anggaran</div><div class="fs-5 fw-bold" id="arsipTotalSisa">Rp0</div></div></div>
            </div>
            <div class="small text-secondary mb-3" id="arsipMetadataKegiatan"></div>
            <div class="table-responsive">
                <table class="table atlas-table table-sm align-middle">
                    <thead><tr><th>Kode rekening</th><th>Uraian rekening</th><th class="text-end">Pagu</th><th class="text-end">Realisasi</th><th class="text-end">Sisa</th><th class="text-end">%</th><th class="text-center">Detail</th></tr></thead>
                    <tbody id="isiRincianArsip"><tr><td colspan="7" class="text-center text-secondary py-4">Pilih dokumen untuk melihat rincian.</td></tr></tbody>
                </table>
            </div>
            <div class="small text-secondary mt-2"><i class="bi bi-info-circle me-1"></i>Seluruh rincian transaksi dan catatan koreksi/pembatalan ditampilkan untuk penelusuran. Arsip tidak menyediakan tindakan tambah, ubah, atau hapus.</div>
        </div>
    </div>
</div>
<script src="<?= base_url('assets/js/arsip-dpa.js') ?>?v=1.2.0"></script>
<?= $this->endSection() ?>
