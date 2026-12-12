<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Halaman publik baca-saja tanpa autentikasi.
$routes->get('agenda', 'AgendaPublikController::index', ['as' => 'agenda-publik']);
$routes->get('agenda/hari-libur', 'AgendaPublikController::dataHariLibur', ['as' => 'agenda-publik-hari-libur']);
$routes->get('tugas', 'TugasPublikController::index', ['as' => 'tugas-publik']);

// Halaman autentikasi.
$routes->get('masuk', 'AuthController::masuk', ['as' => 'masuk']);
$routes->post('masuk', 'AuthController::prosesMasuk');
$routes->post('keluar', 'AuthController::keluar', ['filter' => 'autentikasi']);

// Area yang hanya dapat diakses setelah login.
$routes->group('', ['filter' => 'autentikasi'], static function (RouteCollection $routes): void {
    $routes->get('/', 'Home::index', ['as' => 'beranda']);
    $routes->get('workspace', 'WorkspaceController::index', ['as' => 'workspace']);
    $routes->post('workspace/pilih', 'WorkspaceController::pilih');
    $routes->post('workspace/ganti', 'WorkspaceController::ganti');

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
        $routes->get('notifikasi/data', 'NotifikasiController::data');
        $routes->get('notifikasi/jumlah', 'NotifikasiController::jumlah');
        $routes->post('notifikasi/(:num)/baca', 'NotifikasiController::baca/$1');
        $routes->post('notifikasi/baca-semua', 'NotifikasiController::bacaSemua');

        // Master jenis agenda OFFICE.
        $routes->get('agenda/jenis', 'JenisAgendaController::index', ['filter' => 'izin:agenda.lihat']);
        $routes->get('agenda/jenis/data', 'JenisAgendaController::daftar', ['filter' => 'izin:agenda.lihat']);
        $routes->post('agenda/jenis/simpan', 'JenisAgendaController::simpan');
        $routes->post('agenda/jenis/(:num)/hapus', 'JenisAgendaController::hapus/$1');
        $routes->post('agenda/jenis/(:num)/status', 'JenisAgendaController::ubahStatus/$1');

        // Modul Saving OFFICE: pencatatan kas, kategori, transaksi, dan tutup buku.
        $routes->get('saving', 'SavingController::index', ['filter' => 'izin:saving.lihat']);
        $routes->get('saving/data', 'SavingController::data', ['filter' => 'izin:saving.lihat']);
        $routes->post('saving/kategori', 'SavingController::kategori', ['filter' => 'izin:saving.tambah']);
        $routes->post('saving/kategori/(:num)/saldo-awal', 'SavingController::saldoAwal/$1', ['filter' => 'izin:saving.ubah']);
        $routes->post('saving/transaksi', 'SavingController::transaksi', ['filter' => 'izin:saving.tambah']);
        $routes->post('saving/transaksi/(:num)/hapus', 'SavingController::hapusTransaksi/$1', ['filter' => 'izin:saving.hapus']);
        $routes->post('saving/tutup-buku', 'SavingController::tutupBuku', ['filter' => 'izin:saving.tutup_buku']);

        // Modul Agenda OFFICE.
        $routes->get('agenda/arsip', 'AgendaController::arsip', ['filter' => 'izin:agenda.lihat']);
        $routes->get('agenda/arsip/data', 'AgendaController::dataArsip', ['filter' => 'izin:agenda.lihat']);
        $routes->post('agenda/arsip/(:num)/pulihkan', 'AgendaController::pulihkan/$1', ['filter' => 'izin:agenda.hapus']);
        $routes->get('agenda', 'AgendaController::index', ['filter' => 'izin:agenda.lihat']);
        $routes->get('agenda/hari-libur', 'HariLiburController::data', ['filter' => 'izin:agenda.lihat']);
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
        $routes->post('petugas/simpan', 'PetugasController::simpan');
        $routes->post('petugas/(:num)/status', 'PetugasController::ubahStatus/$1', ['filter' => 'izin:petugas.nonaktifkan']);

        $routes->get('tugas', 'TugasController::index', ['filter' => 'izin:tugas.lihat']);
        $routes->get('tugas/data', 'TugasController::daftar', ['filter' => 'izin:tugas.lihat']);
        $routes->post('tugas/simpan', 'TugasController::simpan');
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
    });

    // Modul HOME: keuangan pribadi dan rumah tangga.
    $routes->group('home', ['filter' => 'workspace:HOME'], static function (RouteCollection $routes): void {
        $routes->get('keuangan', 'KeuanganHomeController::index', ['filter' => 'izin:keuangan.lihat']);
        $routes->get('keuangan/data', 'KeuanganHomeController::data', ['filter' => 'izin:keuangan.lihat']);
        $routes->get('keuangan/transaksi', 'TransaksiKeuanganHomeController::index', ['filter' => 'izin:keuangan.lihat']);
        $routes->get('keuangan/transaksi/data', 'TransaksiKeuanganHomeController::data', ['filter' => 'izin:keuangan.lihat']);
        $routes->get('keuangan/transaksi/tambah', 'TransaksiKeuanganHomeController::tambah', ['filter' => 'izin:keuangan.tambah']);
        $routes->get('keuangan/transaksi/(:num)/edit', 'TransaksiKeuanganHomeController::edit/$1', ['filter' => 'izin:keuangan.ubah']);
        $routes->get('keuangan/transaksi/rincian/(:num)', 'TransaksiKeuanganHomeController::halamanDetail/$1', ['filter' => 'izin:keuangan.lihat']);
        $routes->get('keuangan/transaksi/formulir', 'TransaksiKeuanganHomeController::formulir');
        $routes->get('keuangan/transaksi/detail/(:num)', 'TransaksiKeuanganHomeController::detail/$1', ['filter' => 'izin:keuangan.lihat']);
        $routes->get('keuangan/transaksi/bukti/(:num)', 'TransaksiKeuanganHomeController::bukti/$1', ['filter' => 'izin:keuangan.lihat']);
        $routes->post('keuangan/transaksi/simpan', 'TransaksiKeuanganHomeController::simpan');
        $routes->post('keuangan/transaksi/hapus/(:num)', 'TransaksiKeuanganHomeController::hapus/$1', ['filter' => 'izin:keuangan.hapus']);
        $routes->get('keuangan/kategori', 'KategoriKeuanganHomeController::index', ['filter' => 'izin:keuangan.lihat']);
        $routes->get('keuangan/kategori/data', 'KategoriKeuanganHomeController::data', ['filter' => 'izin:keuangan.lihat']);
        $routes->post('keuangan/kategori/simpan', 'KategoriKeuanganHomeController::simpanKategori', ['filter' => 'izin:keuangan.ubah']);
        $routes->post('keuangan/subkategori/simpan', 'KategoriKeuanganHomeController::simpanSubkategori', ['filter' => 'izin:keuangan.ubah']);
        $routes->post('keuangan/master/status/(:segment)/(:num)', 'KategoriKeuanganHomeController::status/$1/$2', ['filter' => 'izin:keuangan.ubah']);

        // Modul Daftar Belanja Bulanan HOME hasil adaptasi Saku Baiman.
        $routes->get('daftar-belanja', 'DaftarBelanjaHomeController::index', ['filter' => 'izin:belanja.lihat']);
        $routes->post('daftar-belanja/buka-kunci', 'DaftarBelanjaHomeController::bukaKunci', ['filter' => 'izin:belanja.ubah']);
        $routes->post('daftar-belanja/kunci', 'DaftarBelanjaHomeController::kunci', ['filter' => 'izin:belanja.lihat']);
        $routes->post('daftar-belanja/status/(:num)', 'DaftarBelanjaHomeController::status/$1', ['filter' => 'izin:belanja.ubah']);
        $routes->post('daftar-belanja/item/(:num)', 'DaftarBelanjaHomeController::ubahItem/$1', ['filter' => 'izin:belanja.ubah']);
        $routes->post('daftar-belanja/produk/simpan', 'DaftarBelanjaHomeController::simpanProduk', ['filter' => 'izin:belanja.tambah']);
        $routes->post('daftar-belanja/produk/(:num)', 'DaftarBelanjaHomeController::nonaktifkanProduk/$1', ['filter' => 'izin:belanja.hapus']);
        $routes->post('daftar-belanja/urutkan', 'DaftarBelanjaHomeController::urutkan', ['filter' => 'izin:belanja.ubah']);
    });

    // Setiap area memerlukan sesi workspace yang sesuai dan validasi keanggotaan.
    $routes->get('home', 'WorkspaceAreaController::home', ['filter' => ['workspace:HOME', 'izin:beranda.lihat']]);
    $routes->get('office', 'WorkspaceAreaController::office', ['filter' => ['workspace:OFFICE', 'izin:beranda.lihat']]);
});
