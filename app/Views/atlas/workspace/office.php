<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<?php
$agenda = $ringkasanAgenda ?? ['hari_ini'=>0,'mendatang'=>0,'selesai'=>0,'total'=>0];
$anggaran = $ringkasanAnggaran ?? ['total_pagu'=>0,'total_realisasi'=>0,'sisa_pagu'=>0,'persentase'=>0,'per_dpa'=>[],'daftar_dpa'=>[]];
$saldo = $ringkasanSaldo ?? ['kategori'=>[],'gabungan'=>0];
$tugas = $ringkasanTugas ?? ['jumlah_tugas'=>0,'jumlah_rincian'=>0,'selesai'=>0,'dalam_proses'=>0,'ditunda'=>0,'terlambat'=>0,'persentase_selesai'=>0];
$rupiah = static fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
$angka = static fn($n) => number_format((int) $n, 0, ',', '.');
$persen = static fn($n) => number_format((float) $n, 1, ',', '.') . '%';
$donut = static function (array $bagian, int $total, string $tengah): string {
    $warna = ['#0d9488', '#2878ed', '#18b77a', '#e8a23a'];
    $keliling = 2 * M_PI * 42;
    $offset = 0;
    $lingkaran = '';
    foreach (array_values($bagian) as $i => $nilai) {
        $nilai = max(0, (int) $nilai);
        if ($total < 1 || $nilai < 1) continue;
        $panjang = ($nilai / $total) * $keliling;
        $lingkaran .= '<circle cx="50" cy="50" r="42" fill="none" stroke="' . $warna[$i % count($warna)] . '" stroke-width="11" stroke-dasharray="' . $panjang . ' ' . ($keliling - $panjang) . '" stroke-dashoffset="' . (-$offset) . '" transform="rotate(-90 50 50)"/>';
        $offset += $panjang;
    }
    return '<svg viewBox="0 0 100 100" role="img" aria-label="Diagram donat"><circle cx="50" cy="50" r="42" fill="none" stroke="#e9eff7" stroke-width="11"/>' . $lingkaran . '<text x="50" y="47" text-anchor="middle" font-size="19" font-weight="800" fill="currentColor">' . $total . '</text><text x="50" y="61" text-anchor="middle" font-size="7" fill="#718096">' . esc($tengah) . '</text></svg>';
};
?>
<link rel="stylesheet" href="<?= base_url('assets/css/dashboard-office.css') ?>?v=1.1.0">

<div class="office-dashboard">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
        <div><div class="small text-uppercase fw-bold text-primary mb-1">OFFICE WORKSPACE</div><h1 class="h3 fw-bold mb-1">Ringkasan Pekerjaan</h1><p class="od-muted mb-0">Pantau agenda, tugas, realisasi anggaran, dan saldo dalam satu halaman.</p></div>
        <span class="badge rounded-pill text-bg-light border px-3 py-2"><i class="bi bi-calendar3 me-1"></i> Tahun <?= esc($tahunAnggaran ?? date('Y')) ?></span>
    </div>

    <!-- SECTION 1: ANALISIS -->
    <div class="row g-3 mb-3">
        <div class="col-12 col-xl-6">
            <section class="od-panel p-4 od-chart-panel">
                <div class="od-panel-head"><span class="od-head-icon"><i class="bi bi-calendar2-week"></i></span><h2 class="od-panel-title">Ringkasan Agenda</h2></div>
                <?php if ($punyaAksesAgenda): ?>
                <?php $totalAgenda = (int) $agenda['hari_ini'] + (int) $agenda['mendatang'] + (int) $agenda['selesai']; ?>
                <div class="od-donut-wrap"><div class="od-donut od-donut-large"><?= $donut([(int)$agenda['hari_ini'],(int)$agenda['mendatang'],(int)$agenda['selesai']],$totalAgenda,'Agenda') ?></div>
                    <div class="od-legend">
                        <?php foreach ([['Hari ini',$agenda['hari_ini'],'#0d9488'],['Akan datang',$agenda['mendatang'],'#2878ed'],['Selesai',$agenda['selesai'],'#18b77a']] as $item): ?>
                        <div class="od-legend-row"><span class="od-legend-name"><i class="od-dot" style="background:<?= $item[2] ?>"></i><?= esc($item[0]) ?></span><span class="od-legend-value"><?= $angka($item[1]) ?></span></div>
                        <?php endforeach ?>
                    </div>
                </div>
                <?php else: ?><div class="od-empty">Tidak memiliki akses modul Agenda.</div><?php endif ?>
            </section>
        </div>
        <div class="col-12 col-xl-6">
            <section class="od-panel p-4 od-chart-panel">
                <div class="od-panel-head"><span class="od-head-icon"><i class="bi bi-list-check"></i></span><h2 class="od-panel-title">Ringkasan Tugas</h2></div>
                <?php if ($punyaAksesTugas): ?>
                <?php $totalTugas = (int)$tugas['jumlah_rincian']; ?>
                <div class="od-donut-wrap"><div class="od-donut od-donut-large"><?= $donut([(int)$tugas['dalam_proses'],(int)$tugas['selesai']],$totalTugas,'Tugas') ?></div>
                    <div class="od-legend">
                        <div class="od-legend-row"><span class="od-legend-name"><i class="od-dot" style="background:#2878ed"></i>Dalam proses</span><span class="od-legend-value"><?= $angka($tugas['dalam_proses']) ?></span></div>
                        <div class="od-legend-row"><span class="od-legend-name"><i class="od-dot" style="background:#18b77a"></i>Selesai</span><span class="od-legend-value"><?= $angka($tugas['selesai']) ?></span></div>
                    </div>
                </div>
                <?php else: ?><div class="od-empty">Tidak memiliki akses modul Tugas.</div><?php endif ?>
            </section>
        </div>
        <div class="col-12 col-xl-6">
            <section class="od-panel p-3 h-100">
                <div class="od-panel-head justify-content-between"><div class="d-flex align-items-center gap-2"><span class="od-head-icon"><i class="bi bi-wallet2"></i></span><h2 class="od-panel-title">Realisasi Anggaran — Total Pagu</h2></div><span class="badge rounded-pill text-bg-primary-subtle text-primary-emphasis"><?= $persen($anggaran['persentase']) ?></span></div>
                <?php if ($punyaAksesRealisasi): ?>
                <div class="od-budget-main">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-3"><div><div class="od-muted small">Capaian realisasi seluruh DPA</div><div class="od-budget-percent"><?= $persen($anggaran['persentase']) ?></div></div><i class="bi bi-graph-up-arrow text-primary fs-1"></i></div>
                    <div class="od-progress mb-3"><span style="width:<?= min(100,max(0,(float)$anggaran['persentase'])) ?>%"></span></div>
                    <div class="row g-2">
                        <div class="col-4"><div class="od-metric"><div class="od-metric-label">Total Pagu</div><div class="od-metric-value"><?= $rupiah($anggaran['total_pagu']) ?></div></div></div>
                        <div class="col-4"><div class="od-metric"><div class="od-metric-label">Realisasi</div><div class="od-metric-value text-primary"><?= $rupiah($anggaran['total_realisasi']) ?></div></div></div>
                        <div class="col-4"><div class="od-metric"><div class="od-metric-label">Sisa Pagu</div><div class="od-metric-value"><?= $rupiah($anggaran['sisa_pagu']) ?></div></div></div>
                    </div>
                </div>
                <?php else: ?><div class="od-empty">Tidak memiliki akses modul Realisasi Keuangan.</div><?php endif ?>
            </section>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12"><section class="od-panel p-3">
            <div class="od-panel-head"><span class="od-head-icon"><i class="bi bi-bar-chart-line"></i></span><h2 class="od-panel-title">Realisasi Anggaran per DPA</h2></div>
            <?php if ($punyaAksesRealisasi): ?>
                <?php if (empty($anggaran['daftar_dpa'])): ?><div class="od-empty">Belum ada dokumen DPA aktif untuk tahun anggaran ini.</div>
                <?php else: foreach ($anggaran['daftar_dpa'] as $item): ?>
                    <article class="od-dpa-card">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2"><div class="od-dpa-name"><?= esc($item['nomor_dpa']) ?><div class="small od-muted fw-normal">Versi <?= esc(ucwords(strtolower($item['jenis_versi']))) ?> · <?= esc($item['tahun_anggaran']) ?></div></div><strong class="text-primary"><?= $persen($item['persentase']) ?></strong></div>
                        <div class="row g-2 mb-2"><div class="col-4"><div class="od-metric"><div class="od-metric-label">Total Pagu</div><div class="od-metric-value"><?= $rupiah($item['pagu']) ?></div></div></div><div class="col-4"><div class="od-metric"><div class="od-metric-label">Realisasi</div><div class="od-metric-value text-primary"><?= $rupiah($item['realisasi']) ?></div></div></div><div class="col-4"><div class="od-metric"><div class="od-metric-label">Sisa Pagu</div><div class="od-metric-value"><?= $rupiah($item['sisa']) ?></div></div></div></div>
                        <div class="od-progress"><span style="width:<?= min(100,max(0,(float)$item['persentase'])) ?>%"></span></div>
                    </article>
                <?php endforeach; endif ?>
            <?php else: ?><div class="od-empty">Tidak memiliki akses modul Realisasi Keuangan.</div><?php endif ?>
        </section></div>
    </div>

    <!-- SECTION 2: INFOBOX AGENDA -->
    <section class="od-info-section mb-4">
        <div class="od-section-label"><i class="bi bi-calendar2-check"></i> Agenda</div>
        <div class="row g-3">
            <?php foreach ([['hari-ini','Agenda Hari Ini',$agenda['hari_ini'],'bi-calendar-event','od-teal','Agenda pada tanggal hari ini'],['mendatang','Agenda 5 Hari Kerja',$agenda['mendatang'],'bi-calendar-week','od-blue','Tidak termasuk Sabtu, Minggu, dan hari libur'],['selesai','Agenda Selesai',$agenda['selesai'],'bi-calendar-check','od-green','Agenda yang telah ditandai selesai']] as $item): ?>
            <div class="col-12 col-md-4">
                <button type="button" class="od-infobox <?= $item[4] ?> text-start" data-agenda-jenis="<?= esc($item[0]) ?>" <?= !$punyaAksesAgenda ? 'disabled' : '' ?>>
                    <span class="od-info-icon"><i class="bi <?= esc($item[3]) ?>"></i></span>
                    <span class="flex-grow-1"><span class="od-info-label d-block"><?= esc($item[1]) ?></span><span class="od-info-value d-block"><?= $angka($item[2]) ?></span><span class="od-info-note"><?= esc($item[5]) ?></span></span>
                    <i class="bi bi-arrow-up-right-circle od-info-arrow"></i>
                </button>
            </div>
            <?php endforeach ?>
        </div>
    </section>

    <!-- SECTION 3: INFOBOX TUGAS -->
    <section class="od-info-section mb-4">
        <div class="od-section-label"><i class="bi bi-kanban"></i> Tugas</div>
        <?php if ($punyaAksesTugas): ?>
        <div class="row g-3 mb-3">
            <?php foreach ([['aktif','Tugas Aktif',$tugas['jumlah_tugas'],'bi-folder2-open','od-blue','Tugas utama'],['proses','Dalam Proses',$tugas['dalam_proses'],'bi-arrow-repeat','od-orange','Rincian pekerjaan'],['selesai','Selesai',$tugas['selesai'],'bi-check2-circle','od-green','Rincian pekerjaan'],['terlambat','Terlambat',$tugas['terlambat'],'bi-exclamation-triangle','od-red','Melewati tenggat']] as $item): ?>
            <div class="col-6 col-xl-3"><button type="button" class="od-infobox <?= $item[4] ?> text-start" data-tugas-jenis="<?= esc($item[0]) ?>"><span class="od-info-icon"><i class="bi <?= $item[3] ?>"></i></span><span class="flex-grow-1"><span class="od-info-label d-block"><?= esc($item[1]) ?></span><span class="od-info-value d-block"><?= $angka($item[2]) ?></span><span class="od-info-note"><?= esc($item[5]) ?></span></span><i class="bi bi-arrow-up-right-circle od-info-arrow"></i></button></div>
            <?php endforeach ?>
        </div>
        <div class="row g-3">
            <div class="col-12 col-lg-5"><div class="od-panel p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2"><h3 class="od-panel-title">Penyelesaian Pekerjaan</h3><strong class="text-primary"><?= $persen($tugas['persentase_selesai']) ?></strong></div>
                <div class="od-progress"><span style="width:<?= min(100,max(0,(float)$tugas['persentase_selesai'])) ?>%"></span></div>
                <div class="d-flex justify-content-between small od-muted mt-2"><span><?= $angka($tugas['selesai']) ?> selesai</span><span><?= $angka($tugas['jumlah_rincian']) ?> rincian aktif</span></div>
                <div class="d-flex flex-wrap gap-3 small mt-3"><span><i class="bi bi-pause-circle text-warning me-1"></i><?= $angka($tugas['ditunda']) ?> ditunda</span><span><i class="bi bi-list-check me-1"></i><?= $angka($tugas['jumlah_rincian']) ?> total rincian</span></div>
            </div></div>
            <div class="col-12 col-lg-7"><div class="od-panel p-3 h-100">
                <div class="d-flex justify-content-between align-items-center"><div><h3 class="od-panel-title">Mendekati Tenggat</h3><div class="small od-muted">Pekerjaan dengan tenggat 7 hari ke depan</div></div><i class="bi bi-calendar-week fs-4 text-primary"></i></div>
                <?php if (empty($tugasTenggat)): ?><div class="od-empty">Tidak ada pekerjaan yang mendekati tenggat.</div>
                <?php else: ?><div class="od-modal-list"><?php foreach ($tugasTenggat as $item): ?><div class="od-agenda-item d-flex justify-content-between gap-2"><div class="min-w-0"><div class="fw-semibold text-truncate"><?= esc($item['nama_item']) ?></div><div class="small od-muted text-truncate"><?= esc($item['judul_tugas']) ?></div></div><div class="small fw-semibold text-nowrap"><?= esc(date('d/m/Y',strtotime($item['tenggat_waktu']))) ?></div></div><?php endforeach ?></div><?php endif ?>
            </div></div>
        </div>
        <?php else: ?><div class="od-panel od-empty">Tidak memiliki akses modul Tugas.</div><?php endif ?>
    </section>

    <!-- SECTION 4: INFOBOX SALDO -->
    <section class="od-info-section mb-2">
        <div class="od-section-label"><i class="bi bi-wallet2"></i> Ringkasan Saldo</div>
        <?php if ($punyaAksesSaving): ?>
        <div class="row g-3">
            <?php foreach ($saldo['kategori'] as $item): ?><div class="col-12 col-md-6 col-xl-4"><div class="od-saldo-card"><div class="d-flex align-items-center gap-3"><span class="od-saldo-icon"><i class="bi bi-wallet2"></i></span><div class="min-w-0"><div class="od-saldo-name"><?= esc($item['nama_kategori']) ?></div><div class="od-saldo-value"><?= $rupiah($item['saldo']) ?></div><div class="od-info-note">Saldo kategori</div></div></div></div></div><?php endforeach ?>
            <div class="col-12 col-md-6 col-xl-4"><div class="od-saldo-card od-saldo-total"><div class="d-flex align-items-center gap-3"><span class="od-saldo-icon"><i class="bi bi-bank"></i></span><div class="min-w-0"><div class="od-saldo-name">Saldo Gabungan</div><div class="od-saldo-value text-success"><?= $rupiah($saldo['gabungan']) ?></div><div class="od-info-note">Seluruh kategori aktif</div></div></div></div></div>
        </div>
        <?php else: ?><div class="od-panel od-empty">Tidak memiliki akses modul Saving.</div><?php endif ?>
    </section>
</div>

<div class="modal fade" id="modalAgendaDashboard" data-url="<?= site_url("office/dashboard/agenda") ?>" tabindex="-1" aria-labelledby="judulModalAgendaDashboard" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content border-0 rounded-4 shadow">
        <div class="modal-header border-0"><div><div class="small text-uppercase fw-bold text-primary">Ringkasan Agenda</div><h2 class="modal-title fs-5 fw-bold" id="judulModalAgendaDashboard">Daftar Agenda</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body pt-0"><div id="isiDaftarAgendaDashboard" class="od-modal-list"><div class="od-empty"><span class="spinner-border spinner-border-sm me-2"></span>Memuat agenda...</div></div></div>
    </div></div>
</div>

<div class="modal fade" id="modalTugasDashboard" data-url="<?= site_url('office/dashboard/tugas') ?>" tabindex="-1" aria-labelledby="judulModalTugasDashboard" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content border-0 rounded-4 shadow"><div class="modal-header border-0"><div><div class="small text-uppercase fw-bold text-primary">Ringkasan Tugas</div><h2 class="modal-title fs-5 fw-bold" id="judulModalTugasDashboard">Daftar Tugas</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div><div class="modal-body pt-0"><div id="isiDaftarTugasDashboard" class="od-modal-list"><div class="od-empty">Memuat tugas...</div></div></div></div></div></div>
<script src="<?= base_url('assets/js/dashboard-office.js') ?>?v=1.1.0" defer></script>
<?= $this->endSection() ?>
