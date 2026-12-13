<?= $this->extend('atlas/layout') ?>

<?= $this->section('konten') ?>
<div class="rapor-dashboard">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <p class="text-secondary small mb-1">WORKSPACE HOME <span class="mx-1">/</span> PENDIDIKAN</p>
            <h4 class="fw-semibold mb-1">Dashboard Rapor</h4>
            <p class="text-secondary mb-0">Pantau ringkasan dan perkembangan akademik anak dalam satu halaman.</p>
        </div>
        <a href="<?= site_url('home/rapor/kelola') ?>" class="btn btn-primary rounded-3">
            <i class="bi bi-folder2-open me-1"></i> Kelola Data Rapor
        </a>
    </div>

    <div class="alert alert-info border-0 rounded-4 d-flex align-items-start gap-3" role="status">
        <i class="bi bi-info-circle-fill fs-4"></i>
        <div>
            <div class="fw-semibold">Dashboard sedang disiapkan</div>
            <div class="small">Bagian ini akan menampilkan ringkasan data anak, sekolah, riwayat pendidikan, rata-rata nilai ASAS, dan grafik perkembangan nilai setelah modul Kelola Data Rapor selesai diuji.</div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <?php foreach ([
            ['Anak Terdaftar', 'bi-people', 'Menunggu data'],
            ['Sekolah', 'bi-building', 'Menunggu data'],
            ['Riwayat Pendidikan', 'bi-journal-bookmark', 'Menunggu data'],
            ['Rata-rata Nilai ASAS', 'bi-graph-up-arrow', 'Menunggu data'],
        ] as [$label, $ikon, $nilai]): ?>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width:48px;height:48px">
                            <i class="bi <?= esc($ikon) ?> fs-4"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="small text-secondary"><?= esc($label) ?></div>
                            <div class="fw-semibold"><?= esc($nilai) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach ?>
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-8">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-transparent border-0 pt-3 px-3">
                    <div class="fw-semibold">Perkembangan Nilai ASAS</div>
                    <div class="small text-secondary">Grafik akan tersedia setelah data nilai siap.</div>
                </div>
                <div class="card-body d-flex flex-column align-items-center justify-content-center text-center py-5">
                    <i class="bi bi-bar-chart-line text-secondary opacity-50" style="font-size:3rem"></i>
                    <div class="fw-semibold mt-3">Belum ada visualisasi</div>
                    <div class="small text-secondary">Grafik perkembangan nilai per semester akan ditampilkan di area ini.</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-transparent border-0 pt-3 px-3">
                    <div class="fw-semibold">Riwayat Pendidikan Terbaru</div>
                    <div class="small text-secondary">Ringkasan semester terakhir setiap anak.</div>
                </div>
                <div class="card-body d-flex flex-column align-items-center justify-content-center text-center py-5">
                    <i class="bi bi-journal-text text-secondary opacity-50" style="font-size:2.5rem"></i>
                    <div class="fw-semibold mt-3">Data belum tersedia</div>
                    <div class="small text-secondary mb-3">Riwayat pendidikan akan muncul setelah dicatat.</div>
                    <a href="<?= site_url('home/rapor/kelola') ?>" class="btn btn-sm btn-outline-primary rounded-3">Buka Kelola Data Rapor</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
