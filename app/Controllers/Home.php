<?php

namespace App\Controllers;

class Home extends BaseController
{
    /**
     * Mengarahkan pengguna ke workspace yang telah dipilih.
     */
    public function index()
    {
        $kode = strtoupper((string) session()->get('workspace_kode'));

        if ($kode === 'HOME') {
            return redirect()->to(site_url('home'));
        }

        if ($kode === 'OFFICE') {
            return redirect()->to(site_url('office'));
        }

        return redirect()->to(site_url('workspace'));
    }
}
