<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<div class="card atlas-card overflow-hidden mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h2 class="h5 fw-bold mb-1">Pengaturan Hak Akses</h2>
                <p class="text-secondary small mb-0">Kelola seluruh peran ATLAS. Pemilik memiliki akses penuh; Admin dan Pengguna diatur sesuai kebutuhan setiap workspace.</p>
            </div>
            <form method="get" action="<?= site_url('peran-hak-akses') ?>" class="d-flex align-items-center gap-2">
                <label for="pilihWorkspace" class="small fw-semibold text-secondary">Workspace</label>
                <select class="form-select" id="pilihWorkspace" name="workspace" onchange="this.form.submit()">
                    <?php foreach ($daftarWorkspace as $w): ?>
                        <option value="<?= esc($w['kode_workspace']) ?>" <?= $workspaceAktif && $workspaceAktif['id'] == $w['id'] ? 'selected' : '' ?>><?= esc($w['nama_workspace']) ?></option>
                    <?php endforeach ?>
                </select>
            </form>
        </div>
    </div>
</div>

<?php if (!$workspaceAktif || !$daftarIzin): ?>
    <div class="alert alert-info border-0 rounded-3"><i class="bi bi-info-circle me-2"></i>Katalog hak akses belum tersedia. Jalankan seeder hak akses awal terlebih dahulu.</div>
<?php else: ?>
    <div class="card atlas-card mb-4 border-primary-subtle">
        <div class="card-body p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <span class="atlas-heading-icon text-primary"><i class="bi bi-shield-fill-check"></i></span>
                <div>
                    <span class="badge rounded-pill text-bg-primary mb-1">PEMILIK</span>
                    <h3 class="h6 fw-bold mb-1">Akses Penuh ATLAS</h3>
                    <p class="small text-secondary mb-0">Pemilik otomatis memiliki seluruh izin pada HOME dan OFFICE. Hak akses ini tidak dapat dibatasi dari pengaturan peran.</p>
                </div>
            </div>
            <span class="badge text-bg-success rounded-pill px-3 py-2"><i class="bi bi-check-circle me-1"></i>Seluruh izin aktif</span>
        </div>
    </div>
    <div class="alert alert-light border rounded-3 mb-4">
        <i class="bi bi-sliders text-primary me-2"></i>
        Atur hak akses <strong>Administrator</strong> dan <strong>Pengguna</strong> untuk workspace <strong><?= esc($workspaceAktif['nama_workspace']) ?></strong>. Pengaturan HOME dan OFFICE dilakukan terpisah.
    </div>

    <div class="row g-4">
    <?php foreach ($daftarPeran as $r): ?>
        <div class="col-12 col-xl-6">
            <form method="post" action="<?= site_url('peran-hak-akses/simpan') ?>" class="card atlas-card h-100">
                <?= csrf_field() ?>
                <input type="hidden" name="workspace_id" value="<?= (int)$workspaceAktif['id'] ?>">
                <input type="hidden" name="peran_id" value="<?= (int)$r['id'] ?>">
                <div class="card-header bg-white border-0 p-4 pb-2 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="badge rounded-pill text-bg-primary mb-2"><?= esc($r['kode_peran']) ?></span>
                        <h3 class="h6 fw-bold mb-0"><?= esc($r['nama_peran']) ?></h3>
                    </div>
                    <span class="atlas-heading-icon"><i class="bi bi-shield-lock"></i></span>
                </div>
                <div class="card-body px-4 pt-2">
                    <?php
                    $kelompok = [];
                    foreach ($daftarIzin as $izin) $kelompok[$izin['modul']][] = $izin;
                    ?>
                    <?php foreach ($kelompok as $namaModul => $izinModul): ?>
                        <div class="permission-group mb-3">
                            <div class="small fw-bold text-secondary text-uppercase mb-2"><?= esc($namaModul) ?></div>
                            <div class="row g-2">
                                <?php foreach ($izinModul as $izin): ?>
                                    <div class="col-12 col-sm-6">
                                        <label class="permission-option d-flex align-items-center gap-2 p-2 rounded-3 border h-100">
                                            <input class="form-check-input mt-0" type="checkbox" name="hak_akses[]" value="<?= (int)$izin['id'] ?>" <?= in_array((int)$izin['id'], $izinTerpilih[$r['id']] ?? [], true) ? 'checked' : '' ?>>
                                            <span class="small"><?= esc($izin['nama_hak_akses']) ?></span>
                                        </label>
                                    </div>
                                <?php endforeach ?>
                            </div>
                        </div>
                    <?php endforeach ?>
                </div>
                <div class="card-footer bg-white border-0 px-4 pb-4 pt-0 d-flex justify-content-between align-items-center">
                    <small class="text-secondary">Centang izin yang diperbolehkan.</small>
                    <button type="submit" class="btn btn-primary rounded-3"><i class="bi bi-check2-circle me-1"></i>Simpan Hak Akses</button>
                </div>
            </form>
        </div>
    <?php endforeach ?>
    </div>
<?php endif ?>
<?= $this->endSection() ?>
