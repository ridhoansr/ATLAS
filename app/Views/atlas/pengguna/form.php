<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<?php if ($pesan=session()->getFlashdata('pesan_gagal')): ?><div class="alert alert-danger"><?= esc($pesan) ?></div><?php endif ?>
<?php $ubah=!empty($pengguna); ?>
<div class="card atlas-card"><div class="card-body p-4">
<form method="post" action="<?= $ubah?site_url('pengguna/'.$pengguna['id'].'/perbarui'):site_url('pengguna/simpan') ?>">
 <?= csrf_field() ?>
 <div class="row g-3">
  <div class="col-12 col-md-6"><label class="form-label">Nama lengkap</label><input class="form-control" name="nama_lengkap" maxlength="150" required value="<?= esc(old('nama_lengkap',$pengguna['nama_lengkap']??'')) ?>"></div>
  <div class="col-12 col-md-6"><label class="form-label">Nama pengguna</label><input class="form-control" name="nama_pengguna" minlength="3" maxlength="50" required value="<?= esc(old('nama_pengguna',$pengguna['nama_pengguna']??'')) ?>"></div>
  <div class="col-12 col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" maxlength="150" required value="<?= esc(old('email',$pengguna['email']??'')) ?>"></div>
  <div class="col-12 col-md-6"><label class="form-label">Kata sandi <?= $ubah?'(kosongkan jika tidak diubah)':'' ?></label><input class="form-control" type="password" name="kata_sandi" minlength="12" maxlength="255" <?= $ubah?'':'required' ?> autocomplete="new-password"><div class="form-text">Minimal 12 karakter.</div></div>
 </div>
 <hr class="my-4"><h2 class="h6 fw-bold">Akses Workspace dan Peran</h2><p class="small text-secondary">Pilih workspace dan peran yang berlaku bagi pengguna.</p>
 <div class="row g-3">
 <?php foreach($workspace as $w): $wid=(int)$w['id']; $nilai=(int)old('akses.'.$wid,$aksesTerpilih[$wid]??0); ?>
  <div class="col-12 col-lg-6"><div class="border rounded-3 p-3 h-100">
   <div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="ws<?= $wid ?>" <?= $nilai?'checked':'' ?> onchange="document.getElementById('peran<?= $wid ?>').disabled=!this.checked"><label class="form-check-label fw-semibold" for="ws<?= $wid ?>"><?= esc($w['nama_workspace']) ?></label></div>
   <select class="form-select form-select-sm" id="peran<?= $wid ?>" name="akses[<?= $wid ?>]" <?= $nilai?'':'disabled' ?>>
    <option value="">Pilih peran</option>
    <?php foreach($peran as $r): ?><option value="<?= (int)$r['id'] ?>" <?= $nilai===(int)$r['id']?'selected':'' ?>><?= esc($r['nama_peran']) ?></option><?php endforeach ?>
   </select>
  </div></div>
 <?php endforeach ?>
 </div>
 <div class="d-flex gap-2 mt-4"><button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1"></i>Simpan</button><a class="btn btn-outline-secondary" href="<?= site_url('pengguna') ?>">Batal</a></div>
</form></div></div>
<?= $this->endSection() ?>