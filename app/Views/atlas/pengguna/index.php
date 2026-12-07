<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<?php foreach (['pesan_gagal'=>'danger','pesan_sukses'=>'success'] as $k=>$jenis): if ($pesan=session()->getFlashdata($k)): ?>
<div class="alert alert-<?= $jenis ?>"><?= esc($pesan) ?></div>
<?php endif; endforeach ?>
<div class="card atlas-card">
 <div class="card-header bg-white border-0 p-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
  <div><h2 class="h5 fw-bold mb-1">Daftar Pengguna</h2><p class="text-secondary small mb-0">Kelola akun dan akses workspace ATLAS.</p></div>
  <a href="<?= site_url('pengguna/baru') ?>" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Tambah Pengguna</a>
 </div>
 <div class="table-responsive"><table class="table table-hover align-middle mb-0">
  <thead class="table-light"><tr><th class="ps-4">Pengguna</th><th>Nama Pengguna</th><th>Akses Workspace</th><th>Status</th><th>Login Terakhir</th><th class="text-end pe-4">Aksi</th></tr></thead>
  <tbody>
  <?php if (!$daftarPengguna): ?><tr><td colspan="6" class="text-center text-secondary py-4">Belum ada pengguna.</td></tr><?php endif ?>
  <?php foreach ($daftarPengguna as $p): ?><tr>
   <td class="ps-4"><div class="fw-semibold"><?= esc($p['nama_lengkap']) ?></div><small class="text-secondary"><?= esc($p['email']) ?></small></td>
   <td><?= esc($p['nama_pengguna']) ?></td><td><small><?= esc($p['akses_workspace'] ?: 'Belum ada akses') ?></small></td>
   <td><span class="badge text-bg-<?= $p['status_aktif']?'success':'secondary' ?>"><?= $p['status_aktif']?'Aktif':'Nonaktif' ?></span></td>
   <td><small><?= $p['login_terakhir']?esc(date('d-m-Y H:i',strtotime($p['login_terakhir']))):'Belum pernah' ?></small></td>
   <td class="text-end pe-4">
    <a href="<?= site_url('pengguna/'.$p['id'].'/edit') ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
    <?php if ((int)$p['id']!==(int)session()->get('pengguna_id')): ?>
    <form action="<?= site_url('pengguna/'.$p['id'].'/status') ?>" method="post" class="d-inline" onsubmit="return confirm('Ubah status akun pengguna ini?')">
     <?= csrf_field() ?><button class="btn btn-sm btn-outline-<?= $p['status_aktif']?'danger':'success' ?>"><i class="bi bi-<?= $p['status_aktif']?'person-dash':'person-check' ?>"></i></button>
    </form><?php endif ?>
   </td>
  </tr><?php endforeach ?>
  </tbody>
 </table></div>
</div>
<?= $this->endSection() ?>