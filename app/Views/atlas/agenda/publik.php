<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#172b4d">
    <title><?= esc($judul) ?> | ATLAS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root{--atlas-navy:#172b4d;--atlas-blue:#24466d;--atlas-cyan:#49b7c8}
        body{background:#f3f6fa;color:#24364b}
        .public-hero{background:radial-gradient(circle at 85% 20%,#327b98 0,transparent 32%),linear-gradient(120deg,var(--atlas-navy),var(--atlas-blue));color:#fff;border-radius:0 0 28px 28px}
        .public-card{border:1px solid #e8edf3;border-radius:18px;box-shadow:0 8px 28px #172b4d0c}
        .agenda-date{min-width:72px;background:#eef5fa;border-radius:13px;color:var(--atlas-blue)}
        .agenda-date .day{font-size:1.65rem;line-height:1.1;font-weight:750}
        .agenda-type{color:#267b91;background:#e8f7fa}
        .search-box{max-width:420px}
        .muted-icon{color:#7890a8}
        @media(max-width:575px){.public-hero{border-radius:0 0 20px 20px}.agenda-date{min-width:60px}}
    </style>
</head>
<body>
<header class="public-hero py-5 mb-4">
    <div class="container">
        <div class="d-flex align-items-center gap-2 small text-info fw-semibold mb-3"><i class="bi bi-grid-1x2-fill"></i> ATLAS <span class="text-white-50">/ OFFICE</span></div>
        <h1 class="display-6 fw-bold mb-2">Agenda Kegiatan</h1>
        <p class="text-white-50 mb-4">Informasi jadwal dan kegiatan yang dipublikasikan oleh ATLAS.</p>
        <nav class="d-flex flex-wrap gap-2">
            <a href="<?= site_url('agenda') ?>" class="btn btn-light btn-sm rounded-pill px-3"><i class="bi bi-calendar3 me-1"></i> Agenda</a>
            <a href="<?= site_url('tugas') ?>" class="btn btn-outline-light btn-sm rounded-pill px-3"><i class="bi bi-list-check me-1"></i> Progres Tugas</a>
        </nav>
    </div>
</header>
<main class="container pb-5">\n
    <?php if (!empty($kesalahanFilter)): ?>
        <div class="alert alert-warning public-card" role="alert"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc($kesalahanFilter) ?></div>
    <?php endif ?>
    <section class="public-card bg-white p-3 p-md-4 mb-3">
        <form method="get" action="<?= site_url('agenda') ?>" class="row g-3 align-items-end">
            <div class="col-12"><h2 class="h6 fw-bold mb-0"><i class="bi bi-funnel me-1"></i> Filter Arsip Agenda</h2><small class="text-secondary">Gunakan rentang tanggal atau tahun. Jika keduanya diisi, tahun harus sesuai dengan rentang tanggal.</small></div>
            <div class="col-12 col-md-4"><label for="tanggal_dari" class="form-label small fw-semibold">Tanggal mulai</label><input type="date" class="form-control" id="tanggal_dari" name="tanggal_dari" value="<?= esc($tanggalDari) ?>"></div>
            <div class="col-12 col-md-4"><label for="tanggal_sampai" class="form-label small fw-semibold">Tanggal akhir</label><input type="date" class="form-control" id="tanggal_sampai" name="tanggal_sampai" value="<?= esc($tanggalSampai) ?>"></div>
            <div class="col-12 col-md-2"><label for="tahun" class="form-label small fw-semibold">Tahun</label><input type="number" min="1900" max="2200" class="form-control" id="tahun" name="tahun" value="<?= esc($filterTahun) ?>" placeholder="Kosong = tahun berjalan"></div>
            <div class="col-12 col-md-2 d-flex gap-2"><button class="btn btn-primary flex-grow-1" type="submit"><i class="bi bi-search me-1"></i> Terapkan</button><a class="btn btn-outline-secondary" href="<?= site_url('agenda') ?>" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a></div>
        </form>
    </section>

    <section class="public-card bg-white p-3 p-md-4 mb-3">
        <div class="d-flex flex-column flex-md-row gap-3 justify-content-between align-items-md-center">
            <div><h2 class="h5 fw-bold mb-1">Daftar Agenda</h2><p class="small text-secondary mb-0">Agenda ditampilkan berdasarkan tahun atau rentang tanggal yang dipilih.</p></div>
            <div class="input-group search-box">
                <span class="input-group-text bg-white"><i class="bi bi-search muted-icon"></i></span>
                <input type="search" id="cariAgendaPublik" class="form-control" placeholder="Cari judul, jenis, atau lokasi..." aria-label="Cari agenda">
            </div>
        </div>
    </section>
    <section id="daftarAgendaPublik" class="d-grid gap-3">
        <?php if (empty($daftarAgenda)): ?>
            <div class="public-card bg-white text-center text-secondary p-5"><i class="bi bi-calendar2-x fs-1 d-block mb-2"></i>Belum ada agenda yang dipublikasikan.</div>
        <?php else: ?>
            <?php foreach ($daftarAgenda as $agenda): ?>
                <?php
                    $tanggal = strtotime($agenda['tanggal_mulai']);
                    $kataCari = strtolower(($agenda['judul_agenda'] ?? '') . ' ' . ($agenda['nama_jenis'] ?? '') . ' ' . ($agenda['lokasi'] ?? '') . ' ' . ($agenda['deskripsi'] ?? ''));
                ?>
                <article class="public-card bg-white p-3 p-md-4 agenda-publik-item" data-cari="<?= esc($kataCari, 'attr') ?>">
                    <div class="d-flex gap-3">
                        <div class="agenda-date text-center p-2 flex-shrink-0 align-self-start">
                            <div class="small fw-semibold text-uppercase"><?= esc(date('M', $tanggal)) ?></div>
                            <div class="day"><?= esc(date('d', $tanggal)) ?></div>
                            <div class="small"><?= esc(date('Y', $tanggal)) ?></div>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                <span class="badge agenda-type rounded-pill"><?= esc($agenda['nama_jenis'] ?: 'Agenda') ?></span>
                                <?php if ((int) $agenda['sepanjang_hari'] === 1): ?><span class="badge text-bg-light rounded-pill">Sepanjang hari</span><?php endif ?>
                            </div>
                            <h3 class="h5 fw-bold mb-2"><?= esc($agenda['judul_agenda']) ?></h3>
                            <?php if (!empty($agenda['deskripsi'])): ?><p class="text-secondary mb-3"><?= nl2br(esc($agenda['deskripsi'])) ?></p><?php endif ?>
                            <div class="d-flex flex-wrap gap-3 small text-secondary">
                                <span><i class="bi bi-calendar3 me-1 muted-icon"></i><?= esc(date('d/m/Y', strtotime($agenda['tanggal_mulai']))) ?><?= $agenda['tanggal_selesai'] !== $agenda['tanggal_mulai'] ? ' – ' . esc(date('d/m/Y', strtotime($agenda['tanggal_selesai']))) : '' ?></span>
                                <?php if ((int) $agenda['sepanjang_hari'] !== 1 && !empty($agenda['waktu_mulai'])): ?>
                                    <span><i class="bi bi-clock me-1 muted-icon"></i><?= esc(substr($agenda['waktu_mulai'], 0, 5)) ?><?= !empty($agenda['waktu_selesai']) ? ' – ' . esc(substr($agenda['waktu_selesai'], 0, 5)) : '' ?></span>
                                <?php endif ?>
                                <?php if (!empty($agenda['lokasi'])): ?><span><i class="bi bi-geo-alt me-1 muted-icon"></i><?= esc($agenda['lokasi']) ?></span><?php endif ?>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach ?>
        <?php endif ?>
        <div id="agendaPublikKosong" class="public-card bg-white text-center text-secondary p-4 d-none">Tidak ada agenda yang cocok dengan pencarian.</div>
    </section>
</main>
<footer class="container text-center small text-secondary pb-4">ATLAS · Adaptive Task, Life &amp; Activity System</footer>
<script>
document.getElementById('cariAgendaPublik')?.addEventListener('input', function () {
    const kata = this.value.trim().toLowerCase();
    let terlihat = 0;
    document.querySelectorAll('.agenda-publik-item').forEach(function (item) {
        const cocok = item.dataset.cari.includes(kata);
        item.classList.toggle('d-none', !cocok);
        if (cocok) terlihat++;
    });
    document.getElementById('agendaPublikKosong')?.classList.toggle('d-none', terlihat !== 0);
});
</script>
</body>
</html>
