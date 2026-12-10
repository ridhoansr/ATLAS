<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<div class="container-fluid py-3" id="halamanRealisasi"
     data-url-dpa="<?= site_url('office/realisasi-keuangan/dpa') ?>"
     data-url-data="<?= site_url('office/realisasi-keuangan/data') ?>"
     data-url-simpan="<?= site_url('office/realisasi-keuangan/simpan') ?>"
     data-url-riwayat="<?= site_url('office/realisasi-keuangan/riwayat') ?>"
     data-url-tutup-buku="<?= site_url('office/realisasi-keuangan/tutup-buku') ?>"
     data-url-ubah="<?= site_url('office/realisasi-keuangan/ubah') ?>"
     data-url-hapus="<?= site_url('office/realisasi-keuangan/hapus') ?>">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div><h1 class="h4 mb-1">Realisasi Keuangan</h1><div class="text-secondary small">Pencatatan pembayaran langsung pada rekening akhir</div></div><a href="<?= site_url('office/realisasi-keuangan/impor') ?>" class="btn btn-outline-primary"><i class="bi bi-file-earmark-arrow-up me-1"></i>Impor DPA</a>
        <div class="d-flex align-items-center gap-2">
            <label for="pilihDpa" class="small text-secondary">Dokumen DPA</label>
            <select id="pilihDpa" class="form-select form-select-sm" style="min-width:240px"><option value="">Memuat DPA...</option></select>
        </div>
    </div>
    <div class="row g-3 mb-3">
        <div class="col-12 col-md-4"><div class="card atlas-card h-100"><div class="card-body"><div class="text-secondary small">Total Pagu</div><div class="fs-4 fw-bold" id="totalPagu">Rp0</div></div></div></div>
        <div class="col-12 col-md-4"><div class="card atlas-card h-100"><div class="card-body"><div class="text-secondary small">Total Realisasi</div><div class="fs-4 fw-bold text-success" id="totalRealisasi">Rp0</div></div></div></div>
        <div class="col-12 col-md-4"><div class="card atlas-card h-100"><div class="card-body"><div class="text-secondary small">Sisa Anggaran</div><div class="fs-4 fw-bold" id="totalSisa">Rp0</div></div></div></div>
    </div>
    <div class="card atlas-card">
        <div class="card-header bg-transparent">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 w-100">
                <div class="flex-grow-1" style="min-width:280px">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <strong id="judulDpa">Pilih dokumen DPA</strong>
                        <span class="badge text-bg-info" id="statusSiklusDpa"></span>
                    </div>
                    <div class="small text-secondary mt-1" id="versiDpa"></div>
                    <div class="small text-secondary mt-1" id="infoKegiatan"></div>
                    <div class="small text-secondary mt-1" id="infoJumlahRekening"></div>
                    <div class="small text-danger mt-1 d-none" id="peringatanRekening"></div>
                </div>
                <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                    <button type="button" class="btn btn-sm btn-outline-danger d-none" id="tutupBukuDpa"><i class="bi bi-lock me-1"></i>Tutup Buku</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="muatUlang"><i class="bi bi-arrow-clockwise me-1"></i>Muat ulang</button>
                </div>
            </div>
        </div>
        <div class="card-body border-bottom">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-lg-5">
                    <label for="cariRekeningRealisasi" class="form-label small mb-1">Cari kode atau uraian rekening</label>
                    <input type="search" id="cariRekeningRealisasi" class="form-control" placeholder="Ketik kode rekening atau uraian untuk menemukan rekening..." autocomplete="off">
                </div>
                <div class="col-12 col-lg-7">
                    <div class="form-text mb-2">Hasil difilter langsung. Rekening induk tetap ditampilkan untuk menjaga konteks hierarki.</div>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table atlas-table align-middle mb-0" id="tabelRealisasi">
                    <thead><tr><th>Kode Rekening</th><th>Uraian</th><th class="text-end">Jumlah</th><th class="text-end">Realisasi Anggaran</th><th class="text-end">Sisa</th><th class="text-end">% Realisasi Anggaran</th></tr></thead>
                    <tbody id="isiRealisasi"><tr><td colspan="6" class="text-center text-secondary py-5">Pilih DPA untuk menampilkan rekening.</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="small text-secondary mt-2">Klik nilai realisasi pada rekening akhir untuk menambah pembayaran atau mengoreksi riwayat. Rekening induk dihitung otomatis.</div>
</div>
<script src="<?= base_url('assets/js/realisasi-keuangan.js') ?>?v=1.3.1"></script>
<?= $this->endSection() ?>