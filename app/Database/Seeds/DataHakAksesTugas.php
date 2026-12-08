<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DataHakAksesTugas extends Seeder
{
    public function run()
    {
        // Katalog izin Modul Tugas dan Master Petugas khusus OFFICE.
        $workspace = $this->db->table('workspace')
            ->where('kode_workspace', 'OFFICE')
            ->get()->getRowArray();

        if (!$workspace) {
            throw new \RuntimeException('Workspace OFFICE belum tersedia.');
        }

        $izin = [
            ['tugas.lihat', 'Melihat Tugas', 'Tugas', 30],
            ['tugas.tambah', 'Menambah Tugas', 'Tugas', 31],
            ['tugas.ubah', 'Mengubah Tugas', 'Tugas', 32],
            ['tugas.hapus', 'Menghapus Tugas', 'Tugas', 33],
            ['petugas.lihat', 'Melihat Master Petugas', 'Master Petugas', 40],
            ['petugas.tambah', 'Menambah Petugas', 'Master Petugas', 41],
            ['petugas.ubah', 'Mengubah Petugas', 'Master Petugas', 42],
            ['petugas.nonaktifkan', 'Menonaktifkan Petugas', 'Master Petugas', 43],
        ];

        foreach ($izin as $item) {
            $ada = $this->db->table('hak_akses')
                ->where('workspace_id', $workspace['id'])
                ->where('kode_hak_akses', $item[0])
                ->countAllResults();

            if ($ada === 0) {
                $this->db->table('hak_akses')->insert([
                    'workspace_id' => $workspace['id'],
                    'kode_hak_akses' => $item[0],
                    'nama_hak_akses' => $item[1],
                    'modul' => $item[2],
                    'urutan' => $item[3],
                    'dibuat_pada' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }
}
