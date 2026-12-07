<?php

namespace App\Controllers;

class Home extends BaseController
{
    /**
     * Menampilkan halaman awal ATLAS.
     */
    public function index(): string
    {
        return view('atlas/beranda', [
            'judul' => 'Beranda',
            'namaAplikasi' => 'ATLAS',
            'kepanjangan' => 'Adaptive Task, Life & Activity System',
        ]);
    }
}
