<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DataHakAksesRaporAnak extends Seeder
{
    public function run()
    {
        $workspace = $this->db->table('workspace')
            ->where('kode_workspace', 'HOME')
            ->get()->getRowArray();

        if (!$workspace) {
            throw new \RuntimeException('Workspace HOME belum tersedia. Jalankan seeder inti ATLAS terlebih dahulu.');
        }

        $daftar = [
            ['rapor.lihat', 'Melihat Rapor Anak', 80],
            ['rapor.tambah', 'Menambah Data Rapor Anak', 81],
            ['rapor.ubah', 'Mengubah Data Rapor Anak', 82],
            ['rapor.hapus', 'Menghapus Data Rapor Anak', 83],
        ];

        foreach ($daftar as [$kode, $nama, $urutan]) {
            $ada = $this->db->table('hak_akses')
                ->where('workspace_id', $workspace['id'])
                ->where('kode_hak_akses', $kode)
                ->countAllResults();

            if ($ada === 0) {
                $this->db->table('hak_akses')->insert([
                    'workspace_id' => $workspace['id'],
                    'kode_hak_akses' => $kode,
                    'nama_hak_akses' => $nama,
                    'modul' => 'Rapor Anak',
                    'urutan' => $urutan,
                    'dibuat_pada' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }
}
