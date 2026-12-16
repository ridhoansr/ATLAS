<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Agenda publik tanpa autentikasi.
$routes->get('agenda', 'AgendaPublikController::index', ['as' => 'agenda-publik']);
$routes->get('agenda/hari-libur', 'AgendaPublikController::dataHariLibur', ['as' => 'agenda-publik-hari-libur']);

// Agenda OFFICE untuk pengelolaan.
$routes->get('office/agenda', 'AgendaAksesController::index', ['as' => 'agenda-akses']);

$routes->get('tugas', 'TugasPublikController::index', ['as' => 'tugas-publik']);

// Saving Publik: dapat diakses tanpa login maupun pemilihan workspace.
$routes->get('saving/(:segment)', 'SavingPublikController::index/$1', ['as' => 'saving-publik']);
$routes->get('saving/(:segment)/data', 'SavingPublikController::data/$1');

// Halaman autentikasi.
$routes->get('masuk', 'AuthController::masuk', ['as' => 'masuk']);
$routes->post('masuk', 'AuthController::prosesMasuk');
$routes->post('keluar', 'AuthController::keluar', ['filter' => 'autentikasi']);

// Entry point PWA HOME: halaman PIN dapat dibuka tanpa sesi login.
// Controller memvalidasi token perangkat atau sesi HOME sebelum menjalankan tindakan.
$routes->get('home/pwa', 'HomePwaController::index', ['as' => 'home-pwa']);
$routes->post('home/pwa/aktivasi', 'HomePwaController::aktivasi');
$routes->post('home/pwa/buka', 'HomePwaController::buka');

// Area yang hanya dapat diakses setelah login.
$routes->group('', ['filter' => 'autentikasi'], static function (RouteCollection $routes): void {
    $routes->get('/', 'Home::index', ['as' => 'beranda']);
    $routes->get('workspace', 'WorkspaceController::index', ['as' => 'workspace']);
    $routes->post('workspace/pilih', 'WorkspaceController::pilih');
    $routes->post('workspace/ganti', 'WorkspaceController::ganti');
    $routes->post('workspace/keluar', 'WorkspaceController::keluar');
    $routes->post('akun/pin-home', 'WorkspaceController::aturPin');
    $routes->post('akun/ubah-password', 'AuthController::ubahPassword');

    // Pengaturan peran dan hak akses khusus pemilik ATLAS.
    $routes->get('peran-hak-akses', 'PeranHakAksesController::index');
    $routes->post('peran-hak-akses/simpan', 'PeranHakAksesController::simpan');

    // Manajemen pengguna khusus pemilik ATLAS.
    $routes->get('pengguna', 'PenggunaController::index');
    $routes->get('pengguna/baru', 'PenggunaController::baru');
    $routes->post('pengguna/simpan', 'PenggunaController::simpan');
    $routes->get('pengguna/(:num)/edit', 'PenggunaController::edit/$1');
    $routes->post('pengguna/(:num)/perbarui', 'PenggunaController::perbarui/$1');
    $routes->post('pengguna/(:num)/status', 'PenggunaController::ubahStatus/$1');
    $routes->post('pengguna/(:num)/hapus', 'PenggunaController::hapus/$1');

    // Modul OFFICE: seluruh endpoint admin wajib melewati autentikasi, workspace, dan hak akses.
    $routes->group('office', ['filter' => 'workspace:OFFICE'], static function (RouteCollection $routes): void {
        // API pusat notifikasi untuk pengguna workspace OFFICE.
        $routes->get('notifikasi/data', 'NotifikasiController::data', ['filter' => 'izin:notifikasi.lihat']);
        $routes->get('notifikasi/jumlah', 'NotifikasiController::jumlah', ['filter' => 'izin:notifikasi.lihat']);
        $routes->post('notifikasi/(:num)/baca', 'NotifikasiController::baca/$1', ['filter' => 'izin:notifikasi.baca']);
        $routes->post('notifikasi/baca-semua', 'NotifikasiController::bacaSemua', ['filter' => 'izin:notifikasi.baca_semua']);

        // Master jenis agenda OFFICE.
        $routes->get('agenda/jenis', 'JenisAgendaController::index', ['filter' => 'izin:agenda.jenis.lihat']);
        $routes->get('agenda/jenis/data', 'JenisAgendaController::daftar', ['filter' => 'izin:agenda.jenis.lihat']);
        $routes->post('agenda/jenis/simpan', 'JenisAgendaController::simpan', ['filter' => 'izin:agenda.jenis.tambah,agenda.jenis.ubah']);
        $routes->post('agenda/jenis/(:num)/hapus', 'JenisAgendaController::hapus/$1', ['filter' => 'izin:agenda.jenis.hapus']);
        $routes->post('agenda/jenis/(:num)/status', 'JenisAgendaController::ubahStatus/$1', ['filter' => 'izin:agenda.jenis.ubah']);

        $routes->get('dashboard/agenda/(:segment)', 'WorkspaceAreaController::daftarAgendaDashboard/$1', ['filter' => 'izin:agenda.lihat']);
        $routes->get('dashboard/tugas/(:segment)', 'WorkspaceAreaController::daftarTugasDashboard/$1', ['filter' => 'izin:tugas.lihat']);

        // Modul Agenda OFFICE.
        $routes->get('agenda/arsip', 'AgendaController::arsip', ['filter' => 'izin:agenda.arsip.lihat']);
        $routes->get('agenda/arsip/data', 'AgendaController::dataArsip', ['filter' => 'izin:agenda.arsip.lihat']);
        $routes->post('agenda/arsip/(:num)/pulihkan', 'AgendaController::pulihkan/$1', ['filter' => 'izin:agenda.arsip.pulihkan']);
        $routes->get('agenda/hari-libur', 'HariLiburController::data', ['filter' => 'izin:agenda.hari_libur.lihat']);
        $routes->get('agenda/data', 'AgendaController::dataKalender', ['filter' => 'izin:agenda.lihat']);
        $routes->get('agenda/daftar', 'AgendaController::daftar', ['filter' => 'izin:agenda.lihat']);
        $routes->get('agenda/formulir', 'AgendaController::dataFormulir', ['filter' => 'izin:agenda.lihat']);
        $routes->get('agenda/(:num)', 'AgendaController::detail/$1', ['filter' => 'izin:agenda.lihat']);
        $routes->post('agenda/simpan', 'AgendaController::simpan', ['filter' => 'izin:agenda.tambah']);
        $routes->post('agenda/(:num)/ubah', 'AgendaController::ubahSeluruh/$1', ['filter' => 'izin:agenda.ubah']);
        $routes->post('agenda/(:num)/hapus', 'AgendaController::hapus/$1', ['filter' => 'izin:agenda.hapus']);
        $routes->post('agenda/(:num)/selesai', 'AgendaController::tandaiSelesai/$1', ['filter' => 'izin:agenda.ubah']);
        $routes->post('agenda/(:num)/kejadian', 'AgendaController::ubahKejadian/$1', ['filter' => 'izin:agenda.ubah']);
        $routes->post('agenda/(:num)/berikutnya', 'AgendaController::ubahBerikutnya/$1', ['filter' => 'izin:agenda.ubah']);
        $routes->post('agenda/(:num)/status', 'AgendaController::ubahStatus/$1', ['filter' => 'izin:agenda.ubah']);

        $routes->get('petugas', 'PetugasController::index', ['filter' => 'izin:petugas.lihat']);
        $routes->get('petugas/data', 'PetugasController::daftar', ['filter' => 'izin:petugas.lihat']);
        $routes->post('petugas/simpan', 'PetugasController::simpan', ['filter' => 'izin:petugas.tambah,petugas.ubah']);
        $routes->post('petugas/(:num)/status', 'PetugasController::ubahStatus/$1', ['filter' => 'izin:petugas.nonaktifkan']);

        $routes->get('tugas', 'TugasController::index', ['filter' => 'izin:tugas.lihat']);
        $routes->get('tugas/data', 'TugasController::daftar', ['filter' => 'izin:tugas.lihat']);
        $routes->post('tugas/simpan', 'TugasController::simpan', ['filter' => 'izin:tugas.tambah,tugas.ubah']);
        $routes->post('tugas/(:num)/hapus', 'TugasController::hapus/$1', ['filter' => 'izin:tugas.hapus']);
        $routes->get('tugas/(:num)/rincian', 'TugasController::rincian/$1', ['filter' => 'izin:tugas.lihat']);
        $routes->post('tugas/rincian/tambah', 'TugasController::tambahRincian', ['filter' => 'izin:tugas.tambah']);
        $routes->post('tugas/rincian/(:num)/progres', 'TugasController::ubahProgres/$1', ['filter' => 'izin:tugas.ubah']);
        $routes->get('tugas/(:num)/pohon', 'TugasController::pohon/$1', ['filter' => 'izin:tugas.lihat']);
        $routes->get('tugas/item/(:num)/riwayat', 'TugasController::riwayatItem/$1', ['filter' => 'izin:tugas.lihat']);
        $routes->post('tugas/item/tambah', 'TugasController::tambahItem', ['filter' => 'izin:tugas.tambah']);
        $routes->post('tugas/item/(:num)/progres', 'TugasController::progresItem/$1', ['filter' => 'izin:tugas.ubah']);
        $routes->post('tugas/item/(:num)/selesai', 'TugasController::tandaiSelesaiItem/$1', ['filter' => 'izin:tugas.ubah']);
        $routes->post('tugas/item/(:num)/ubah', 'TugasController::ubahItem/$1', ['filter' => 'izin:tugas.ubah']);
        $routes->post('tugas/item/(:num)/hapus', 'TugasController::hapusItem/$1', ['filter' => 'izin:tugas.hapus']);
        $routes->post('tugas/item/urutkan', 'TugasController::urutkanItem', ['filter' => 'izin:tugas.ubah']);

        // Arsip DPA: pengarsipan manual, pemulihan, dan ekspor ringkasan PDF.
        $routes->get('realisasi-keuangan/arsip', 'DpaArsipController::index', ['filter' => 'izin:realisasi.arsip.lihat']);
        $routes->get('realisasi-keuangan/arsip/data', 'DpaArsipController::daftar', ['filter' => 'izin:realisasi.arsip.lihat']);
        $routes->post('realisasi-keuangan/arsip/(:num)/arsipkan', 'DpaArsipController::arsipkan/$1', ['filter' => 'izin:realisasi.arsip.ubah']);
        $routes->post('realisasi-keuangan/arsip/(:num)/pulihkan', 'DpaArsipController::pulihkan/$1', ['filter' => 'izin:realisasi.arsip.ubah']);
        $routes->get('realisasi-keuangan/arsip/(:num)/pdf', 'DpaArsipController::pdf/$1', ['filter' => 'izin:realisasi.pdf.unduh']);

        // Modul Realisasi Keuangan OFFICE.
        $routes->get('realisasi-keuangan', 'RealisasiKeuanganController::index', ['filter' => 'izin:realisasi.lihat']);
        $routes->get('riwayat-perubahan', 'RiwayatPerubahanController::index', ['filter' => 'izin:realisasi.riwayat.lihat']);
        $routes->get('riwayat-perubahan/data', 'RiwayatPerubahanController::daftar', ['filter' => 'izin:realisasi.riwayat.lihat']);
        $routes->get('riwayat-perubahan/detail/(:num)', 'RiwayatPerubahanController::detail/$1', ['filter' => 'izin:realisasi.riwayat.lihat']);
        $routes->get('realisasi-keuangan/dpa', 'RealisasiKeuanganController::daftarDpa', ['filter' => 'izin:realisasi.lihat']);
        $routes->get('realisasi-keuangan/(:num)/pdf', 'RealisasiKeuanganController::pdf/$1', ['filter' => 'izin:realisasi.pdf.unduh']);
        $routes->get('realisasi-keuangan/impor', 'DpaImporController::index', ['filter' => 'izin:realisasi.impor,realisasi.pemeriksaan,realisasi.persetujuan']);
        $routes->get('realisasi-keuangan/impor/daftar', 'DpaImporController::daftar', ['filter' => 'izin:realisasi.impor,realisasi.pemeriksaan,realisasi.persetujuan']);
        $routes->get('realisasi-keuangan/impor/dpa-murni', 'DpaImporController::daftarDpaMurni', ['filter' => 'izin:realisasi.impor']);
        $routes->post('realisasi-keuangan/impor/unggah', 'DpaImporController::unggah', ['filter' => 'izin:realisasi.impor']);
        $routes->post('realisasi-keuangan/impor/(:num)/ekstrak', 'DpaImporController::ekstrak/$1', ['filter' => 'izin:realisasi.ekstrak']);
        $routes->get('realisasi-keuangan/impor/(:num)/pratinjau', 'DpaImporController::pratinjau/$1', ['filter' => 'izin:realisasi.impor']);
        $routes->post('realisasi-keuangan/impor/(:num)/koreksi', 'DpaImporController::simpanKoreksi/$1', ['filter' => 'izin:realisasi.koreksi']);
        $routes->post('realisasi-keuangan/impor/(:num)/draft', 'DpaImporController::simpanDraft/$1', ['filter' => 'izin:realisasi.draft']);
        $routes->get('realisasi-keuangan/impor/(:num)/pemeriksaan', 'DpaImporController::detailPemeriksaan/$1', ['filter' => 'izin:realisasi.pemeriksaan,realisasi.persetujuan']);
        $routes->post('realisasi-keuangan/impor/(:num)/putusan', 'DpaImporController::putusanPemeriksaan/$1', ['filter' => 'izin:realisasi.persetujuan']);
        $routes->get('realisasi-keuangan/data/(:num)', 'RealisasiKeuanganController::data/$1', ['filter' => 'izin:realisasi.lihat']);
        $routes->get('realisasi-keuangan/riwayat/(:num)', 'RealisasiKeuanganController::riwayat/$1', ['filter' => 'izin:realisasi.lihat']);
        $routes->post('realisasi-keuangan/simpan', 'RealisasiKeuanganController::simpan', ['filter' => 'izin:realisasi.catat']);
        $routes->post('realisasi-keuangan/(:num)/ubah', 'RealisasiKeuanganController::ubah/$1', ['filter' => 'izin:realisasi.ubah']);
        $routes->post('realisasi-keuangan/(:num)/hapus', 'RealisasiKeuanganController::hapus/$1', ['filter' => 'izin:realisasi.batal']);

        // Modul Saving OFFICE: pencatatan kas, kategori, transaksi, dan tutup buku.
        $routes->get('saving', 'SavingController::index', ['filter' => 'izin:saving.lihat']);
        $routes->get('saving/data', 'SavingController::data', ['filter' => 'izin:saving.lihat']);
        $routes->get('saving/kategori/(:num)/transaksi', 'SavingController::halamanTransaksi/$1', ['filter' => 'izin:saving.lihat']);
        $routes->post('saving/kategori', 'SavingController::kategori', ['filter' => 'izin:saving.kategori.tambah']);
        $routes->post('saving/kategori/(:num)/hapus', 'SavingController::hapusKategori/$1', ['filter' => 'izin:saving.kategori.hapus']);
        $routes->post('saving/kategori/(:num)/saldo-awal', 'SavingController::saldoAwal/$1', ['filter' => 'izin:saving.saldo_awal.ubah']);
        $routes->post('saving/transaksi', 'SavingController::transaksi', ['filter' => 'izin:saving.transaksi.tambah,saving.transaksi.ubah']);
        $routes->post('saving/transaksi/(:num)/hapus', 'SavingController::hapusTransaksi/$1', ['filter' => 'izin:saving.transaksi.hapus']);
        $routes->get('saving/pdf', 'SavingController::downloadPdf', ['filter' => 'izin:saving.pdf.unduh']);
        $routes->post('saving/buka-buku', 'SavingController::bukaBuku', ['filter' => 'izin:saving.penutupan.buka_kembali']);
        $routes->post('saving/tutup-buku', 'SavingController::tutupBuku', ['filter' => 'izin:saving.penutupan.tutup']);
    });

    // Modul HOME: keuangan pribadi dan rumah tangga.
    $routes->group('home', ['filter' => 'workspace:HOME'], static function (RouteCollection $routes): void {
        $routes->get('pwa/perangkat', 'HomePwaController::perangkat');
        $routes->post('pwa/perangkat/(:num)/cabut', 'HomePwaController::cabutPerangkat/$1');

        
        $routes->get('keuangan', 'KeuanganHomeController::index', ['filter' => 'izin:keuangan.dashboard.lihat']);
        $routes->get('keuangan/data', 'KeuanganHomeController::data', ['filter' => 'izin:keuangan.dashboard.lihat']);
        $routes->get('keuangan/transaksi', 'TransaksiKeuanganHomeController::index', ['filter' => 'izin:keuangan.transaksi.lihat']);
        $routes->get('keuangan/transaksi/data', 'TransaksiKeuanganHomeController::data', ['filter' => 'izin:keuangan.transaksi.lihat']);
        $routes->get('keuangan/transaksi/tambah', 'TransaksiKeuanganHomeController::tambah', ['filter' => 'izin:keuangan.transaksi.tambah']);
        $routes->get('keuangan/transaksi/(:num)/edit', 'TransaksiKeuanganHomeController::edit/$1', ['filter' => 'izin:keuangan.transaksi.lihat']);
        $routes->get('keuangan/transaksi/rincian/(:num)', 'TransaksiKeuanganHomeController::halamanDetail/$1', ['filter' => 'izin:keuangan.transaksi.lihat']);
        $routes->get('keuangan/transaksi/formulir', 'TransaksiKeuanganHomeController::formulir', ['filter' => 'izin:keuangan.transaksi.tambah']);
        $routes->get('keuangan/transaksi/detail/(:num)', 'TransaksiKeuanganHomeController::detail/$1', ['filter' => 'izin:keuangan.transaksi.lihat']);
        $routes->get('keuangan/transaksi/bukti/(:num)', 'TransaksiKeuanganHomeController::bukti/$1', ['filter' => 'izin:keuangan.transaksi.lihat']);
        $routes->post('keuangan/transaksi/simpan', 'TransaksiKeuanganHomeController::simpan', ['filter' => 'izin:keuangan.transaksi.tambah']);
        $routes->post('keuangan/transaksi/hapus/(:num)', 'TransaksiKeuanganHomeController::hapus/$1', ['filter' => 'izin:keuangan.transaksi.hapus']);
        $routes->get('keuangan/kategori', 'KategoriKeuanganHomeController::index', ['filter' => 'izin:keuangan.kategori.lihat']);
        $routes->get('keuangan/kategori/data', 'KategoriKeuanganHomeController::data', ['filter' => 'izin:keuangan.kategori.lihat']);
        $routes->post('keuangan/kategori/simpan', 'KategoriKeuanganHomeController::simpanKategori', ['filter' => 'izin:keuangan.kategori.ubah']);
        $routes->post('keuangan/subkategori/simpan', 'KategoriKeuanganHomeController::simpanSubkategori', ['filter' => 'izin:keuangan.kategori.ubah']);
        $routes->post('keuangan/master/status/(:segment)/(:num)', 'KategoriKeuanganHomeController::status/$1/$2', ['filter' => 'izin:keuangan.kategori.ubah']);

        // Modul Saku Baiman HOME: terintegrasi dengan autentikasi dan hak akses ATLAS.
        $routes->get('saku-baiman', 'DashboardKeuanganController::index', ['filter' => 'izin:keuangan.dashboard.lihat']);

        // Transaksi.
        $routes->get('saku-baiman/transaksi', 'TransaksiKeuanganController::index', ['filter' => 'izin:keuangan.transaksi.lihat']);
        $routes->get('saku-baiman/transaksi/quick-data', 'TransaksiKeuanganController::quickData', ['filter' => 'izin:keuangan.transaksi.tambah']);
        $routes->post('saku-baiman/transaksi/quick-store', 'TransaksiKeuanganController::quickStore', ['filter' => 'izin:keuangan.transaksi.tambah']);
        $routes->get('saku-baiman/transaksi/tambah', 'TransaksiKeuanganController::create', ['filter' => 'izin:keuangan.transaksi.tambah']);
        $routes->get('saku-baiman/transaksi/(:num)/edit', 'TransaksiKeuanganController::edit/$1', ['filter' => 'izin:keuangan.transaksi.ubah']);
        $routes->get('saku-baiman/transaksi/(:num)', 'TransaksiKeuanganController::show/$1', ['filter' => 'izin:keuangan.transaksi.lihat']);
        $routes->get('saku-baiman/transaksi/(:num)/bukti', 'TransaksiKeuanganController::receipt/$1', ['filter' => 'izin:keuangan.transaksi.lihat']);
        $routes->post('saku-baiman/transaksi', 'TransaksiKeuanganController::store', ['filter' => 'izin:keuangan.transaksi.tambah']);
        $routes->post('saku-baiman/transaksi/(:num)', 'TransaksiKeuanganController::update/$1', ['filter' => 'izin:keuangan.transaksi.ubah']);
        $routes->post('saku-baiman/transaksi/(:num)/hapus', 'TransaksiKeuanganController::delete/$1', ['filter' => 'izin:keuangan.transaksi.hapus']);
        $routes->post('saku-baiman/transaksi/(:num)/batalkan', 'TransaksiKeuanganController::cancelRecurring/$1', ['filter' => 'izin:keuangan.transaksi.batalkan']);

        // Kategori dan subkategori.
        $routes->get('saku-baiman/kategori', 'KategoriKeuanganController::index', ['filter' => 'izin:keuangan.kategori.lihat']);
        $routes->post('saku-baiman/kategori', 'KategoriKeuanganController::storeCategory', ['filter' => 'izin:keuangan.kategori.tambah']);
        $routes->post('saku-baiman/kategori/(:num)/ubah', 'KategoriKeuanganController::updateCategory/$1', ['filter' => 'izin:keuangan.kategori.ubah']);
        $routes->post('saku-baiman/kategori/(:num)/hapus', 'KategoriKeuanganController::deleteCategory/$1', ['filter' => 'izin:keuangan.kategori.hapus']);
        $routes->post('saku-baiman/kategori/(:num)/status', 'KategoriKeuanganController::toggleCategory/$1', ['filter' => 'izin:keuangan.kategori.status']);
        $routes->post('saku-baiman/subkategori', 'KategoriKeuanganController::storeSubcategory', ['filter' => 'izin:keuangan.kategori.tambah']);
        $routes->post('saku-baiman/subkategori/(:num)/ubah', 'KategoriKeuanganController::updateSubcategory/$1', ['filter' => 'izin:keuangan.kategori.ubah']);
        $routes->post('saku-baiman/subkategori/(:num)/hapus', 'KategoriKeuanganController::deleteSubcategory/$1', ['filter' => 'izin:keuangan.kategori.hapus']);
        $routes->post('saku-baiman/subkategori/(:num)/status', 'KategoriKeuanganController::toggleSubcategory/$1', ['filter' => 'izin:keuangan.kategori.status']);

        // Anggaran dan tabungan.
        $routes->get('saku-baiman/anggaran', 'AnggaranKeuanganController::index', ['filter' => 'izin:keuangan.anggaran.lihat']);
        $routes->post('saku-baiman/anggaran', 'AnggaranKeuanganController::store', ['filter' => 'izin:keuangan.anggaran.ubah']);
        $routes->get('saku-baiman/tabungan', 'TabunganKeuanganController::index', ['filter' => 'izin:keuangan.tabungan.lihat']);
        $routes->post('saku-baiman/tabungan', 'TabunganKeuanganController::store', ['filter' => 'izin:keuangan.tabungan.tambah']);
        $routes->post('saku-baiman/tabungan/(:num)', 'TabunganKeuanganController::update/$1', ['filter' => 'izin:keuangan.tabungan.ubah']);
        $routes->post('saku-baiman/tabungan/(:num)/hapus', 'TabunganKeuanganController::delete/$1', ['filter' => 'izin:keuangan.tabungan.hapus']);

        // Pemasukan dan pengeluaran tetap.
        $routes->get('saku-baiman/pemasukan-tetap', 'PemasukanTetapController::index', ['filter' => 'izin:keuangan.pemasukan_tetap.lihat']);
        $routes->post('saku-baiman/pemasukan-tetap', 'PemasukanTetapController::store', ['filter' => 'izin:keuangan.pemasukan_tetap.tambah']);
        $routes->post('saku-baiman/pemasukan-tetap/(:num)', 'PemasukanTetapController::update/$1', ['filter' => 'izin:keuangan.pemasukan_tetap.ubah']);
        $routes->post('saku-baiman/pemasukan-tetap/(:num)/status', 'PemasukanTetapController::toggle/$1', ['filter' => 'izin:keuangan.pemasukan_tetap.ubah']);
        $routes->post('saku-baiman/pemasukan-tetap/(:num)/hapus', 'PemasukanTetapController::delete/$1', ['filter' => 'izin:keuangan.pemasukan_tetap.hapus']);
        $routes->post('saku-baiman/pemasukan-tetap/penerimaan/(:num)', 'PemasukanTetapController::receive/$1', ['filter' => 'izin:keuangan.pemasukan_tetap.terima']);
        $routes->post('saku-baiman/pemasukan-tetap/penerimaan/(:num)/batal', 'PemasukanTetapController::cancelReceipt/$1', ['filter' => 'izin:keuangan.pemasukan_tetap.batalkan_penerimaan']);
        $routes->get('saku-baiman/pengeluaran-tetap', 'PengeluaranTetapController::index', ['filter' => 'izin:keuangan.pengeluaran_tetap.lihat']);
        $routes->post('saku-baiman/pengeluaran-tetap', 'PengeluaranTetapController::store', ['filter' => 'izin:keuangan.pengeluaran_tetap.tambah']);
        $routes->post('saku-baiman/pengeluaran-tetap/(:num)', 'PengeluaranTetapController::update/$1', ['filter' => 'izin:keuangan.pengeluaran_tetap.ubah']);
        $routes->post('saku-baiman/pengeluaran-tetap/(:num)/status', 'PengeluaranTetapController::toggle/$1', ['filter' => 'izin:keuangan.pengeluaran_tetap.ubah']);
        $routes->post('saku-baiman/pengeluaran-tetap/(:num)/hapus', 'PengeluaranTetapController::delete/$1', ['filter' => 'izin:keuangan.pengeluaran_tetap.hapus']);
        $routes->post('saku-baiman/pengeluaran-tetap/pembayaran/(:num)', 'PengeluaranTetapController::pay/$1', ['filter' => 'izin:keuangan.pengeluaran_tetap.bayar']);
        $routes->post('saku-baiman/pengeluaran-tetap/pembayaran/(:num)/batal', 'PengeluaranTetapController::cancelPayment/$1', ['filter' => 'izin:keuangan.pengeluaran_tetap.batalkan_pembayaran']);

        // Rekening dan rekonsiliasi saldo.
        $routes->get('saku-baiman/rekening', 'RekeningKeuanganController::index', ['filter' => 'izin:keuangan.rekening.lihat']);
        $routes->post('saku-baiman/rekening', 'RekeningKeuanganController::save', ['filter' => 'izin:keuangan.rekening.ubah']);
        $routes->post('saku-baiman/rekening/rekonsiliasi', 'RekeningKeuanganController::saveReconciliation', ['filter' => 'izin:keuangan.rekening.ubah']);
        $routes->get('saku-baiman/rekening/rekonsiliasi/detail', 'RekonsiliasiKeuanganController::index', ['filter' => 'izin:keuangan.rekening.rekonsiliasi.lihat']);
        $routes->post('saku-baiman/rekening/rekonsiliasi/detail', 'RekonsiliasiKeuanganController::store', ['filter' => 'izin:keuangan.rekening.rekonsiliasi.ubah']);

        // Penutupan buku.
        $routes->get('saku-baiman/penutupan-buku', 'PenutupanBukuController::index', ['filter' => 'izin:keuangan.penutupan.lihat']);
        $routes->post('saku-baiman/penutupan-buku/tutup', 'PenutupanBukuController::close', ['filter' => 'izin:keuangan.penutupan.tutup']);
        $routes->post('saku-baiman/penutupan-buku/buka-kembali', 'PenutupanBukuController::reopen', ['filter' => 'izin:keuangan.penutupan.buka_kembali']);

        // Laporan.
        $routes->get('saku-baiman/laporan', 'LaporanKeuanganController::monthly', ['filter' => 'izin:keuangan.laporan.lihat']);
        $routes->get('saku-baiman/laporan/tahunan', 'LaporanKeuanganController::annual', ['filter' => 'izin:keuangan.laporan.lihat']);
        $routes->get('saku-baiman/laporan/pdf', 'LaporanKeuanganController::exportPdf', ['filter' => 'izin:keuangan.laporan.ekspor_pdf']);
        $routes->get('saku-baiman/laporan/excel', 'LaporanKeuanganController::exportXlsx', ['filter' => 'izin:keuangan.laporan.ekspor_excel']);
        $routes->get('saku-baiman/laporan/tahunan/pdf', 'LaporanKeuanganController::exportAnnualPdf', ['filter' => 'izin:keuangan.laporan.ekspor_pdf']);
        $routes->get('saku-baiman/laporan/tahunan/excel', 'LaporanKeuanganController::exportAnnualXlsx', ['filter' => 'izin:keuangan.laporan.ekspor_excel']);

        // Rekap publik memakai kata sandi tersendiri, tanpa login workspace.
        // Rute rekap ditempatkan di luar grup HOME pada bagian rute publik.

        // Modul Rapor Anak HOME.
        $routes->get('rapor', 'RaporAnakController::index', ['filter' => 'izin:rapor.lihat']);
        $routes->get('rapor/kelola', 'RaporAnakController::kelola', ['filter' => 'izin:rapor.lihat']);
        $routes->get('rapor/data', 'RaporAnakController::data', ['filter' => 'izin:rapor.lihat']);
        $routes->get('rapor/analisis/opsi', 'RaporAnakController::opsiAnalisis', ['filter' => 'izin:rapor.lihat']);
        $routes->get('rapor/analisis/data', 'RaporAnakController::analisis', ['filter' => 'izin:rapor.lihat']);
        $routes->get('rapor/analisis/tren-anak', 'RaporAnakController::trenNilaiAnak', ['filter' => 'izin:rapor.lihat']);
        $routes->get('rapor/sekolah/(:num)/kelas', 'RaporAnakController::kelas/$1', ['filter' => 'izin:rapor.lihat']);
        $routes->get('rapor/sekolah/(:num)/data', 'RaporAnakController::dataSekolah/$1', ['filter' => 'izin:rapor.lihat']);
        $routes->get('rapor/anak/(:num)/riwayat', 'RaporAnakController::riwayatAnak/$1', ['filter' => 'izin:rapor.lihat']);
        $routes->get('rapor/riwayat/(:num)/nilai', 'RaporAnakController::nilai/$1', ['filter' => 'izin:rapor.nilai.lihat']);
        $routes->post('rapor/anak/simpan', 'RaporAnakController::simpanAnak', ['filter' => 'izin:rapor.anak.tambah,rapor.anak.ubah']);
        $routes->post('rapor/(:segment)/(:num)/status', 'RaporAnakController::ubahStatus/$1/$2', ['filter' => 'izin:rapor.status']);
        $routes->post('rapor/sekolah/simpan', 'RaporAnakController::simpanSekolah', ['filter' => 'izin:rapor.sekolah.tambah,rapor.sekolah.ubah']);
        $routes->post('rapor/kelas/simpan', 'RaporAnakController::simpanKelas', ['filter' => 'izin:rapor.kelas.tambah,rapor.kelas.ubah']);
        $routes->post('rapor/mata-pelajaran/simpan', 'RaporAnakController::simpanMataPelajaran', ['filter' => 'izin:rapor.mata_pelajaran.tambah,rapor.mata_pelajaran.ubah']);
        $routes->post('rapor/tahun-ajaran/simpan', 'RaporAnakController::simpanTahunAjaran', ['filter' => 'izin:rapor.tahun_ajaran.tambah,rapor.tahun_ajaran.ubah']);
        $routes->post('rapor/riwayat/simpan', 'RaporAnakController::simpanRiwayat', ['filter' => 'izin:rapor.nilai.ubah']);
        $routes->post('rapor/riwayat/(:num)/nilai', 'RaporAnakController::simpanNilai/$1', ['filter' => 'izin:rapor.nilai.ubah']);

        // Modul Daftar Belanja Bulanan HOME hasil adaptasi Saku Baiman.
        $routes->get('daftar-belanja', 'DaftarBelanjaHomeController::index', ['filter' => 'izin:belanja.lihat']);
        $routes->post('daftar-belanja/buka-kunci', 'DaftarBelanjaHomeController::bukaKunci', ['filter' => 'izin:belanja.buka_kunci']);
        $routes->post('daftar-belanja/kunci', 'DaftarBelanjaHomeController::kunci', ['filter' => 'izin:belanja.kunci']);
        $routes->post('daftar-belanja/status/(:num)', 'DaftarBelanjaHomeController::status/$1', ['filter' => 'izin:belanja.ubah']);
        $routes->post('daftar-belanja/item/(:num)', 'DaftarBelanjaHomeController::ubahItem/$1', ['filter' => 'izin:belanja.ubah']);
        $routes->post('daftar-belanja/produk/simpan', 'DaftarBelanjaHomeController::simpanProduk', ['filter' => 'izin:belanja.tambah,belanja.ubah']);
        $routes->post('daftar-belanja/produk/(:num)', 'DaftarBelanjaHomeController::nonaktifkanProduk/$1', ['filter' => 'izin:belanja.hapus']);
        $routes->post('daftar-belanja/urutkan', 'DaftarBelanjaHomeController::urutkan', ['filter' => 'izin:belanja.ubah']);
    });


    // Setiap area memerlukan sesi workspace yang sesuai dan validasi keanggotaan.
    $routes->get('home', 'WorkspaceAreaController::home', ['filter' => ['workspace:HOME', 'izin:beranda.lihat']]);
    $routes->get('office', 'WorkspaceAreaController::office', ['filter' => ['workspace:OFFICE', 'izin:beranda.lihat']]);
});
