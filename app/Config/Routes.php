<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Halaman autentikasi.
$routes->get('masuk', 'AuthController::masuk', ['as' => 'masuk']);
$routes->post('masuk', 'AuthController::prosesMasuk');
$routes->post('keluar', 'AuthController::keluar', ['filter' => 'autentikasi']);

// Area yang hanya dapat diakses setelah login.
$routes->group('', ['filter' => 'autentikasi'], static function (RouteCollection $routes): void {
    $routes->get('/', 'Home::index', ['as' => 'beranda']);
    $routes->get('workspace', 'WorkspaceController::index', ['as' => 'workspace']);
    $routes->post('workspace/pilih', 'WorkspaceController::pilih');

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

    // Setiap area memerlukan sesi workspace yang sesuai dan validasi keanggotaan.
    $routes->get('home', 'WorkspaceAreaController::home', ['filter' => ['workspace:HOME', 'izin:beranda.lihat']]);
    $routes->get('office', 'WorkspaceAreaController::office', ['filter' => ['workspace:OFFICE', 'izin:beranda.lihat']]);
});
