<?= $this->extend('atlas/layout') ?>

<?= $this->section('konten') ?>
<div class="row g-4">
    <div class="col-12">
        <div class="card atlas-card overflow-hidden">
            <div class="card-body p-4 p-lg-5">
                <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
                    <div>
                        <span class="badge rounded-pill text-bg-info-subtle text-info-emphasis mb-3"><?= esc($kodeWorkspace) ?> WORKSPACE</span>
                        <h1 class="h2 fw-bold mb-2"><?= esc($namaWorkspace) ?></h1>
                        <p class="text-secondary mb-0"><?= esc($deskripsiWorkspace) ?></p>
                    </div>
                    <div class="atlas-icon" style="width:76px;height:76px;background:#e8f7fa;color:#168da5;font-size:2rem">
                        <i class="bi <?= esc($ikonWorkspace) ?>"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12">
        <div class="card atlas-card">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold">Ruang kerja siap dikembangkan</h2>
                <p class="text-secondary mb-0">Fondasi workspace <?= esc($kodeWorkspace) ?> sudah aktif. Modul-modul akan ditambahkan secara bertahap tanpa memisahkan Core ATLAS.</p>
                <div class="mt-3 d-flex flex-wrap gap-2">
                    <?php if (($kodeWorkspace ?? '') === 'HOME'): ?>
                    <a href="<?= site_url('home/pwa') ?>" class="btn btn-primary"><i class="bi bi-phone me-1"></i>Aktivasi / Buka PWA Home</a>
                    <?php endif; ?>
                    <a href="<?= site_url('workspace') ?>" class="btn btn-outline-primary">
                        <i class="bi bi-arrow-left-right me-1"></i> Ganti Workspace
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
