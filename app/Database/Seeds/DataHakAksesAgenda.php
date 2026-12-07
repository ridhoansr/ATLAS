<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DataHakAksesAgenda extends Seeder
{
    public function run()
    {
        // Katalog izin Modul Agenda khusus workspace OFFICE.
        $workspace = $this->db->table('workspace')
            ->where('kode_workspace', 'OFFICE')
            ->get()->getRowArray();

        if (!$workspace) {
            throw new \RuntimeException('Workspace OFFICE belum tersedia.');
        }

        $izin = [
            ['agenda.lihat', 'Melihat Agenda', 'Agenda', 20],
            ['agenda.tambah', 'Menambah Agenda', 'Agenda', 21],
            ['agenda.ubah', 'Mengubah Agenda', 'Agenda', 22],
            ['agenda.hapus', 'Menghapus Agenda', 'Agenda', 23],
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
