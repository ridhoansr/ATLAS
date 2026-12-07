<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="ATLAS - Adaptive Task, Life & Activity System">
    <meta name="theme-color" content="#172b4d">
    <meta name="csrf-name" content="<?= esc(csrf_token()) ?>">
    <meta name="csrf-hash" content="<?= esc(csrf_hash()) ?>">
    <title><?= esc($judul ?? 'ATLAS') ?> | ATLAS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0/dist/css/adminlte.min.css" rel="stylesheet">
    <style>
        :root{--atlas-navy:#172b4d;--atlas-blue:#24466d;--atlas-cyan:#32b8cf;--atlas-surface:#f3f6fa}
        body{background:var(--atlas-surface)}
        .app-header,.app-sidebar{background:var(--atlas-navy)!important}
        .app-sidebar .brand-link,.app-sidebar .nav-link{color:#eaf2fb}
        .app-sidebar .nav-link.active{background:rgba(50,184,207,.18);color:#fff}
        .brand-text{font-weight:700;letter-spacing:.12em}
        .atlas-accent{color:var(--atlas-cyan)}
        .atlas-card{border:0;border-radius:1rem;box-shadow:0 8px 28px rgba(23,43,77,.07)}
        .atlas-icon{width:58px;height:58px;display:grid;place-items:center;border-radius:16px;font-size:1.6rem}
        .atlas-heading-icon{width:38px;height:38px;display:grid;place-items:center;border-radius:12px;background:#e8f8fb;color:#168ca4}
        .atlas-table thead th{background:#f6f8fb;color:#607086;font-size:.75rem;text-transform:uppercase;letter-spacing:.045em;font-weight:700;border:0;padding:1rem .75rem}
        .atlas-table tbody td{padding:.9rem .75rem;border-color:#edf1f5}
        .avatar-inisial{width:40px;height:40px;display:grid;place-items:center;border-radius:13px;background:linear-gradient(145deg,#e2f6fa,#dce7f5);color:#24466d;font-weight:700}
        .atlas-toast{border:0;border-radius:14px;box-shadow:0 12px 35px rgba(23,43,77,.18);min-width:min(360px,calc(100vw - 2rem))}
        .atlas-form-card .form-control,.atlas-form-card .form-select{border-radius:10px;padding:.65rem .85rem}
        .permission-option{cursor:pointer;background:#fff;transition:all .18s ease}
        .permission-option:hover{border-color:#32b8cf!important;background:#f5fcfd}
        .permission-option:has(input:checked){border-color:#32b8cf!important;background:#effafd}
        @media(max-width:575.98px){.content-header h1{font-size:1.35rem}.atlas-table{min-width:850px}}
    </style>
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
<div class="app-wrapper">
    <nav class="app-header navbar navbar-expand border-bottom">
        <div class="container-fluid">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Buka atau tutup menu"><i class="bi bi-list fs-4"></i></a>
                </li>
                <li class="nav-item d-none d-sm-block"><span class="nav-link fw-semibold text-white">Adaptive Task, Life & Activity System</span></li>
            </ul>
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item d-none d-md-block">
                    <span class="nav-link text-white small"><i class="bi bi-circle-fill text-success me-1"></i><?= esc(session()->get('workspace_nama') ?? 'ATLAS') ?></span>
                </li>
                <?php if (session()->get('workspace_kode') === 'OFFICE'): ?>
                <li class="nav-item dropdown">
                    <button class="btn nav-link text-white position-relative" id="tombolNotifikasi" data-bs-toggle="dropdown" aria-expanded="false" title="Notifikasi">
                        <i class="bi bi-bell fs-5"></i>
                        <span id="jumlahNotifikasi" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none">0</span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end p-0 shadow border-0 mt-2" style="width:min(360px, calc(100vw - 2rem));" aria-labelledby="tombolNotifikasi">
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                            <strong>Notifikasi</strong>
                            <button type="button" class="btn btn-link btn-sm text-decoration-none p-0" id="tandaiSemuaNotifikasi">Tandai semua dibaca</button>
                        </div>
                        <div id="daftarNotifikasiNavbar" class="list-group list-group-flush" style="max-height:360px;overflow:auto">
                            <div class="text-center text-secondary small py-4">Memuat notifikasi...</div>
                        </div>
                        <div class="border-top px-3 py-2 text-center small text-secondary">Notifikasi terbaru</div>
                    </div>
                </li>
                <?php endif ?>
                <li class="nav-item">
                    <a class="nav-link text-white" href="<?= site_url('workspace') ?>" title="Ganti workspace"><i class="bi bi-arrow-left-right"></i></a>
                </li>
                <li class="nav-item">
                    <form action="<?= site_url('keluar') ?>" method="post" class="m-0">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-outline-light">Keluar</button>
                    </form>
                </li>
            </ul>
        </div>
    </nav>
    <aside class="app-sidebar shadow" data-bs-theme="dark">
        <div class="sidebar-brand">
            <a href="<?= site_url('/') ?>" class="brand-link text-decoration-none"><span class="brand-text">ATLAS<span class="atlas-accent">.</span></span></a>
        </div>
        <div class="sidebar-wrapper">
            <nav class="mt-2">
                <ul class="nav sidebar-menu flex-column" role="menu">
                    <li class="nav-item">
                        <a href="<?= site_url('/') ?>" class="nav-link active"><i class="nav-icon bi bi-grid-1x2"></i><p>Beranda</p></a>
                    </li>
                    <li class="nav-header">PENGELOLAAN</li>
                    <li class="nav-item"><a href="<?= site_url('peran-hak-akses') ?>" class="nav-link"><i class="nav-icon bi bi-shield-lock"></i><p>Peran dan Hak Akses</p></a></li>
                    <li class="nav-item"><a href="<?= site_url('pengguna') ?>" class="nav-link"><i class="nav-icon bi bi-people"></i><p>Manajemen Pengguna</p></a></li>
                    <li class="nav-header">WORKSPACE</li>
                    <li class="nav-item">
                        <a href="<?= site_url('home') ?>" class="nav-link"><i class="nav-icon bi bi-house-door"></i><p>HOME</p></a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= site_url('office') ?>" class="nav-link"><i class="nav-icon bi bi-briefcase"></i><p>OFFICE</p></a>
                    </li>
                    <?php if (session()->get('workspace_kode') === 'OFFICE'): ?>
                    <li class="nav-header">MODUL OFFICE</li>
                    <li class="nav-item"><a href="<?= site_url('office/agenda') ?>" class="nav-link"><i class="nav-icon bi bi-calendar3"></i><p>Agenda</p></a></li>
                    <li class="nav-item"><a href="<?= site_url('office/tugas') ?>" class="nav-link"><i class="nav-icon bi bi-list-check"></i><p>Tugas</p></a></li>
                    <li class="nav-header">PENGATURAN</li>
                    <li class="nav-item"><a href="<?= site_url('office/agenda/jenis') ?>" class="nav-link"><i class="nav-icon bi bi-tags"></i><p>Master Jenis Agenda</p></a></li>
                    <li class="nav-item"><a href="<?= site_url('office/agenda/arsip') ?>" class="nav-link"><i class="nav-icon bi bi-archive"></i><p>Arsip Agenda</p></a></li>
                    <li class="nav-item"><a href="<?= site_url('office/petugas') ?>" class="nav-link"><i class="nav-icon bi bi-person-badge"></i><p>Master Petugas</p></a></li>
                    <?php endif ?>
                </ul>
            </nav>
        </div>
    </aside>
    <main class="app-main">
        <div class="app-content-header"><div class="container-fluid"><h3 class="mb-0"><?= esc($judul ?? 'Beranda') ?></h3></div></div>
        <div class="app-content"><div class="container-fluid"><?= $this->renderSection('konten') ?></div></div>
    </main>
    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index:1090">
        <?php foreach (['pesan_sukses' => 'success', 'pesan_gagal' => 'danger', 'pesan_info' => 'info'] as $kunci => $jenis): ?>
            <?php if ($isiPesan = session()->getFlashdata($kunci)): ?>
                <div class="toast atlas-toast align-items-center mb-2" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="4500">
                    <div class="d-flex">
                        <div class="toast-body d-flex align-items-center gap-2">
                            <i class="bi bi-<?= $jenis === 'success' ? 'check-circle-fill text-success' : ($jenis === 'danger' ? 'x-circle-fill text-danger' : 'info-circle-fill text-primary') ?> fs-5"></i>
                            <span><?= esc($isiPesan) ?></span>
                        </div>
                        <button type="button" class="btn-close me-3 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
                    </div>
                </div>
            <?php endif ?>
        <?php endforeach ?>
    </div>
    <footer class="app-footer small text-secondary"><strong>ATLAS</strong> &copy; <?= date('Y') ?>. Adaptive Task, Life & Activity System.</footer>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0/dist/js/adminlte.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.toast').forEach(function (elemen) {
        bootstrap.Toast.getOrCreateInstance(elemen).show();
    });

    const tombolNotifikasi = document.getElementById('tombolNotifikasi');
    if (tombolNotifikasi) {
        const daftar = document.getElementById('daftarNotifikasiNavbar');
        const badge = document.getElementById('jumlahNotifikasi');
        const urlData = '<?= site_url('office/notifikasi/data') ?>';
        const urlJumlah = '<?= site_url('office/notifikasi/jumlah') ?>';
        const urlBaca = '<?= site_url('office/notifikasi') ?>';
        const urlBacaSemua = '<?= site_url('office/notifikasi/baca-semua') ?>';

        function perbaruiToken(data) {
            if (data.csrf_hash) document.querySelector('meta[name="csrf-hash"]').content = data.csrf_hash;
        }
        function perbaruiBadge(jumlah) {
            badge.textContent = jumlah;
            badge.classList.toggle('d-none', Number(jumlah) < 1);
        }
        function ambilToken() {
            const nama = document.querySelector('meta[name="csrf-name"]').content;
            const hash = document.querySelector('meta[name="csrf-hash"]').content;
            return [nama, hash];
        }
        async function muatNotifikasi() {
            try {
                const respons = await fetch(urlData, {headers: {'X-Requested-With': 'XMLHttpRequest'}});
                const hasil = await respons.json();
                if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Gagal memuat notifikasi.');
                perbaruiBadge(hasil.jumlah_belum_dibaca || 0);
                daftar.replaceChildren();
                if (!hasil.data.length) {
                    const kosong = document.createElement('div');
                    kosong.className = 'text-center text-secondary small py-4';
                    kosong.textContent = 'Belum ada notifikasi.';
                    daftar.appendChild(kosong);
                    return;
                }
                hasil.data.forEach(function (item) {
                    const tombol = document.createElement('button');
                    tombol.type = 'button';
                    tombol.className = 'list-group-item list-group-item-action text-start px-3 py-3' + (Number(item.status_baca) === 0 ? ' bg-light' : '');
                    const judul = document.createElement('div');
                    judul.className = 'fw-semibold small';
                    judul.textContent = item.judul;
                    const pesan = document.createElement('div');
                    pesan.className = 'small text-secondary text-truncate';
                    pesan.textContent = item.pesan;
                    const waktu = document.createElement('div');
                    waktu.className = 'small text-secondary mt-1';
                    waktu.textContent = item.dibuat_pada;
                    tombol.append(judul, pesan, waktu);
                    tombol.addEventListener('click', function () { tandaiDibaca(item.id, item.url_tujuan); });
                    daftar.appendChild(tombol);
                });
            } catch (error) {
                daftar.textContent = 'Notifikasi tidak dapat dimuat. Periksa koneksi Anda.';
            }
        }
        async function tandaiDibaca(id, tujuan) {
            try {
                const [nama, hash] = ambilToken();
                const data = new URLSearchParams();
                data.append(nama, hash);
                const respons = await fetch(urlBaca + '/' + encodeURIComponent(id) + '/baca', {
                    method: 'POST', headers: {'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded'}, body: data
                });
                const hasil = await respons.json();
                perbaruiToken(hasil);
                if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Gagal memperbarui notifikasi.');
                perbaruiBadge(hasil.jumlah_belum_dibaca || 0);
                if (tujuan) {
                    const alamat = new URL(tujuan, window.location.origin);
                    if (alamat.origin === window.location.origin) window.location.assign(alamat.href);
                }
                muatNotifikasi();
            } catch (error) {
                daftar.textContent = error.message || 'Notifikasi gagal diperbarui.';
            }
        }
        document.getElementById('tandaiSemuaNotifikasi').addEventListener('click', async function () {
            try {
                const [nama, hash] = ambilToken();
                const data = new URLSearchParams();
                data.append(nama, hash);
                const respons = await fetch(urlBacaSemua, {
                    method: 'POST', headers: {'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded'}, body: data
                });
                const hasil = await respons.json();
                perbaruiToken(hasil);
                if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Gagal memperbarui notifikasi.');
                perbaruiBadge(0);
                muatNotifikasi();
            } catch (error) {
                daftar.textContent = error.message || 'Notifikasi gagal diperbarui.';
            }
        });
        tombolNotifikasi.addEventListener('show.bs.dropdown', muatNotifikasi);
        async function muatJumlah() {
            try {
                const respons = await fetch(urlJumlah, {headers: {'X-Requested-With': 'XMLHttpRequest'}});
                const hasil = await respons.json();
                if (respons.ok && hasil.berhasil) perbaruiBadge(hasil.jumlah || 0);
            } catch (error) { /* Polling berikutnya akan mencoba kembali. */ }
        }
        muatJumlah();
        window.setInterval(muatJumlah, 30000);
    }

    document.querySelectorAll('[data-konfirmasi]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (form.dataset.konfirmasiDisetujui === 'ya') return;
            event.preventDefault();
            Swal.fire({
                title: form.dataset.konfirmasi || 'Konfirmasi tindakan',
                text: form.dataset.konfirmasiTeks || 'Apakah Anda yakin ingin melanjutkan?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: form.dataset.konfirmasiAksi || 'Ya, lanjutkan',
                cancelButtonText: 'Batal',
                confirmButtonColor: form.dataset.konfirmasiWarna || '#24466d',
                cancelButtonColor: '#6c757d',
                reverseButtons: true,
                focusCancel: true,
                customClass: { popup: 'rounded-4', confirmButton: 'rounded-3 px-3', cancelButton: 'rounded-3 px-3' }
            }).then(function (hasil) {
                if (hasil.isConfirmed) {
                    form.dataset.konfirmasiDisetujui = 'ya';
                    form.requestSubmit();
                }
            });
        });
    });
});
</script>
</body>
</html>
