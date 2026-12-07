<?php

// Memuat autoloader Composer dari folder utama ATLAS
require dirname(__DIR__) . '/vendor/autoload.php';

// Memuat konfigurasi lokasi aplikasi
require dirname(__DIR__) . '/app/Config/Paths.php';

$paths = new Config\Paths();

// Memuat sistem CodeIgniter
require $paths->systemDirectory . '/Boot.php';

// Inisialisasi aplikasi
CodeIgniter\Boot::bootWeb($paths);

// Pengujian koneksi database
try {
    $db = \Config\Database::connect();
    $db->initialize();

    echo '<h3>KONEKSI DATABASE BERHASIL</h3>';
    echo 'Database: ' . esc($db->database) . '<br>';
    echo 'Driver: ' . esc($db->DBDriver);

} catch (\Throwable $e) {
    echo '<h3>KONEKSI DATABASE GAGAL</h3>';
    echo esc($e->getMessage());
}
