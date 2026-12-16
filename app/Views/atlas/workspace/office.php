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
$donut = static function (array $bagian, int $total, string $tengah, array $label = []): string {
    $warna = ['#0d9488', '#2878ed', '#18b77a', '#e8a23a'];
    $label = $label ?: ['Hari ini', 'Akan datang', 'Selesai', 'Lainnya'];
    $keliling = 2 * M_PI * 42;
    $offset = 0;
    $lingkaran = '';
    foreach (array_values($bagian) as $i => $nilai) {
        $nilai = max(0, (int) $nilai);
        if ($total < 1 || $nilai < 1) continue;
        $panjang = ($nilai / $total) * $keliling;
        $warnaBagian = $warna[$i % count($warna)];
        $tooltip = esc($label[$i] ?? ('Bagian ' . ($i + 1))) . ': ' . number_format($nilai, 0, ',', '.') . ' (' . number_format(($nilai / $total) * 100, 1, ',', '.') . '%)';
        $lingkaran .= '<circle class="od-donut-segment-shadow" cx="50" cy="53" r="42" fill="none" stroke="' . $warnaBagian . '" stroke-width="12" stroke-dasharray="' . $panjang . ' ' . ($keliling - $panjang) . '" stroke-dashoffset="' . (-$offset) . '" transform="rotate(-90 50 50)"/>'
            . '<circle class="od-donut-segment" cx="50" cy="50" r="42" fill="none" stroke="' . $warnaBagian . '" stroke-width="11" stroke-linecap="round" stroke-dasharray="' . $panjang . ' ' . ($keliling - $panjang) . '" stroke-dashoffset="' . (-$offset) . '" transform="rotate(-90 50 50)"><title>' . $tooltip . '</title></circle>';
        $offset += $panjang;
    }
    return '<svg class="od-donut-svg" viewBox="0 0 100 100" role="img" aria-label="Diagram donat ' . esc($tengah) . ', total ' . $total . '"><circle cx="50" cy="53" r="42" fill="none" stroke="#cbd8e8" stroke-width="12" opacity=".72"/><circle cx="50" cy="50" r="42" fill="none" stroke="#e9eff7" stroke-width="11"/>' . $lingkaran . '<text x="50" y="47" text-anchor="middle" font-size="19" font-weight="800" fill="currentColor">' . $total . '</text><text x="50" y="61" text-anchor="middle" font-size="7" fill="#718096">' . esc($tengah) . '</text></svg>';
};

$donutAnggaran3d = static function (float $realisasi, float $pagu, callable $rupiah, callable $persen): string {
    $rasio = $pagu > 0 ? max(0, min(100, ($realisasi / $pagu) * 100)) : 0;
    $keliling = 2 * M_PI * 39;
    $terpakai = $keliling * ($rasio / 100);
    $sisa = $keliling - $terpakai;
    $nilaiRealisasi = esc($rupiah($realisasi));
    $nilaiSisa = esc($rupiah(max(0, $pagu - $realisasi)));
    $labelPersen = esc($persen($rasio));
    return '<div class="od-budget-chart" role="img" aria-label="Realisasi ' . $labelPersen . ' dari total pagu">'
        . '<svg viewBox="0 0 120 120" class="od-budget-donut" aria-hidden="true">'
        . '<defs><linearGradient id="odDonutBlue" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#58b9ff"/><stop offset="100%" stop-color="#1760d5"/></linearGradient><linearGradient id="odDonutTeal" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#52e0d0"/><stop offset="100%" stop-color="#0c9f9c"/></linearGradient></defs>'
        . '<circle cx="60" cy="64" r="39" fill="none" stroke="#d7e3f2" stroke-width="13" opacity=".9"/>'
        . '<circle cx="60" cy="60" r="39" fill="none" stroke="#a8b9d0" stroke-width="13" stroke-dasharray="' . $keliling . ' 0" transform="rotate(-90 60 60)" opacity=".22"/>'
        . '<circle cx="60" cy="64" r="39" fill="none" stroke="#0a827f" stroke-width="13" stroke-dasharray="' . $terpakai . ' ' . $sisa . '" stroke-dashoffset="0" transform="rotate(-90 60 64)" opacity=".55"/>'
        . '<circle cx="60" cy="60" r="39" fill="none" stroke="url(#odDonutBlue)" stroke-width="13" stroke-dasharray="' . $sisa . ' ' . $terpakai . '" stroke-dashoffset="-' . $terpakai . '" transform="rotate(-90 60 60)" opacity=".98"><title>Sisa pagu: ' . $nilaiSisa . '</title></circle>'
        . '<circle cx="60" cy="60" r="39" fill="none" stroke="url(#odDonutTeal)" stroke-width="13" stroke-dasharray="' . $terpakai . ' ' . $sisa . '" transform="rotate(-90 60 60)"><title>Realisasi: ' . $nilaiRealisasi . '</title></circle>'
        . '<circle cx="60" cy="60" r="29" fill="#fff"/>'
        . '<text x="60" y="57" text-anchor="middle" font-size="15" font-weight="850" fill="#17345c">' . $labelPersen . '</text>'
        . '<text x="60" y="69" text-anchor="middle" font-size="6.5" fill="#718198">TERSERAP</text>'
        . '</svg></div>';
};
?>
<link rel="stylesheet" href="<?= base_url('assets/css/dashboard-office.css') ?>?v=1.2.0">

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
                <div class="od-donut-wrap"><div class="od-donut od-donut-large"><?= $donut([(int)$agenda['hari_ini'],(int)$agenda['mendatang'],(int)$agenda['selesai']],$totalAgenda,'Agenda',['Hari ini','Akan datang','Selesai']) ?></div>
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
                <div class="od-donut-wrap"><div class="od-donut od-donut-large"><?= $donut([(int)$tugas['dalam_proses'],(int)$tugas['selesai']],$totalTugas,'Tugas',['Dalam proses','Selesai']) ?></div>
                    <div class="od-legend">
                        <div class="od-legend-row"><span class="od-legend-name"><i class="od-dot" style="background:#2878ed"></i>Dalam proses</span><span class="od-legend-value"><?= $angka($tugas['dalam_proses']) ?></span></div>
                        <div class="od-legend-row"><span class="od-legend-name"><i class="od-dot" style="background:#18b77a"></i>Selesai</span><span class="od-legend-value"><?= $angka($tugas['selesai']) ?></span></div>
                    </div>
                </div>
                <?php else: ?><div class="od-empty">Tidak memiliki akses modul Tugas.</div><?php endif ?>
            </section>
        </div>

        <div class="col-12 col-xl-6">
            <section class="od-panel p-3 od-visual-chart h-100">
                <div class="od-panel-head justify-content-between">
                    <div class="d-flex align-items-center gap-2"><span class="od-head-icon"><i class="bi bi-wallet2"></i></span><h2 class="od-panel-title">Realisasi Anggaran — Total Pagu</h2></div>
                    <span class="badge rounded-pill text-bg-primary-subtle text-primary-emphasis"><?= $persen($anggaran['persentase']) ?></span>
                </div>
                <?php if ($punyaAksesRealisasi): ?>
                <div class="od-total-chart-body">
                    <div class="od-total-chart-visual"><?= $donutAnggaran3d((float)$anggaran['total_realisasi'],(float)$anggaran['total_pagu'],$rupiah,$persen) ?></div>
                    <div class="od-total-chart-data">
                        <div class="od-chart-kicker">Capaian realisasi seluruh DPA</div>
                        <div class="od-budget-percent"><?= $persen($anggaran['persentase']) ?></div>
                        <div class="od-chart-legend">
                            <div class="od-chart-legend-item"><i class="od-chart-dot od-dot-realisasi"></i><span>Realisasi</span><strong><?= $rupiah($anggaran['total_realisasi']) ?></strong></div>
                            <div class="od-chart-legend-item"><i class="od-chart-dot od-dot-sisa"></i><span>Sisa pagu</span><strong><?= $rupiah(max(0,(float)$anggaran['sisa_pagu'])) ?></strong></div>
                            <div class="od-chart-total"><span>Total pagu</span><strong><?= $rupiah($anggaran['total_pagu']) ?></strong></div>
                        </div>
                    </div>
                </div>
                <?php else: ?><div class="od-empty">Tidak memiliki akses modul Realisasi Keuangan.</div><?php endif ?>
            </section>
        </div>
        <div class="col-12 col-xl-6">
            <section class="od-panel p-3 od-visual-chart h-100">
                <div class="od-panel-head"><span class="od-head-icon"><i class="bi bi-bar-chart-line"></i></span><h2 class="od-panel-title">Realisasi Anggaran per DPA</h2></div>
                <?php if ($punyaAksesRealisasi): ?>
                    <?php if (empty($anggaran['daftar_dpa'])): ?>
                        <div class="od-empty od-chart-empty">Belum ada dokumen DPA aktif untuk tahun anggaran ini.</div>
                    <?php else: ?>
                        <div class="od-dpa-chart-list">
                            <?php foreach ($anggaran['daftar_dpa'] as $index => $item): ?>
                                <?php $rasioDpa = (float)$item['pagu'] > 0 ? max(0,min(100,((float)$item['realisasi']/(float)$item['pagu'])*100)) : 0; ?>
                                <div class="od-dpa-chart-item" title="<?= esc($item['nomor_dpa'] . ' | Pagu: ' . $rupiah($item['pagu']) . ' | Realisasi: ' . $rupiah($item['realisasi']) . ' | Sisa: ' . $rupiah($item['sisa'])) ?>">
                                    <div class="od-dpa-chart-heading"><div class="min-w-0"><strong><?= esc($item['nomor_dpa']) ?></strong><span> <?= esc(ucwords(strtolower($item['jenis_versi']))) ?> · <?= esc($item['tahun_anggaran']) ?></span></div><strong class="od-dpa-chart-percent"><?= $persen($rasioDpa) ?></strong></div>
                                    <div class="od-dpa-chart-track"><span style="width:<?= $rasioDpa ?>%"></span></div>
                                    <div class="od-dpa-chart-values"><span>Realisasi <b><?= $rupiah($item['realisasi']) ?></b></span><span>Pagu <b><?= $rupiah($item['pagu']) ?></b></span></div>
                                </div>
                            <?php endforeach ?>
                        </div>
                        <div class="od-dpa-chart-foot"><span><i class="od-chart-dot od-dot-realisasi"></i> Realisasi</span><span><i class="od-chart-dot od-dot-sisa"></i> Sisa pagu</span></div>
                    <?php endif ?>
                <?php else: ?><div class="od-empty">Tidak memiliki akses modul Realisasi Keuangan.</div><?php endif ?>
            </section>
        </div>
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
