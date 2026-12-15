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

        <?php foreach (['pesan_gagal' => 'danger', 'pesan_sukses' => 'success', 'pesan_info' => 'info'] as $kunci => $jenis): ?>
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
                            <?php if ($ruang['kode_workspace'] === 'HOME'): ?>
                                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalPinHome" data-workspace-id="<?= (int) $ruang['id'] ?>">Masuk workspace <i class="bi bi-arrow-right ms-1"></i></button>
                            <?php else: ?>
                                <form action="<?= site_url('workspace/pilih') ?>" method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="workspace_id" value="<?= (int) $ruang['id'] ?>">
                                    <button type="submit" class="btn btn-primary">Masuk workspace <i class="bi bi-arrow-right ms-1"></i></button>
                                </form>
                            <?php endif; ?>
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
            <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-box-arrow-right me-1"></i> Keluar dari ATLAS</button>
        </form>
    </div>
</div>

<div class="modal fade" id="modalPinHome" tabindex="-1" aria-labelledby="judulModalPinHome" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 rounded-4 shadow">
            <form action="<?= site_url('workspace/pilih') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="workspace_id" id="workspaceIdPinHome">
                <div class="modal-header border-0 pb-1">
                    <div><div class="small text-uppercase fw-bold text-primary">Ruang pribadi</div><h5 class="modal-title fw-bold" id="judulModalPinHome">Masukkan PIN Home</h5></div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-secondary">Masukkan PIN 6 angka untuk membuka Home Workspace.</p>
                    <label for="pinHomeWorkspace" class="form-label fw-semibold">PIN Home</label>
                    <input type="password" class="form-control form-control-lg text-center" id="pinHomeWorkspace" name="pin_home" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="off" required>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Verifikasi dan masuk</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('modalPinHome');
    if (!modal) return;
    modal.addEventListener('show.bs.modal', function (event) {
        const pemicu = event.relatedTarget;
        document.getElementById('workspaceIdPinHome').value = pemicu.getAttribute('data-workspace-id') || '';
        const pin = document.getElementById('pinHomeWorkspace');
        pin.value = '';
        window.setTimeout(function () { pin.focus(); }, 150);
    });
});
</script>
<?= $this->endSection() ?>
