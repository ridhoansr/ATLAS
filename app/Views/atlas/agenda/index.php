<?= $this->extend('atlas/layout') ?>

<?= $this->section('konten') ?>

<link rel="stylesheet" href="<?= base_url('assets/css/agenda.css') ?>?v=20261214-2">

<div class="agenda-toolbar card atlas-card mb-3">
    <div class="card-body d-flex flex-wrap align-items-center gap-2">
        <div class="me-auto">
            <div class="fw-semibold">Kalender Agenda</div>
            <div class="text-secondary small">Kelola jadwal dan kegiatan workspace OFFICE</div>
        </div>
        <div class="input-group input-group-sm agenda-search">
            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
            <input type="search" class="form-control" id="agenda-kata-kunci" placeholder="Cari agenda...">
        </div>
        <select class="form-select form-select-sm agenda-filter" id="agenda-filter-tahun" aria-label="Filter tahun agenda">
            <?php for ($tahun = (int) date('Y'); $tahun >= 1900; $tahun--): ?>
                <option value="<?= $tahun ?>" <?= $tahun === (int) date('Y') ? 'selected' : '' ?>><?= $tahun ?></option>
            <?php endfor ?>
        </select>
        <input type="date" class="form-control form-control-sm agenda-filter" id="agenda-filter-tanggal-dari" aria-label="Tanggal mulai" title="Tanggal mulai">
        <input type="date" class="form-control form-control-sm agenda-filter" id="agenda-filter-tanggal-sampai" aria-label="Tanggal akhir" title="Tanggal akhir">
        <select class="form-select form-select-sm agenda-filter" id="agenda-filter-status">
            <option value="">Semua status</option>
            <option value="TERJADWAL">Terjadwal</option>
            <option value="BERLANGSUNG">Berlangsung</option>
            <option value="SELESAI">Selesai</option>
            <option value="DITUNDA">Ditunda</option>
            <option value="DIBATALKAN">Dibatalkan</option>
        </select>
        <select class="form-select form-select-sm agenda-filter" id="agenda-filter-jenis">
            <option value="">Semua jenis</option>
        </select>
        <select class="form-select form-select-sm agenda-filter" id="agenda-filter-pj">
            <option value="">Semua penanggung jawab</option>
        </select>
        <select class="form-select form-select-sm agenda-filter" id="agenda-filter-peserta">
            <option value="">Semua peserta</option>
        </select>
        <select class="form-select form-select-sm agenda-filter" id="agenda-filter-pengulangan">
            <option value="">Semua pola</option>
            <option value="TIDAK">Tidak berulang</option>
            <option value="HARIAN">Harian</option>
            <option value="MINGGUAN">Mingguan</option>
            <option value="BULANAN">Bulanan</option>
            <option value="TAHUNAN">Tahunan</option>
        </select>
        <button type="button" class="btn btn-sm btn-primary" id="agenda-buat">
            <i class="bi bi-plus-lg me-1"></i>Tambah Agenda
        </button>
        <button type="button" class="btn btn-sm btn-outline-primary" id="agenda-mode-rentang">
            <i class="bi bi-calendar-range me-1"></i>Pilih Rentang
        </button>
        <button type="button" class="btn btn-sm btn-light" id="agenda-reset-filter">
            <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Filter
        </button>
    </div>
    <div class="px-3 pb-3 d-none" id="agenda-petunjuk-rentang">
        <div class="alert alert-info py-2 mb-0 small">
            Klik tanggal awal, kemudian klik tanggal akhir pada kalender. Tekan Escape untuk membatalkan pemilihan rentang.
            <span class="fw-semibold ms-1" id="agenda-label-rentang"></span>
        </div>
    </div>
</div>

<div class="card atlas-card mb-3">
    <div class="card-body p-2 p-md-3">
        <div id="kalender-agenda"></div>
    </div>
</div>

<div class="card atlas-card">
    <div class="card-header bg-white border-0 pt-3 px-3 d-flex align-items-center justify-content-between">
        <div>
            <h5 class="mb-1 fw-semibold">Daftar Agenda</h5>
            <div class="small text-secondary" id="agenda-keterangan-daftar">Seluruh agenda ditampilkan berdasarkan tanggal dan waktu</div>
        </div>
        <span class="badge text-bg-light" id="agenda-jumlah">0 agenda</span>
    </div>
    <div class="card-body pt-0">
        <ul class="nav nav-pills nav-fill gap-2 mb-3" id="agenda-tab-daftar" role="tablist">
            <li class="nav-item" role="presentation"><button class="nav-link active" type="button" data-kelompok="BERLANGSUNG">Sedang Berlangsung</button></li>
            <li class="nav-item" role="presentation"><button class="nav-link" type="button" data-kelompok="DATANG">Akan Datang</button></li>
            <li class="nav-item" role="presentation"><button class="nav-link" type="button" data-kelompok="SELESAI">Selesai</button></li>
        </ul>
        <div id="agenda-daftar" class="agenda-list">
            <div class="text-center text-secondary py-5"><span class="spinner-border spinner-border-sm me-2"></span>Memuat agenda...</div>
        </div>
        <div id="agenda-pagination" class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3 d-none">
            <small class="text-secondary" id="agenda-pagination-info"></small>
            <div class="btn-group btn-group-sm" role="group" aria-label="Navigasi halaman agenda">
                <button type="button" class="btn btn-outline-secondary" id="agenda-halaman-sebelumnya" disabled>Sebelumnya</button>
                <button type="button" class="btn btn-outline-secondary" id="agenda-halaman-berikutnya" disabled>Berikutnya</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-agenda" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4">
            <form id="form-agenda">
                <div class="modal-header border-0 px-4 pt-4">
                    <div><h5 class="modal-title fw-semibold" id="agenda-modal-judul">Tambah Agenda</h5><div class="small text-secondary">Lengkapi informasi kegiatan OFFICE</div></div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body px-4">
                    <input type="hidden" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
                    <input type="hidden" name="agenda_id" id="agenda-id">
                    <div class="row g-3">
                        <div class="col-md-8"><label class="form-label">Judul Agenda *</label><input class="form-control" name="judul_agenda" maxlength="200" required></div>
                        <div class="col-md-4"><label class="form-label">Jenis Agenda</label><select class="form-select" name="jenis_agenda_id" id="agenda-jenis"><option value="">Tanpa jenis</option></select></div>
                        <div class="col-12"><label class="form-label">Deskripsi</label><textarea class="form-control" name="deskripsi" rows="2"></textarea></div>
                        <div class="col-md-6"><label class="form-label">Tanggal Mulai *</label><input type="date" class="form-control" name="tanggal_mulai" required></div>
                        <div class="col-md-6"><label class="form-label">Tanggal Selesai *</label><input type="date" class="form-control" name="tanggal_selesai" required></div>
                        <div class="col-md-6"><label class="form-label">Waktu Mulai</label><input type="time" class="form-control" name="waktu_mulai"></div>
                        <div class="col-md-6"><label class="form-label">Waktu Selesai</label><input type="time" class="form-control" name="waktu_selesai"></div>
                        <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="sepanjang_hari" value="1" id="agenda-sepanjang-hari"><label class="form-check-label" for="agenda-sepanjang-hari">Sepanjang hari</label></div></div>
                        <div class="col-md-6"><label class="form-label">Lokasi</label><input class="form-control" name="lokasi" maxlength="255"></div>
                        <div class="col-md-6"><label class="form-label">Penanggung Jawab</label><select class="form-select" name="penanggung_jawab_id" id="agenda-pj"><option value="">Belum ditentukan</option></select></div>
                        <div class="col-md-6"><label class="form-label">Peserta</label><select class="form-select" name="peserta[]" id="agenda-peserta" multiple size="4"></select><div class="form-text">Pilih pengguna ATLAS yang menjadi peserta.</div></div>
                        <div class="col-md-6"><label class="form-label">Tautan Tugas OFFICE</label><select class="form-select" name="tugas[]" id="agenda-tugas" multiple size="4"></select></div>
                        <div class="col-md-6"><label class="form-label">Pengingat</label><select class="form-select" name="pengingat[]" id="agenda-pengingat" multiple size="4">
                            <option value="0">Saat dimulai</option><option value="5">5 menit sebelumnya</option><option value="15">15 menit sebelumnya</option><option value="30">30 menit sebelumnya</option><option value="60">1 jam sebelumnya</option><option value="1440">1 hari sebelumnya</option>
                        </select><div class="form-text">Pengingat diproses melalui layanan notifikasi ATLAS. Penerima saat ini mengikuti peserta agenda.</div></div>
                        <div class="col-md-6"><label class="form-label">Pengulangan</label><select class="form-select" name="aturan_pengulangan"><option value="TIDAK">Tidak berulang</option><option value="HARIAN">Harian</option><option value="MINGGUAN">Mingguan</option><option value="BULANAN">Bulanan</option><option value="TAHUNAN">Tahunan</option></select></div>
                        <div class="col-md-6"><label class="form-label">Interval Pengulangan</label><input type="number" class="form-control" name="interval_pengulangan" min="1" value="1"></div>
                        <div class="col-md-6"><label class="form-label">Akhir Pengulangan</label><input type="date" class="form-control" name="tanggal_akhir_pengulangan"></div>
                        <div class="col-md-6"><label class="form-label">Jumlah Kejadian (opsional)</label><input type="number" class="form-control" name="jumlah_pengulangan" min="1"></div>
                        <div class="col-12"><label class="form-label">Catatan Internal</label><textarea class="form-control" name="catatan_internal" rows="2"></textarea></div>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary" id="agenda-simpan">Simpan Agenda</button></div>
            </form>
        </div>
    </div>
</div>

<script src="<?= base_url('assets/fullcalendar/index.global.min.js') ?>?v=6.1.22"></script>
<script src="<?= base_url('assets/fullcalendar/locales-all.global.min.js') ?>?v=6.1.22"></script>
<script>
window.ATLAS_AGENDA = {
    urlData: <?= json_encode(site_url('office/agenda/data')) ?>,
    urlDaftar: <?= json_encode(site_url('office/agenda/daftar')) ?>,
    urlHariLibur: <?= json_encode(site_url('office/agenda/hari-libur')) ?>,
    urlDaftar: <?= json_encode(site_url('office/agenda/daftar')) ?>,
    urlFormulir: <?= json_encode(site_url('office/agenda/formulir')) ?>,
    urlSimpan: <?= json_encode(site_url('office/agenda/simpan')) ?>,
    urlDetail: <?= json_encode(site_url('office/agenda')) ?>,
    csrfName: <?= json_encode(csrf_token()) ?>,
    csrfHash: <?= json_encode(csrf_hash()) ?>
};
</script>
<script src="<?= base_url('assets/js/agenda.js') ?>?v=20261214-3"></script>
<?= $this->endSection() ?>
