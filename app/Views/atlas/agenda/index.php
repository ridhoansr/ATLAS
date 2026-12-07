<?= $this->extend('atlas/layout') ?>

<?= $this->section('konten') ?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css">
<link rel="stylesheet" href="<?= base_url('assets/css/agenda.css') ?>">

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
        <select class="form-select form-select-sm agenda-filter" id="agenda-filter-status">
            <option value="">Semua status</option>
            <option value="TERJADWAL">Terjadwal</option>
            <option value="BERLANGSUNG">Berlangsung</option>
            <option value="SELESAI">Selesai</option>
            <option value="DITUNDA">Ditunda</option>
            <option value="DIBATALKAN">Dibatalkan</option>
        </select>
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
        <div id="agenda-daftar" class="agenda-list">
            <div class="text-center text-secondary py-5"><span class="spinner-border spinner-border-sm me-2"></span>Memuat agenda...</div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script>
window.ATLAS_AGENDA = {
    urlData: <?= json_encode(site_url('office/agenda/data')) ?>,
    urlDaftar: <?= json_encode(site_url('office/agenda/daftar')) ?>,
    csrfName: <?= json_encode(csrf_token()) ?>,
    csrfHash: <?= json_encode(csrf_hash()) ?>
};
</script>
<script src="<?= base_url('assets/js/agenda.js') ?>"></script>
<?= $this->endSection() ?>
