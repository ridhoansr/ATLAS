<?php

namespace App\Controllers;

use App\Models\TugasModel;
use App\Libraries\LayananHierarkiTugas;

class TugasPublikController extends BaseController
{
    /**
     * Halaman publik hanya menampilkan data tugas PUBLIK dari OFFICE.
     * Tidak memuat nama petugas, catatan internal, atau histori internal.
     */
    public function index()
    {
        $workspace = db_connect()->table('workspace')
            ->where('kode_workspace', 'OFFICE')
            ->where('status_aktif', 1)->get()->getRowArray();

        $data = $workspace
            ? (new TugasModel())->daftarPublik((int) $workspace['id'])
            : [];

        $layanan = new LayananHierarkiTugas();
        foreach ($data as &$tugas) {
            $tugas['ringkasan'] = $layanan->ringkasan((int) $tugas['id'], (int) ($workspace['id'] ?? 0));
        }
        unset($tugas);

        return view('atlas/tugas/publik', [
            'judul' => 'Informasi Progres Tugas',
            'daftarTugas' => $data,
        ]);
    }
}
