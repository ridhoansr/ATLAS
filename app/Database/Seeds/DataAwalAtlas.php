<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DataAwalAtlas extends Seeder
{
    public function run()
    {
        // Data awal workspace ATLAS.
        $workspace = $this->db->table('workspace');
        $workspace->insertBatch([
            [
                'kode_workspace' => 'HOME',
                'nama_workspace' => 'Home Workspace',
                'keterangan' => 'Ruang kerja untuk kehidupan pribadi dan rumah tangga.',
                'status_aktif' => 1,
            ],
            [
                'kode_workspace' => 'OFFICE',
                'nama_workspace' => 'Office Workspace',
                'keterangan' => 'Ruang kerja untuk aktivitas kantor dan produktivitas.',
                'status_aktif' => 1,
            ],
        ]);

        // Peran diberikan pada pengguna di masing-masing workspace.
        $this->db->table('peran')->insertBatch([
            [
                'kode_peran' => 'PEMILIK',
                'nama_peran' => 'Pemilik',
                'keterangan' => 'Pemilik utama aplikasi ATLAS.',
            ],
            [
                'kode_peran' => 'ADMIN',
                'nama_peran' => 'Administrator',
                'keterangan' => 'Mengelola data dan pengaturan workspace.',
            ],
            [
                'kode_peran' => 'PENGGUNA',
                'nama_peran' => 'Pengguna',
                'keterangan' => 'Menggunakan fitur sesuai hak akses.',
            ],
        ]);

        // Pengaturan dasar aplikasi.
        $this->db->table('pengaturan_aplikasi')->insertBatch([
            [
                'kunci_pengaturan' => 'nama_aplikasi',
                'nilai_pengaturan' => 'ATLAS',
                'kelompok_pengaturan' => 'identitas',
            ],
            [
                'kunci_pengaturan' => 'kepanjangan_aplikasi',
                'nilai_pengaturan' => 'Adaptive Task, Life & Activity System',
                'kelompok_pengaturan' => 'identitas',
            ],
            [
                'kunci_pengaturan' => 'zona_waktu',
                'nilai_pengaturan' => 'Asia/Jakarta',
                'kelompok_pengaturan' => 'sistem',
            ],
        ]);
    }
}
