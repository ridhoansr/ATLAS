<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<div class="container-fluid px-0">
 <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
  <div><h1 class="h4 fw-bold mb-1">Perangkat PWA Home</h1><p class="text-secondary mb-0">Kelola perangkat yang dapat membuka ATLAS Home menggunakan PIN.</p></div>
  <a href="<?= site_url('home/saku-baiman') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
 </div>
 <?php foreach (['pesan_sukses'=>'success','pesan_gagal'=>'danger'] as $kunci=>$jenis): if($pesan=session()->getFlashdata($kunci)): ?>
  <div class="alert alert-<?= $jenis ?> rounded-3"><?= esc($pesan) ?></div>
 <?php endif; endforeach; ?>
 <div class="card atlas-card border-0"><div class="card-body p-3 p-lg-4">
 <?php if (empty($daftarPerangkat)): ?>
  <div class="text-center py-5"><i class="bi bi-phone fs-1 text-secondary"></i><h2 class="h6 fw-bold mt-3">Belum ada perangkat terdaftar</h2><p class="text-secondary small mb-0">Aktifkan PWA Home dari perangkat yang ingin digunakan.</p></div>
 <?php else: ?>
  <div class="row g-3">
  <?php foreach($daftarPerangkat as $perangkat): $aktif=empty($perangkat['dicabut_pada']) && strtotime($perangkat['kedaluwarsa_pada'])>time(); ?>
   <div class="col-12 col-lg-6"><div class="border rounded-4 p-3 h-100">
    <div class="d-flex justify-content-between align-items-start gap-2"><div><div class="fw-bold"><i class="bi bi-phone me-2 text-primary"></i><?= esc($perangkat['nama_perangkat'] ?: 'Perangkat PWA') ?> <?php if((int)$perangkat['id']===$perangkatSaatIniId): ?><span class="badge text-bg-info ms-1">Perangkat ini</span><?php endif; ?></div><div class="small text-secondary mt-1"><?= esc($perangkat['agen_pengguna'] ?: 'Informasi browser tidak tersedia') ?></div></div>
     <?php if($aktif): ?><span class="badge text-bg-success">Aktif</span><?php else: ?><span class="badge text-bg-secondary">Tidak aktif</span><?php endif; ?>
    </div>
    <div class="small text-secondary mt-3">Terakhir digunakan: <?= esc($perangkat['terakhir_digunakan_pada'] ?: '-') ?></div>
    <div class="small text-secondary">Kedaluwarsa: <?= esc($perangkat['kedaluwarsa_pada']) ?></div>
    <?php if($aktif): ?><form method="post" action="<?= site_url('home/pwa/perangkat/'.$perangkat['id'].'/cabut') ?>" class="mt-3" data-konfirmasi="Cabut akses perangkat" data-konfirmasi-teks="Perangkat ini tidak dapat lagi membuka ATLAS Home menggunakan PIN. Anda dapat mengaktifkannya kembali melalui akun ATLAS." data-konfirmasi-aksi="Ya, cabut akses">
     <?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-shield-x me-1"></i>Cabut akses perangkat</button></form><?php else: ?><div class="small text-secondary mt-3">Akses perangkat telah dicabut atau kedaluwarsa.</div><?php endif; ?>
   </div></div>
  <?php endforeach; ?>
  </div>
 <?php endif; ?>
 </div></div>
</div>
<?= $this->endSection() ?>
