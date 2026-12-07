<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<div class="card atlas-card overflow-hidden">
    <div class="card-header bg-white border-0 p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="atlas-heading-icon"><i class="bi bi-people"></i></span>
                <h2 class="h5 fw-bold mb-0">Daftar Pengguna</h2>
            </div>
            <p class="text-secondary small mb-0">Kelola akun, status, dan hak akses workspace ATLAS.</p>
        </div>
        <a href="<?= site_url('pengguna/baru') ?>" class="btn btn-primary rounded-3 px-3">
            <i class="bi bi-person-plus me-1"></i> Tambah Pengguna
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 atlas-table">
            <thead><tr><th class="ps-4">Pengguna</th><th>Nama Pengguna</th><th>Akses Workspace</th><th>Status</th><th>Login Terakhir</th><th class="text-end pe-4">Aksi</th></tr></thead>
            <tbody>
            <?php if (!$daftarPengguna): ?>
                <tr><td colspan="6" class="text-center text-secondary py-5"><i class="bi bi-person-x fs-2 d-block mb-2"></i>Belum ada data pengguna.</td></tr>
            <?php endif ?>
            <?php foreach ($daftarPengguna as $p): ?>
                <tr>
                    <td class="ps-4">
                        <div class="d-flex align-items-center gap-3">
                            <span class="avatar-inisial"><?= esc(mb_strtoupper(mb_substr($p['nama_lengkap'], 0, 1))) ?></span>
                            <div><div class="fw-semibold"><?= esc($p['nama_lengkap']) ?></div><small class="text-secondary"><?= esc($p['email']) ?></small></div>
                        </div>
                    </td>
                    <td><span class="font-monospace small"><?= esc($p['nama_pengguna']) ?></span></td>
                    <td><small><?= esc($p['akses_workspace'] ?: 'Belum ada akses') ?></small></td>
                    <td><span class="badge rounded-pill text-bg-<?= $p['status_aktif'] ? 'success' : 'secondary' ?>"><?= $p['status_aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td>
                    <td><small class="text-secondary"><?= $p['login_terakhir'] ? esc(date('d-m-Y H:i', strtotime($p['login_terakhir']))) : 'Belum pernah' ?></small></td>
                    <td class="text-end pe-4">
                        <div class="d-inline-flex gap-1">
                            <a href="<?= site_url('pengguna/'.$p['id'].'/edit') ?>" class="btn btn-sm btn-light border rounded-3" title="Ubah"><i class="bi bi-pencil-square text-primary"></i></a>
                            <?php if ((int)$p['id'] !== (int)session()->get('pengguna_id')): ?>
                                <form action="<?= site_url('pengguna/'.$p['id'].'/status') ?>" method="post" class="d-inline" data-konfirmasi="<?= $p['status_aktif'] ? 'Nonaktifkan akun pengguna ini?' : 'Aktifkan kembali akun pengguna ini?' ?>" data-konfirmasi-teks="Status akun akan diperbarui.">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-light border rounded-3" title="<?= $p['status_aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?>"><i class="bi bi-<?= $p['status_aktif'] ? 'person-dash text-warning' : 'person-check text-success' ?>"></i></button>
                                </form>
                                <form action="<?= site_url('pengguna/'.$p['id'].'/hapus') ?>" method="post" class="d-inline" data-konfirmasi="Hapus akun <?= esc($p['nama_lengkap'], 'attr') ?>?" data-konfirmasi-teks="Akun dan relasi akses workspace akan dihapus permanen. Tindakan ini tidak dapat dibatalkan." data-konfirmasi-aksi="Hapus Pengguna" data-konfirmasi-warna="#dc3545">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-light border rounded-3" title="Hapus"><i class="bi bi-trash3 text-danger"></i></button>
                                </form>
                            <?php else: ?>
                                <button class="btn btn-sm btn-light border rounded-3" type="button" disabled title="Akun aktif"><i class="bi bi-shield-lock text-secondary"></i></button>
                            <?php endif ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white border-0 px-4 py-3"><small class="text-secondary"><i class="bi bi-info-circle me-1"></i>Akun yang sedang digunakan tidak dapat dinonaktifkan atau dihapus.</small></div>
</div>
<?= $this->endSection() ?>