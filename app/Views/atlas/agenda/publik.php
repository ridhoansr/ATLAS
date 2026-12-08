<?= $this->extend('atlas/layout') ?>

<?= $this->section('konten') ?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css">
<style>
.agenda-publik-toolbar .form-select,.agenda-publik-toolbar .form-control{min-width:135px}
.agenda-publik-toolbar .form-control[type=search]{min-width:210px}
#kalender-agenda-publik{min-height:420px}
.agenda-publik-list-item{display:flex;gap:14px;padding:14px;border:1px solid var(--bs-border-color);border-radius:12px;background:var(--bs-body-bg)}
.agenda-publik-date{flex:0 0 58px;text-align:center;border-radius:10px;background:var(--bs-tertiary-bg);padding:8px;color:var(--bs-primary)}
.agenda-publik-date strong{display:block;font-size:1.35rem;line-height:1.3}
.agenda-publik-meta{display:flex;flex-wrap:wrap;gap:12px;color:var(--bs-secondary-color);font-size:.82rem}
.agenda-publik-meta i{margin-right:4px}
@media(max-width:767px){#kalender-agenda-publik{min-height:360px}.fc .fc-toolbar{flex-wrap:wrap;gap:8px}.fc .fc-toolbar-title{font-size:1.1rem}}
</style>

<div class="card atlas-card mb-3">
    <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h4 class="mb-1 fw-semibold">Agenda OFFICE</h4>
                <div class="small text-secondary">Kalender dan informasi agenda yang dapat diakses publik · Hanya lihat</div>
            </div>
            <span class="badge text-bg-success"><i class="bi bi-eye me-1"></i>Mode Publik</span>
        </div>

        <?php if (!empty($kesalahanFilter)): ?>
            <div class="alert alert-warning mb-3" role="alert"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc($kesalahanFilter) ?></div>
        <?php endif ?>

        <form method="get" action="<?= site_url('agenda') ?>" class="agenda-publik-toolbar">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-lg-3">
                    <label for="agenda-publik-q" class="form-label small mb-1">Pencarian</label>
                    <input type="search" class="form-control form-control-sm" id="agenda-publik-q" name="q" value="<?= esc($kataKunci) ?>" placeholder="Cari agenda...">
                </div>
                <div class="col-6 col-lg-2">
                    <label for="agenda-publik-status" class="form-label small mb-1">Status</label>
                    <select class="form-select form-select-sm" id="agenda-publik-status" name="status">
                        <option value="">Semua status</option>
                        <?php foreach (['TERJADWAL'=>'Terjadwal','BERLANGSUNG'=>'Berlangsung','SELESAI'=>'Selesai','DITUNDA'=>'Ditunda'] as $nilai=>$label): ?>
                            <option value="<?= esc($nilai) ?>" <?= $filterStatus === $nilai ? 'selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="agenda-publik-jenis" class="form-label small mb-1">Jenis</label>
                    <select class="form-select form-select-sm" id="agenda-publik-jenis" name="jenis_agenda_id">
                        <option value="">Semua jenis</option>
                        <?php foreach ($daftarJenis as $jenis): ?>
                            <option value="<?= (int) $jenis['id'] ?>" <?= $filterJenis === (int) $jenis['id'] ? 'selected' : '' ?>><?= esc($jenis['nama_jenis']) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="agenda-publik-pola" class="form-label small mb-1">Pola pengulangan</label>
                    <select class="form-select form-select-sm" id="agenda-publik-pola" name="aturan_pengulangan">
                        <option value="">Semua pola</option>
                        <?php foreach (['TIDAK'=>'Tidak berulang','HARIAN'=>'Harian','MINGGUAN'=>'Mingguan','BULANAN'=>'Bulanan','TAHUNAN'=>'Tahunan'] as $nilai=>$label): ?>
                            <option value="<?= esc($nilai) ?>" <?= $filterPola === $nilai ? 'selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="col-6 col-lg-1">
                    <label for="agenda-publik-tahun" class="form-label small mb-1">Tahun</label>
                    <select class="form-select form-select-sm" id="agenda-publik-tahun" name="tahun">
                        <?php for ($y = $tahunMaksimum; $y >= $tahunMinimum; $y--): ?>
                            <option value="<?= $y ?>" <?= (int) $filterTahun === $y ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor ?>
                    </select>
                </div>
                <div class="col-12 col-lg-2 d-flex gap-2">
                    <button class="btn btn-sm btn-primary flex-grow-1" type="submit"><i class="bi bi-search me-1"></i>Filter</button>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('agenda') ?>" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </div>
            <div class="row g-2 align-items-end mt-1">
                <div class="col-6 col-md-3">
                    <label for="agenda-publik-dari" class="form-label small mb-1">Tanggal mulai</label>
                    <input type="date" class="form-control form-control-sm" id="agenda-publik-dari" name="tanggal_dari" value="<?= esc($tanggalDari) ?>">
                </div>
                <div class="col-6 col-md-3">
                    <label for="agenda-publik-sampai" class="form-label small mb-1">Tanggal akhir</label>
                    <input type="date" class="form-control form-control-sm" id="agenda-publik-sampai" name="tanggal_sampai" value="<?= esc($tanggalSampai) ?>">
                </div>
                <div class="col-12 col-md-6">
                    <div class="form-text">Pilih rentang tanggal atau tahun. Jika keduanya diisi, tahun harus sesuai dengan tahun pada tanggal mulai dan akhir.</div>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card atlas-card mb-3">
    <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div><h5 class="mb-0 fw-semibold">Kalender Agenda</h5><small class="text-secondary">Pilih Bulan, Minggu, Hari, atau Daftar untuk melihat jadwal</small></div>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-sm btn-outline-primary" id="agenda-publik-pilih-rentang"><i class="bi bi-calendar-range me-1"></i>Pilih Rentang</button>
            <span class="badge text-bg-light"><?= count($daftarAgenda) ?> agenda</span>
        </div>
    </div>
    <div class="card-body">
        <div id="kalender-agenda-publik"></div>
    </div>
</div>

<div class="card atlas-card">
    <div class="card-header bg-white"><h5 class="mb-0 fw-semibold">Daftar Agenda</h5></div>
    <div class="card-body">
        <?php if (empty($daftarAgenda)): ?>
            <div class="text-center text-secondary py-5"><i class="bi bi-calendar2-x fs-2 d-block mb-2"></i>Tidak ada agenda pada filter yang dipilih.</div>
        <?php else: ?>
            <div class="d-grid gap-2">
                <?php foreach ($daftarAgenda as $agenda): ?>
                    <?php $tanggal = strtotime($agenda['tanggal_mulai']); ?>
                    <article class="agenda-publik-list-item">
                        <div class="agenda-publik-date">
                            <strong><?= esc(date('d', $tanggal)) ?></strong>
                            <span class="small text-uppercase"><?= esc(date('M Y', $tanggal)) ?></span>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <strong><?= esc($agenda['judul']) ?></strong>
                                <span class="badge text-bg-light"><?= esc($agenda['jenis']) ?></span>
                                <span class="badge text-bg-secondary"><?= esc(str_replace('_', ' ', $agenda['status'])) ?></span>
                            </div>
                            <?php if ($agenda['deskripsi'] !== ''): ?><p class="text-secondary small mb-2"><?= nl2br(esc($agenda['deskripsi'])) ?></p><?php endif ?>
                            <div class="agenda-publik-meta">
                                <span><i class="bi bi-calendar3"></i><?= esc(date('d/m/Y', strtotime($agenda['tanggal_mulai']))) ?><?= $agenda['tanggal_selesai'] !== $agenda['tanggal_mulai'] ? ' – ' . esc(date('d/m/Y', strtotime($agenda['tanggal_selesai']))) : '' ?></span>
                                <span><i class="bi bi-clock"></i><?= (int) $agenda['sepanjang_hari'] === 1 ? 'Sepanjang hari' : esc(substr((string) ($agenda['waktu_mulai'] ?? '--:--'), 0, 5) . (!empty($agenda['waktu_selesai']) ? ' – ' . substr($agenda['waktu_selesai'], 0, 5) : '')) ?></span>
                                <?php if ($agenda['lokasi'] !== ''): ?><span><i class="bi bi-geo-alt"></i><?= esc($agenda['lokasi']) ?></span><?php endif ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const sumber = <?= json_encode($daftarAgenda, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const kalenderEl = document.getElementById('kalender-agenda-publik');
    if (!kalenderEl || typeof FullCalendar === 'undefined') return;

    const events = sumber.map(function (item, index) {
        return {
            id: String(item.id) + '-' + index,
            title: item.judul,
            start: item.sepanjang_hari ? item.tanggal_mulai : item.tanggal_mulai + (item.waktu_mulai ? 'T' + item.waktu_mulai : ''),
            end: item.sepanjang_hari ? item.tanggal_selesai : (item.waktu_selesai ? item.tanggal_selesai + 'T' + item.waktu_selesai : undefined),
            allDay: Boolean(item.sepanjang_hari),
            backgroundColor: item.warna || '#2878C7',
            borderColor: item.warna || '#2878C7',
            extendedProps: item
        };
    });

    new FullCalendar.Calendar(kalenderEl, {
        initialView: 'dayGridMonth',
        initialDate: <?= json_encode($tanggalKalenderAwal) ?>,
        locale: 'id',
        height: 'auto',
        firstDay: 1,
        dayMaxEvents: 3,
        headerToolbar: {left:'prev,next today',center:'title',right:'dayGridMonth,timeGridWeek,timeGridDay,listMonth'},
        buttonText: {today:'Hari ini',month:'Bulan',week:'Minggu',day:'Hari',list:'Daftar'},
        events: events,
        dateClick: function (info) {
            if (!modeRentang) return;
            if (!tanggalAwal) {
                tanggalAwal = info.dateStr.slice(0, 10);
                inputDari.value = tanggalAwal;
                inputSampai.value = '';
                return;
            }
            let akhir = info.dateStr.slice(0, 10);
            let awal = tanggalAwal;
            if (akhir < awal) [awal, akhir] = [akhir, awal];
            inputDari.value = awal;
            inputSampai.value = akhir;
            tanggalAwal = null;
            modeRentang = false;
            tombolRentang.classList.remove('active');
            Swal.fire({toast:true,position:'top-end',icon:'success',title:'Rentang tanggal dipilih. Silakan terapkan filter.',showConfirmButton:false,timer:2200});
        },
        eventClick: function (info) {
            const a = info.event.extendedProps;
            const tanggal = a.tanggal_mulai + (a.tanggal_selesai !== a.tanggal_mulai ? ' – ' + a.tanggal_selesai : '');
            const waktu = a.sepanjang_hari ? 'Sepanjang hari' : (a.waktu_mulai || 'Waktu belum ditentukan') + (a.waktu_selesai ? ' – ' + a.waktu_selesai : '');
            Swal.fire({
                title: a.judul,
                html: '<div class="text-start">' +
                    '<p class="mb-2"><span class="badge text-bg-light">' + String(a.jenis).replace(/[&<>"]/g, '') + '</span></p>' +
                    '<p><i class="bi bi-calendar3 me-2"></i>' + tanggal + '</p>' +
                    '<p><i class="bi bi-clock me-2"></i>' + waktu + '</p>' +
                    (a.lokasi ? '<p><i class="bi bi-geo-alt me-2"></i>' + String(a.lokasi).replace(/[&<>"]/g, '') + '</p>' : '') +
                    (a.deskripsi ? '<div class="border-top pt-3 text-secondary">' + String(a.deskripsi).replace(/</g, '&lt;').replace(/\n/g, '<br>') + '</div>' : '') +
                    '</div>',
                confirmButtonText:'Tutup',
                confirmButtonColor:'#24466d'
            });
        }
    }).render();

    tombolRentang?.addEventListener('click', function () {
        modeRentang = !modeRentang;
        tanggalAwal = null;
        this.classList.toggle('active', modeRentang);
        this.innerHTML = modeRentang
            ? '<i class="bi bi-x-circle me-1"></i>Batal Pilih Rentang'
            : '<i class="bi bi-calendar-range me-1"></i>Pilih Rentang';
        if (modeRentang) {
            Swal.fire({toast:true,position:'top-end',icon:'info',title:'Klik tanggal awal, lalu tanggal akhir pada kalender.',showConfirmButton:false,timer:2600});
        }
    });
});
</script>
<?= $this->endSection() ?>
