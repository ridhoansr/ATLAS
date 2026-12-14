<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<div class="container-fluid py-3" id="halamanImporDpa"
     data-url-unggah="<?= site_url('office/realisasi-keuangan/impor/unggah') ?>"
     data-url-daftar="<?= site_url('office/realisasi-keuangan/impor/daftar') ?>"
     data-url-dpa-murni="<?= site_url('office/realisasi-keuangan/impor/dpa-murni') ?>"
     data-url-ekstrak="<?= site_url('office/realisasi-keuangan/impor') ?>"
     data-url-pratinjau="<?= site_url('office/realisasi-keuangan/impor') ?>"
     data-url-koreksi="<?= site_url('office/realisasi-keuangan/impor') ?>"
     data-url-draft="<?= site_url('office/realisasi-keuangan/impor') ?>"
     data-url-pemeriksaan="<?= site_url('office/realisasi-keuangan/impor') ?>"
     data-url-putusan="<?= site_url('office/realisasi-keuangan/impor') ?>"
     data-url-kembali="<?= site_url('office/realisasi-keuangan') ?>">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h4 class="mb-1">Impor Dokumen DPA / DPPA</h4>
            <p class="text-secondary mb-0">Unggah dokumen PDF untuk disiapkan pada proses ekstraksi dan pemeriksaan.</p>
        </div>
        <a href="<?= site_url('office/realisasi-keuangan') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
    </div>

    <div class="alert alert-info border-0">
        <i class="bi bi-info-circle me-2"></i>
        Sistem mengekstrak kandidat rekening dari PDF yang memiliki teks. Hasil ekstraksi dapat diperiksa dan dikoreksi sebelum disiapkan sebagai DRAFT. OCR untuk PDF hasil pindai masih dalam pengembangan. Dokumen tidak menjadi pagu aktif sebelum pemeriksaan dan persetujuan versi.
    </div>

    <?php if (!empty($bolehImpor)): ?>
    <div class="card atlas-card mb-4">
        <div class="card-header bg-transparent"><strong>Unggah dokumen</strong></div>
        <div class="card-body">
            <form id="formUnggahDpa" enctype="multipart/form-data">
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label">Jenis dokumen <span class="text-danger">*</span></label>
                        <select name="jenis_versi" id="jenisDokumenDpa" class="form-select" required>
                            <option value="MURNI">DPA Murni</option>
                            <option value="PERGESERAN">DPA Pergeseran</option>
                            <option value="PERUBAHAN">DPPA / DPA Perubahan</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-8 d-none" id="wadahDpaInduk">
                        <label class="form-label">Pilih DPA Murni yang akan dilanjutkan <span class="text-danger">*</span></label>
                        <select name="dpa_id_induk" id="dpaInduk" class="form-select">
                            <option value="">Memuat daftar DPA Murni...</option>
                        </select>
                        <div class="form-text">Hanya DPA Murni yang sudah disetujui dan tidak memiliki proses impor tertunda yang dapat dipilih.</div>
                    </div>
                    <div class="col-12 col-md-5">
                        <label class="form-label" id="labelNomorDokumen">Nomor DPA Murni <span class="text-danger">*</span></label>
                        <input name="nomor_dokumen" id="nomorDokumenDpa" class="form-control" maxlength="150" required>
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label">Tahun anggaran <span class="text-danger">*</span></label>
                        <input name="tahun_anggaran" id="tahunAnggaranDpa" type="number" class="form-control" min="2000" max="2200" value="<?= date('Y') ?>" required>
                        <div class="form-text d-none" id="keteranganTahunDpa">Tahun mengikuti DPA Murni yang dipilih.</div>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label">File PDF <span class="text-danger">*</span></label>
                        <input name="dokumen" type="file" class="form-control" accept="application/pdf,.pdf" required>
                        <div class="form-text">PDF maksimal 20 MB.</div>
                    </div>
                </div>
                <div class="d-flex justify-content-end mt-3">
                    <button class="btn btn-primary" type="submit" id="tombolUnggah"><i class="bi bi-cloud-arrow-up me-1"></i>Unggah dokumen</button>
                </div>
            </form>     </form>
        </div>
    </div>

    <?php endif; ?>

    <div class="card atlas-card">
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
            <strong>Riwayat unggahan DPA</strong>
            <button class="btn btn-sm btn-outline-secondary" type="button" id="muatDaftar"><i class="bi bi-arrow-clockwise me-1"></i>Muat ulang</button>
        </div>
        <div class="table-responsive">
            <table class="table atlas-table align-middle mb-0">
                <thead><tr><th>Dokumen</th><th>Nomor Dokumen</th><th>Tahun</th><th>Metode</th><th>Status</th><th>Diunggah</th><th>Aksi</th></tr></thead>
                <tbody id="isiDaftar"><tr><td colspan="7" class="text-center text-secondary py-4">Memuat data...</td></tr></tbody>
            </table>
        </div>
    </div>
</div>
<script src="<?= base_url('assets/js/dpa-impor.js') ?>?v=1.4.0"></script>
<?= $this->endSection() ?>
