<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="card atlas-card overflow-hidden">
            <div class="card-body p-4 p-lg-5 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <span class="badge rounded-pill text-bg-info-subtle text-info-emphasis mb-3">OFFICE WORKSPACE</span>
                    <h1 class="h3 fw-bold mb-2">Ringkasan Pekerjaan</h1>
                    <p class="text-secondary mb-0">Pantau tugas, progres pekerjaan, dan tenggat waktu dalam satu halaman.</p>
                </div>
                <div class="atlas-icon" style="width:72px;height:72px;background:#e8f7fa;color:#168da5;font-size:2rem"><i class="bi bi-briefcase"></i></div>
            </div>
        </div>
    </div>
</div>

<?php if (!$punyaAksesTugas): ?>
<div class="card atlas-card"><div class="card-body p-4">
    <h2 class="h5 fw-bold">Workspace OFFICE siap digunakan</h2>
    <p class="text-secondary mb-0">Anda belum memiliki hak akses untuk melihat ringkasan modul Tugas. Hubungi pemilik ATLAS untuk pengaturan hak akses.</p>
</div></div>
<?php else: ?>
<?php $r = $ringkasanTugas; ?>
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><div class="card atlas-card h-100"><div class="card-body p-3"><div class="d-flex justify-content-between align-items-start"><span class="small text-secondary">Tugas Aktif</span><span class="atlas-icon" style="width:42px;height:42px;background:#eaf2fb;color:#24466d;font-size:1.15rem"><i class="bi bi-folder2-open"></i></span></div><div class="display-6 fw-bold mt-2"><?= number_format($r['jumlah_tugas'], 0, ',', '.') ?></div><div class="small text-secondary">Tugas utama</div></div></div></div>
    <div class="col-6 col-xl-3"><div class="card atlas-card h-100"><div class="card-body p-3"><div class="d-flex justify-content-between align-items-start"><span class="small text-secondary">Dalam Proses</span><span class="atlas-icon" style="width:42px;height:42px;background:#fff4df;color:#b7791f;font-size:1.15rem"><i class="bi bi-arrow-repeat"></i></span></div><div class="display-6 fw-bold mt-2"><?= number_format($r['dalam_proses'], 0, ',', '.') ?></div><div class="small text-secondary">Rincian pekerjaan</div></div></div></div>
    <div class="col-6 col-xl-3"><div class="card atlas-card h-100"><div class="card-body p-3"><div class="d-flex justify-content-between align-items-start"><span class="small text-secondary">Selesai</span><span class="atlas-icon" style="width:42px;height:42px;background:#e8f7ef;color:#198754;font-size:1.15rem"><i class="bi bi-check2-circle"></i></span></div><div class="display-6 fw-bold mt-2"><?= number_format($r['selesai'], 0, ',', '.') ?></div><div class="small text-secondary">Rincian pekerjaan</div></div></div></div>
    <div class="col-6 col-xl-3"><div class="card atlas-card h-100"><div class="card-body p-3"><div class="d-flex justify-content-between align-items-start"><span class="small text-secondary">Terlambat</span><span class="atlas-icon" style="width:42px;height:42px;background:#fdecec;color:#dc3545;font-size:1.15rem"><i class="bi bi-exclamation-triangle"></i></span></div><div class="display-6 fw-bold mt-2"><?= number_format($r['terlambat'], 0, ',', '.') ?></div><div class="small text-secondary">Melewati tenggat</div></div></div></div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-lg-5"><div class="card atlas-card h-100"><div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h6 fw-bold mb-0">Penyelesaian Pekerjaan</h2><span class="fw-bold text-primary"><?= number_format($r['persentase_selesai'], 1, ',', '.') ?>%</span></div>
        <div class="progress" style="height:10px"><div class="progress-bar" role="progressbar" style="width:<?= min(100, max(0, $r['persentase_selesai'])) ?>%" aria-valuenow="<?= esc($r['persentase_selesai']) ?>" aria-valuemin="0" aria-valuemax="100"></div></div>
        <div class="d-flex justify-content-between small text-secondary mt-2"><span><?= number_format($r['selesai'], 0, ',', '.') ?> selesai</span><span><?= number_format($r['jumlah_rincian'], 0, ',', '.') ?> rincian aktif</span></div>
        <div class="d-flex flex-wrap gap-3 mt-4 small"><span><i class="bi bi-pause-circle text-warning me-1"></i><?= number_format($r['ditunda'], 0, ',', '.') ?> ditunda</span><span><i class="bi bi-list-check text-secondary me-1"></i><?= number_format($r['jumlah_rincian'], 0, ',', '.') ?> total rincian</span></div>
    </div></div></div>
    <div class="col-12 col-lg-7"><div class="card atlas-card h-100"><div class="card-header bg-white border-0 px-4 pt-4"><div class="d-flex justify-content-between align-items-center"><div><h2 class="h6 fw-bold mb-1">Mendekati Tenggat</h2><p class="small text-secondary mb-0">Pekerjaan dengan tenggat 7 hari ke depan</p></div><i class="bi bi-calendar-week fs-4 text-primary"></i></div></div>
        <div class="card-body px-4 pt-2">
        <?php if (!$tugasTenggat): ?><div class="text-center text-secondary py-4">Tidak ada pekerjaan yang mendekati tenggat.</div>
        <?php else: ?><div class="list-group list-group-flush">
            <?php foreach ($tugasTenggat as $item): ?><div class="list-group-item px-0 py-3">
                <div class="d-flex justify-content-between align-items-start gap-3"><div class="min-w-0"><div class="fw-semibold text-truncate"><?= esc($item['nama_item']) ?></div><div class="small text-secondary text-truncate"><?= esc($item['judul_tugas']) ?><?= $item['nama_petugas'] ? ' · '.esc($item['nama_petugas']) : '' ?></div></div>
                <div class="text-end flex-shrink-0"><div class="small fw-semibold"><?= esc(date('d/m/Y', strtotime($item['tenggat_waktu']))) ?></div><span class="badge text-bg-light"><?= esc(str_replace('_', ' ', $item['status'])) ?></span></div></div>
            </div><?php endforeach ?>
        </div><?php endif ?>
        </div>
    </div></div>
</div>

<div class="d-flex flex-wrap gap-2">
    <a href="<?= site_url('office/tugas') ?>" class="btn btn-primary"><i class="bi bi-list-check me-1"></i> Kelola Tugas</a>
    <a href="<?= site_url('office/petugas') ?>" class="btn btn-outline-primary"><i class="bi bi-people me-1"></i> Master Petugas</a>
</div>
<?php endif ?>
<?= $this->endSection() ?>
