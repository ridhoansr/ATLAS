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

    // Setiap area memerlukan sesi workspace yang sesuai dan validasi keanggotaan.
    $routes->get('home', 'WorkspaceAreaController::home', ['filter' => 'workspace:HOME']);
    $routes->get('office', 'WorkspaceAreaController::office', ['filter' => 'workspace:OFFICE']);
});
