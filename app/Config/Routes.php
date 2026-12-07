<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Halaman utama ATLAS.
$routes->get('/', 'Home::index', ['as' => 'beranda']);
