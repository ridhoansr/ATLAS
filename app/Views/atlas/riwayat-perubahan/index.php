<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<div class="container-fluid py-3" id="halamanRiwayatPerubahan"
     data-url-daftar="<?= site_url('office/riwayat-perubahan/data') ?>"
     data-url-detail="<?= site_url('office/riwayat-perubahan/detail') ?>">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h4 mb-1">Riwayat Perubahan</h1>
            <div class="text-secondary small">Jejak penambahan, koreksi, dan pembatalan transaksi realisasi keuangan.</div>
        </div>
        <button type="button" class="btn btn-outline-secondary" id="tombolMuatUlangRiwayat">
            <i class="bi bi-arrow-clockwise me-1"></i>Muat ulang
        </button>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 col-sm-6 col-xl-3"><div class="card atlas-card h-100"><div class="card-body"><div class="small text-secondary">Total aktivitas</div><div class="fs-3 fw-bold" id="jumlahSemua">0</div></div></div></div>
        <div class="col-12 col-sm-6 col-xl-3"><div class="card atlas-card h-100"><div class="card-body"><div class="small text-secondary">Penambahan</div><div class="fs-3 fw-bold text-success" id="jumlahTambah">0</div></div></div></div>
        <div class="col-12 col-sm-6 col-xl-3"><div class="card atlas-card h-100"><div class="card-body"><div class="small text-secondary">Koreksi</div><div class="fs-3 fw-bold text-warning" id="jumlahUbah">0</div></div></div></div>
        <div class="col-12 col-sm-6 col-xl-3"><div class="card atlas-card h-100"><div class="card-body"><div class="small text-secondary">Pembatalan</div><div class="fs-3 fw-bold text-danger" id="jumlahBatal">0</div></div></div></div>
    </div>

    <div class="card atlas-card mb-3">
        <div class="card-header bg-transparent"><strong><i class="bi bi-funnel me-2"></i>Filter Riwayat</strong></div>
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-3"><label for="filterTanggalMulai" class="form-label small">Tanggal mulai</label><input type="date" class="form-control" id="filterTanggalMulai"></div>
                <div class="col-12 col-md-3"><label for="filterTanggalAkhir" class="form-label small">Tanggal akhir</label><input type="date" class="form-control" id="filterTanggalAkhir"></div>
                <div class="col-12 col-md-3"><label for="filterTahun" class="form-label small">Tahun anggaran</label><select class="form-select" id="filterTahun"><option value="">Semua tahun</option><?php foreach (array_unique(array_column($daftarDpa, 'tahun_anggaran')) as $tahun): ?><option value="<?= esc($tahun) ?>"><?= esc($tahun) ?></option><?php endforeach ?></select></div>
                <div class="col-12 col-md-3"><label for="filterDpa" class="form-label small">Dokumen DPA</label><select class="form-select" id="filterDpa"><option value="">Semua DPA</option><?php foreach ($daftarDpa as $dpa): ?><option value="<?= esc($dpa['id']) ?>"><?= esc($dpa['nomor_dpa']) ?> — <?= esc($dpa['tahun_anggaran']) ?></option><?php endforeach ?></select></div>
                <div class="col-12 col-md-3"><label for="filterAksi" class="form-label small">Jenis aktivitas</label><select class="form-select" id="filterAksi"><option value="">Semua aktivitas</option><option value="TAMBAH">Penambahan</option><option value="UBAH">Koreksi</option><option value="BATAL">Pembatalan</option></select></div>
                <div class="col-12 col-md-3"><label for="filterPengguna" class="form-label small">Pengguna</label><select class="form-select" id="filterPengguna"><option value="">Semua pengguna</option><?php foreach ($daftarPengguna as $pengguna): ?><option value="<?= esc($pengguna['id']) ?>"><?= esc($pengguna['nama_lengkap'] ?? 'Pengguna') ?></option><?php endforeach ?></select></div>
                <div class="col-12 col-md-4"><label for="filterPencarian" class="form-label small">Pencarian</label><input type="search" class="form-control" id="filterPencarian" placeholder="Kode rekening, uraian, DPA, pengguna..."></div>
                <div class="col-12 col-md-2 d-flex gap-2"><button type="button" class="btn btn-primary flex-fill" id="tombolTerapkanFilter"><i class="bi bi-search me-1"></i>Filter</button><button type="button" class="btn btn-outline-secondary" id="tombolResetFilter" title="Reset filter"><i class="bi bi-x-lg"></i></button></div>
            </div>
        </div>
    </div>

    <div class="card atlas-card">
        <div class="card-header bg-transparent d-flex flex-wrap justify-content-between align-items-center gap-2">
            <strong>Daftar Aktivitas</strong>
            <span class="small text-secondary" id="infoJumlahRiwayat">Memuat data...</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table atlas-table align-middle mb-0">
                    <thead><tr><th>Waktu</th><th>Aktivitas</th><th>Dokumen / Rekening</th><th>Keterangan</th><th class="text-end">Nominal</th><th>Pengguna</th><th class="text-center">Detail</th></tr></thead>
                    <tbody id="isiRiwayatPerubahan"><tr><td colspan="7" class="text-center text-secondary py-5"><span class="spinner-border spinner-border-sm me-2"></span>Memuat riwayat...</td></tr></tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-transparent d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="small text-secondary" id="infoHalamanRiwayat">Halaman 1</div>
            <div class="btn-group btn-group-sm"><button type="button" class="btn btn-outline-secondary" id="halamanSebelumnya" disabled><i class="bi bi-chevron-left"></i> Sebelumnya</button><button type="button" class="btn btn-outline-secondary" id="halamanBerikutnya" disabled>Berikutnya <i class="bi bi-chevron-right"></i></button></div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalDetailRiwayat" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4">
            <div class="modal-header"><div><h5 class="modal-title">Detail Riwayat Perubahan</h5><div class="small text-secondary" id="detailWaktu"></div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body" id="isiDetailRiwayat"><div class="text-center text-secondary py-4"><span class="spinner-border spinner-border-sm me-2"></span>Memuat detail...</div></div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button></div>
        </div>
    </div>
</div>
<script src="<?= base_url('assets/js/riwayat-perubahan.js') ?>?v=1.0.0"></script>
<?= $this->endSection() ?>
