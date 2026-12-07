<?= $this->extend('atlas/layout') ?>

<?= $this->section('konten') ?>
<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card atlas-card overflow-hidden">
            <div class="card-body p-4 p-lg-5">
                <div class="row align-items-center">
                    <div class="col-lg-8">
                        <span class="badge rounded-pill text-bg-info-subtle text-info-emphasis mb-3">PLATFORM TERPADU</span>
                        <h1 class="display-6 fw-bold mb-2">Selamat datang di <span style="color:#24466d">ATLAS</span></h1>
                        <p class="text-secondary mb-0"><?= esc($kepanjangan) ?></p>
                        <p class="mt-3 mb-0">Satu platform untuk mengelola kehidupan pribadi dan aktivitas pekerjaan dalam satu sistem terpadu.</p>
                    </div>
                    <div class="col-lg-4 d-none d-lg-flex justify-content-center">
                        <div class="rounded-4 p-4" style="background:#e8f7fa">
                            <i class="bi bi-compass" style="font-size:5rem;color:#24466d"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
    <div>
        <h2 class="h4 fw-bold mb-1">Ruang kerja Anda</h2>
        <p class="text-secondary mb-0">Pilih lingkungan aktivitas yang ingin dikelola.</p>
    </div>
    <span class="badge text-bg-light border">2 Workspace</span>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-6" id="workspace-home">
        <div class="card atlas-card atlas-workspace h-100">
            <div class="card-body p-4">
                <div class="d-flex align-items-start justify-content-between">
                    <div class="atlas-icon mb-3" style="background:#e8f7fa;color:#168da5">
                        <i class="bi bi-house-heart"></i>
                    </div>
                    <span class="badge rounded-pill text-bg-light border">HOME</span>
                </div>
                <h3 class="h4 fw-bold">Home Workspace</h3>
                <p class="text-secondary">Kelola keuangan pribadi, rumah tangga, agenda, tugas, belanja, dan kebutuhan sehari-hari.</p>
                <button type="button" class="btn btn-outline-primary" disabled>
                    Segera tersedia <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6" id="workspace-office">
        <div class="card atlas-card atlas-workspace h-100">
            <div class="card-body p-4">
                <div class="d-flex align-items-start justify-content-between">
                    <div class="atlas-icon mb-3" style="background:#edf1fa;color:#355a91">
                        <i class="bi bi-briefcase"></i>
                    </div>
                    <span class="badge rounded-pill text-bg-light border">OFFICE</span>
                </div>
                <h3 class="h4 fw-bold">Office Workspace</h3>
                <p class="text-secondary">Kelola pekerjaan, agenda kantor, proyek, dokumen, arsip, inventaris, dan produktivitas.</p>
                <button type="button" class="btn btn-outline-primary" disabled>
                    Segera tersedia <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<div class="alert alert-light border mt-4 mb-0" role="status">
    <i class="bi bi-info-circle me-2 text-info"></i>
    Ini adalah kerangka antarmuka awal. Autentikasi, pemilihan workspace aktif, hak akses, dan modul akan diaktifkan pada tahap berikutnya.
</div>
<?= $this->endSection() ?>
