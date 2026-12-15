<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<?php
$agenda = $ringkasanAgenda ?? ['hari_ini'=>0,'mendatang'=>0,'selesai'=>0,'total'=>0];
$anggaran = $ringkasanAnggaran ?? ['total_pagu'=>0,'total_realisasi'=>0,'sisa_pagu'=>0,'persentase'=>0,'per_dpa'=>[]];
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
<style>
.office-dashboard{--od-ink:#142641;--od-muted:#718198;--od-line:#e5edf6;--od-blue:#2878ed;--od-cyan:#12b8c4;--od-green:#16a878;--od-orange:#e8a23a;--od-red:#e34b64;color:var(--od-ink)}
.office-dashboard .od-panel{height:100%;border:1px solid rgba(255,255,255,.9);border-radius:1.15rem;background:linear-gradient(145deg,#fff 0%,#f8fbff 100%);box-shadow:0 9px 25px rgba(28,61,103,.065);overflow:hidden}
.office-dashboard .od-panel-head{display:flex;align-items:center;gap:.7rem;margin-bottom:1rem}
.office-dashboard .od-head-icon{display:grid;place-items:center;width:38px;height:38px;border-radius:12px;background:#eaf3ff;color:var(--od-blue);font-size:1.15rem}
.office-dashboard .od-panel-title{font-size:1rem;font-weight:800;margin:0}
.office-dashboard .od-muted{color:var(--od-muted)}
.office-dashboard .od-donut-wrap{display:flex;align-items:center;gap:1rem;min-height:140px}
.office-dashboard .od-donut{width:132px;max-width:42%;flex:0 0 132px;color:var(--od-ink)}
.office-dashboard .od-legend{flex:1;min-width:0;display:grid;gap:.7rem}
.office-dashboard .od-legend-row{display:flex;align-items:center;justify-content:space-between;gap:.6rem;font-size:.84rem}
.office-dashboard .od-legend-name{display:flex;align-items:center;gap:.45rem;min-width:0}
.office-dashboard .od-dot{width:9px;height:9px;border-radius:50%;flex:0 0 9px}
.office-dashboard .od-legend-value{font-weight:800;font-variant-numeric:tabular-nums}
.office-dashboard .od-budget-main{padding:1.2rem;border-radius:1rem;background:linear-gradient(115deg,#edf5ff,#f4fbff);border:1px solid #e0edfc}
.office-dashboard .od-budget-percent{font-size:1.65rem;font-weight:850;color:var(--od-blue);letter-spacing:-.04em}
.office-dashboard .od-metric{padding:.2rem .75rem;border-left:1px solid #dce7f4;min-width:0}
.office-dashboard .od-metric:first-child{border-left:0;padding-left:0}
.office-dashboard .od-metric-label{font-size:.75rem;color:var(--od-muted)}
.office-dashboard .od-metric-value{font-size:.98rem;font-weight:800;white-space:nowrap}
.office-dashboard .od-progress{height:11px;border-radius:99px;background:#dce7f5;overflow:hidden}
.office-dashboard .od-progress>span{display:block;height:100%;border-radius:inherit;background:linear-gradient(90deg,#2563eb,#17b8c4)}
.office-dashboard .od-dpa-row{display:grid;grid-template-columns:minmax(110px,1.1fr) minmax(90px,1fr) minmax(90px,1fr) minmax(120px,1fr);gap:.75rem;align-items:center;padding:.85rem 0;border-bottom:1px solid var(--od-line);font-size:.82rem}
.office-dashboard .od-dpa-row:last-child{border-bottom:0}
.office-dashboard .od-dpa-name{font-weight:750}
.office-dashboard .od-dpa-bar{height:7px;border-radius:99px;background:#e6edf6;overflow:hidden;margin-top:.35rem}
.office-dashboard .od-dpa-bar span{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#16a878,#39c79a)}
.office-dashboard .od-infobox{position:relative;display:flex;align-items:center;gap:.9rem;width:100%;min-height:112px;padding:1rem 1.15rem;border:1px solid var(--od-border);border-radius:1.1rem;background:linear-gradient(130deg,var(--od-bg),#fff);box-shadow:0 8px 22px rgba(28,61,103,.055);transition:transform .2s ease,box-shadow .2s ease,border-color .2s ease;text-align:left;color:var(--od-ink)}
.office-dashboard button.od-infobox{cursor:pointer}
.office-dashboard button.od-infobox:hover{transform:translateY(-3px);box-shadow:0 14px 27px rgba(28,61,103,.11);border-color:var(--od-accent)}
.office-dashboard .od-info-icon{display:grid;place-items:center;width:58px;height:58px;flex:0 0 58px;border-radius:18px;background:var(--od-icon-bg);color:var(--od-accent);font-size:1.65rem}
.office-dashboard .od-info-label{font-size:.82rem;color:var(--od-muted);font-weight:650}
.office-dashboard .od-info-value{font-size:1.9rem;line-height:1.15;font-weight:850;letter-spacing:-.045em;font-variant-numeric:tabular-nums}
.office-dashboard .od-info-note{font-size:.72rem;color:var(--od-muted)}
.office-dashboard .od-info-arrow{margin-left:auto;color:var(--od-accent);font-size:1.1rem;opacity:.85}
.office-dashboard .od-teal{--od-accent:#0d999b;--od-border:#c8eeee;--od-bg:#effcfc;--od-icon-bg:#d8f5f3}
.office-dashboard .od-blue{--od-accent:#2878ed;--od-border:#d3e4ff;--od-bg:#f1f7ff;--od-icon-bg:#dfedff}
.office-dashboard .od-green{--od-accent:#149c70;--od-border:#ccefe1;--od-bg:#effbf5;--od-icon-bg:#d9f6e8}
.office-dashboard .od-orange{--od-accent:#d98a24;--od-border:#f5e3c4;--od-bg:#fff9ed;--od-icon-bg:#fff0d6}
.office-dashboard .od-red{--od-accent:#dc4560;--od-border:#f6d5dc;--od-bg:#fff3f5;--od-icon-bg:#ffe1e7}
.office-dashboard .od-purple{--od-accent:#805ad5;--od-border:#e5dcfb;--od-bg:#f8f5ff;--od-icon-bg:#ece4ff}
.office-dashboard .od-section-label{display:flex;align-items:center;gap:.65rem;margin-bottom:.85rem;font-weight:850;font-size:1rem}
.office-dashboard .od-section-label i{font-size:1.15rem;color:var(--od-blue)}
.office-dashboard .od-saldo-card{height:100%;padding:1rem;border:1px solid #dceaf5;border-radius:1rem;background:linear-gradient(140deg,#fff,#f5fbff)}
.office-dashboard .od-saldo-card.od-saldo-total{background:linear-gradient(135deg,#e6fbfa,#f1fcff);border-color:#9ee2df}
.office-dashboard .od-saldo-icon{display:grid;place-items:center;width:42px;height:42px;border-radius:13px;background:#e0f6f7;color:#138d9a;font-size:1.2rem}
.office-dashboard .od-saldo-name{font-size:.8rem;color:var(--od-muted)}
.office-dashboard .od-saldo-value{font-size:1.2rem;font-weight:850;letter-spacing:-.025em;overflow-wrap:anywhere}
.office-dashboard .od-empty{padding:1.3rem;text-align:center;color:var(--od-muted);font-size:.86rem}
.office-dashboard .od-modal-list{max-height:55vh;overflow:auto}
.office-dashboard .od-agenda-item{padding:.8rem .2rem;border-bottom:1px solid var(--od-line)}
.office-dashboard .od-agenda-item:last-child{border-bottom:0}
@media(max-width:991.98px){.office-dashboard .od-donut{width:112px;flex-basis:112px}.office-dashboard .od-dpa-row{grid-template-columns:1fr 1fr}.office-dashboard .od-dpa-row .od-dpa-progress{grid-column:1/-1}}
@media(max-width:575.98px){.office-dashboard .od-donut-wrap{gap:.5rem}.office-dashboard .od-donut{width:104px;flex-basis:104px}.office-dashboard .od-infobox{min-height:96px;padding:.8rem}.office-dashboard .od-info-icon{width:46px;height:46px;flex-basis:46px;font-size:1.3rem;border-radius:14px}.office-dashboard .od-info-value{font-size:1.55rem}.office-dashboard .od-dpa-row{gap:.45rem;font-size:.75rem}}
@media(prefers-reduced-motion:reduce){.office-dashboard .od-infobox{transition:none}}
</style>

<div class="office-dashboard">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
        <div><div class="small text-uppercase fw-bold text-primary mb-1">OFFICE WORKSPACE</div><h1 class="h3 fw-bold mb-1">Ringkasan Pekerjaan</h1><p class="od-muted mb-0">Pantau agenda, tugas, realisasi anggaran, dan saldo dalam satu halaman.</p></div>
        <span class="badge rounded-pill text-bg-light border px-3 py-2"><i class="bi bi-calendar3 me-1"></i> Tahun <?= esc($tahunAnggaran ?? date('Y')) ?></span>
    </div>

    <!-- SECTION 1: ANALISIS -->
    <div class="row g-3 mb-3">
        <div class="col-12 col-xl-3">
            <section class="od-panel p-3">
                <div class="od-panel-head"><span class="od-head-icon"><i class="bi bi-calendar2-week"></i></span><h2 class="od-panel-title">Ringkasan Agenda</h2></div>
                <?php if ($punyaAksesAgenda): ?>
                <?php $totalAgenda = (int) $agenda['hari_ini'] + (int) $agenda['mendatang'] + (int) $agenda['selesai']; ?>
                <div class="od-donut-wrap"><div class="od-donut"><?= $donut([(int)$agenda['hari_ini'],(int)$agenda['mendatang'],(int)$agenda['selesai']],$totalAgenda,'Agenda') ?></div>
                    <div class="od-legend">
                        <?php foreach ([['Hari ini',$agenda['hari_ini'],'#0d9488'],['Akan datang',$agenda['mendatang'],'#2878ed'],['Selesai',$agenda['selesai'],'#18b77a']] as $item): ?>
                        <div class="od-legend-row"><span class="od-legend-name"><i class="od-dot" style="background:<?= $item[2] ?>"></i><?= esc($item[0]) ?></span><span class="od-legend-value"><?= $angka($item[1]) ?></span></div>
                        <?php endforeach ?>
                    </div>
                </div>
                <?php else: ?><div class="od-empty">Tidak memiliki akses modul Agenda.</div><?php endif ?>
            </section>
        </div>
        <div class="col-12 col-xl-3">
            <section class="od-panel p-3">
                <div class="od-panel-head"><span class="od-head-icon"><i class="bi bi-list-check"></i></span><h2 class="od-panel-title">Ringkasan Tugas</h2></div>
                <?php if ($punyaAksesTugas): ?>
                <?php $totalTugas = (int)$tugas['dalam_proses'] + (int)$tugas['selesai']; ?>
                <div class="od-donut-wrap"><div class="od-donut"><?= $donut([(int)$tugas['dalam_proses'],(int)$tugas['selesai']],$totalTugas,'Tugas') ?></div>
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
        <div class="col-12">
            <section class="od-panel p-3">
                <div class="od-panel-head"><span class="od-head-icon"><i class="bi bi-bar-chart-line"></i></span><h2 class="od-panel-title">Realisasi Anggaran per DPA</h2><span class="small od-muted ms-auto">Murni · Pergeseran · Perubahan</span></div>
                <?php if ($punyaAksesRealisasi): ?>
                <div class="od-dpa-row fw-bold text-secondary border-bottom"><div>Jenis DPA</div><div>Total Pagu</div><div>Realisasi</div><div>Capaian</div></div>
                <?php foreach ($anggaran['per_dpa'] as $item): ?>
                <div class="od-dpa-row">
                    <div class="od-dpa-name"><?= esc(ucwords(strtolower($item['jenis']))) ?><div class="small od-muted fw-normal"><?= $angka($item['jumlah_dpa']) ?> dokumen</div></div>
                    <div><?= $rupiah($item['pagu']) ?></div>
                    <div class="fw-semibold"><?= $rupiah($item['realisasi']) ?></div>
                    <div class="od-dpa-progress"><div class="d-flex justify-content-between small fw-bold"><span><?= $persen($item['persentase']) ?></span><span class="od-muted"><?= $rupiah($item['sisa']) ?> sisa</span></div><div class="od-dpa-bar"><span style="width:<?= min(100,max(0,(float)$item['persentase'])) ?>%"></span></div></div>
                </div>
                <?php endforeach ?>
                <?php else: ?><div class="od-empty">Tidak memiliki akses modul Realisasi Keuangan.</div><?php endif ?>
            </section>
        </div>
    </div>

    <!-- SECTION 2: INFOBOX AGENDA -->
    <section class="mb-4">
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
    <section class="mb-4">
        <div class="od-section-label"><i class="bi bi-kanban"></i> Tugas</div>
        <?php if ($punyaAksesTugas): ?>
        <div class="row g-3 mb-3">
            <?php foreach ([['Tugas Aktif',$tugas['jumlah_tugas'],'bi-folder2-open','od-blue','Tugas utama'],['Dalam Proses',$tugas['dalam_proses'],'bi-arrow-repeat','od-orange','Rincian pekerjaan'],['Selesai',$tugas['selesai'],'bi-check2-circle','od-green','Rincian pekerjaan'],['Terlambat',$tugas['terlambat'],'bi-exclamation-triangle','od-red','Melewati tenggat']] as $item): ?>
            <div class="col-6 col-xl-3"><div class="od-infobox <?= $item[3] ?>"><span class="od-info-icon"><i class="bi <?= $item[2] ?>"></i></span><span class="flex-grow-1"><span class="od-info-label d-block"><?= esc($item[0]) ?></span><span class="od-info-value d-block"><?= $angka($item[1]) ?></span><span class="od-info-note"><?= esc($item[4]) ?></span></span></div></div>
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
        <div class="d-flex flex-wrap gap-2 mt-3"><a href="<?= site_url('office/tugas') ?>" class="btn btn-primary"><i class="bi bi-list-check me-1"></i> Kelola Tugas</a><a href="<?= site_url('office/petugas') ?>" class="btn btn-outline-primary"><i class="bi bi-people me-1"></i> Master Petugas</a></div>
        <?php else: ?><div class="od-panel od-empty">Tidak memiliki akses modul Tugas.</div><?php endif ?>
    </section>

    <!-- SECTION 4: INFOBOX SALDO -->
    <section class="mb-2">
        <div class="od-section-label"><i class="bi bi-wallet2"></i> Ringkasan Saldo</div>
        <?php if ($punyaAksesSaving): ?>
        <div class="row g-3">
            <?php foreach ($saldo['kategori'] as $item): ?><div class="col-12 col-md-6 col-xl-4"><div class="od-saldo-card"><div class="d-flex align-items-center gap-3"><span class="od-saldo-icon"><i class="bi bi-wallet2"></i></span><div class="min-w-0"><div class="od-saldo-name"><?= esc($item['nama_kategori']) ?></div><div class="od-saldo-value"><?= $rupiah($item['saldo']) ?></div><div class="od-info-note">Saldo kategori</div></div></div></div></div><?php endforeach ?>
            <div class="col-12 col-md-6 col-xl-4"><div class="od-saldo-card od-saldo-total"><div class="d-flex align-items-center gap-3"><span class="od-saldo-icon"><i class="bi bi-bank"></i></span><div class="min-w-0"><div class="od-saldo-name">Saldo Gabungan</div><div class="od-saldo-value text-success"><?= $rupiah($saldo['gabungan']) ?></div><div class="od-info-note">Seluruh kategori aktif</div></div></div></div></div>
        </div>
        <?php else: ?><div class="od-panel od-empty">Tidak memiliki akses modul Saving.</div><?php endif ?>
    </section>
</div>

<div class="modal fade" id="modalAgendaDashboard" tabindex="-1" aria-labelledby="judulModalAgendaDashboard" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content border-0 rounded-4 shadow">
        <div class="modal-header border-0"><div><div class="small text-uppercase fw-bold text-primary">Ringkasan Agenda</div><h2 class="modal-title fs-5 fw-bold" id="judulModalAgendaDashboard">Daftar Agenda</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body pt-0"><div id="isiDaftarAgendaDashboard" class="od-modal-list"><div class="od-empty"><span class="spinner-border spinner-border-sm me-2"></span>Memuat agenda...</div></div></div>
    </div></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('modalAgendaDashboard');
    const isi = document.getElementById('isiDaftarAgendaDashboard');
    const judul = document.getElementById('judulModalAgendaDashboard');
    if (!modal || !isi) return;

    const label = {'hari-ini':'Agenda Hari Ini','mendatang':'Agenda 5 Hari Kerja','selesai':'Agenda Selesai'};
    const escapeHtml = (nilai) => String(nilai ?? '').replace(/[&<>"']/g, karakter => ({
        '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'
    }[karakter]));

    document.querySelectorAll('[data-agenda-jenis]').forEach(tombol => {
        tombol.addEventListener('click', async function () {
            const jenis = this.dataset.agendaJenis;
            judul.textContent = label[jenis] || 'Daftar Agenda';
            isi.innerHTML = '<div class="od-empty"><span class="spinner-border spinner-border-sm me-2"></span>Memuat agenda...</div>';
            bootstrap.Modal.getOrCreateInstance(modal).show();
            try {
                const respons = await fetch('<?= site_url('office/dashboard/agenda') ?>/' + encodeURIComponent(jenis), {
                    headers: {'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}
                });
                const hasil = await respons.json();
                if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Daftar agenda gagal dimuat.');
                if (!hasil.data.length) {
                    isi.innerHTML = '<div class="od-empty"><i class="bi bi-calendar2-x fs-3 d-block mb-2"></i>Tidak ada agenda pada kategori ini.</div>';
                    return;
                }
                isi.innerHTML = hasil.data.map(item => {
                    const tanggal = item.tanggal_mulai ? new Date(item.tanggal_mulai + 'T00:00:00').toLocaleDateString('id-ID',{day:'2-digit',month:'long',year:'numeric'}) : '-';
                    const waktu = item.waktu_mulai ? item.waktu_mulai.slice(0,5) + (item.waktu_selesai ? '–' + item.waktu_selesai.slice(0,5) : '') : 'Sepanjang hari';
                    return '<article class="od-agenda-item"><div class="d-flex justify-content-between gap-2"><div class="fw-bold">' + escapeHtml(item.judul_agenda) + '</div><span class="badge text-bg-light">' + escapeHtml(item.status_agenda || 'TERJADWAL') + '</span></div><div class="small od-muted mt-1"><i class="bi bi-calendar3 me-1"></i>' + escapeHtml(tanggal) + ' · ' + escapeHtml(waktu) + '</div><div class="small od-muted">' + escapeHtml(item.nama_jenis || 'Agenda') + '</div></article>';
                }).join('');
            } catch (kesalahan) {
                isi.innerHTML = '<div class="alert alert-danger mb-0">' + escapeHtml(kesalahan.message) + '</div>';
            }
        });
    });
});
</script>
<?= $this->endSection() ?>
