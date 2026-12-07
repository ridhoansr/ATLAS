<?= $this->extend('atlas/layout') ?>

<?= $this->section('konten') ?>
<div class="row justify-content-center">
    <div class="col-12 col-xl-10">
        <div class="card atlas-card mb-4">
            <div class="card-body p-4">
                <h2 class="h4 fw-bold mb-1">Selamat datang, <?= esc(session()->get('nama_lengkap')) ?></h2>
                <p class="text-secondary mb-0">Pilih workspace untuk mulai bekerja di ATLAS.</p>
            </div>
        </div>

        <?php foreach (['pesan_gagal' => 'danger', 'pesan_sukses' => 'success'] as $kunci => $jenis): ?>
            <?php if ($pesan = session()->getFlashdata($kunci)): ?>
                <div class="alert alert-<?= $jenis ?>"><?= esc($pesan) ?></div>
            <?php endif; ?>
        <?php endforeach; ?>

        <div class="row g-4">
            <?php foreach ($workspace as $ruang): ?>
                <div class="col-12 col-lg-6">
                    <div class="card atlas-card atlas-workspace h-100">
                        <div class="card-body p-4">
                            <div class="atlas-icon mb-3" style="background:#e8f7fa;color:#168da5">
                                <i class="bi <?= $ruang['kode_workspace'] === 'HOME' ? 'bi-house-heart' : 'bi-briefcase' ?>"></i>
                            </div>
                            <span class="badge text-bg-light border mb-2"><?= esc($ruang['kode_workspace']) ?></span>
                            <h3 class="h4 fw-bold"><?= esc($ruang['nama_workspace']) ?></h3>
                            <p class="text-secondary"><?= esc($ruang['keterangan'] ?? '') ?></p>
                            <p class="small text-secondary">Peran: <?= esc($ruang['nama_peran']) ?></p>
                            <form action="<?= site_url('workspace/pilih') ?>" method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="workspace_id" value="<?= (int) $ruang['id'] ?>">
                                <button type="submit" class="btn btn-primary">Masuk workspace <i class="bi bi-arrow-right ms-1"></i></button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($workspace)): ?>
            <div class="alert alert-warning">Akun Anda belum memiliki akses workspace. Hubungi administrator ATLAS.</div>
        <?php endif; ?>

        <form action="<?= site_url('keluar') ?>" method="post" class="mt-4 text-end">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-box-arrow-right me-1"></i> Keluar</button>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
