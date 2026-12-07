<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DataHakAksesAwal extends Seeder
{
    public function run()
    {
        $w = $this->db->table('workspace')->get()->getResultArray();
        $katalog = [
            'HOME' => [
                ['beranda.lihat', 'Melihat Beranda', 'Beranda', 10],
                ['agenda.lihat', 'Melihat Agenda', 'Agenda', 20],
                ['agenda.tambah', 'Menambah Agenda', 'Agenda', 21],
                ['agenda.ubah', 'Mengubah Agenda', 'Agenda', 22],
                ['agenda.hapus', 'Menghapus Agenda', 'Agenda', 23],
                ['tugas.lihat', 'Melihat Tugas', 'Tugas', 30],
                ['tugas.tambah', 'Menambah Tugas', 'Tugas', 31],
                ['tugas.ubah', 'Mengubah Tugas', 'Tugas', 32],
                ['tugas.hapus', 'Menghapus Tugas', 'Tugas', 33],
                ['keuangan.lihat', 'Melihat Keuangan', 'Keuangan', 40],
                ['keuangan.tambah', 'Menambah Transaksi', 'Keuangan', 41],
                ['keuangan.ubah', 'Mengubah Transaksi', 'Keuangan', 42],
                ['keuangan.hapus', 'Menghapus Transaksi', 'Keuangan', 43],
            ],
            'OFFICE' => [
                ['beranda.lihat', 'Melihat Beranda', 'Beranda', 10],
                ['agenda.lihat', 'Melihat Agenda', 'Agenda', 20],
                ['agenda.tambah', 'Menambah Agenda', 'Agenda', 21],
                ['agenda.ubah', 'Mengubah Agenda', 'Agenda', 22],
                ['agenda.hapus', 'Menghapus Agenda', 'Agenda', 23],
                ['proyek.lihat', 'Melihat Proyek', 'Proyek', 30],
                ['proyek.tambah', 'Menambah Proyek', 'Proyek', 31],
                ['proyek.ubah', 'Mengubah Proyek', 'Proyek', 32],
                ['proyek.hapus', 'Menghapus Proyek', 'Proyek', 33],
                ['dokumen.lihat', 'Melihat Dokumen', 'Dokumen', 40],
                ['dokumen.unggah', 'Mengunggah Dokumen', 'Dokumen', 41],
                ['dokumen.ubah', 'Mengubah Dokumen', 'Dokumen', 42],
                ['dokumen.hapus', 'Menghapus Dokumen', 'Dokumen', 43],
            ],
        ];

        foreach ($w as $workspace) {
            $daftar = $katalog[$workspace['kode_workspace']] ?? [];
            foreach ($daftar as $izin) {
                $sudahAda = $this->db->table('hak_akses')
                    ->where('workspace_id', $workspace['id'])
                    ->where('kode_hak_akses', $izin[0])->countAllResults();
                if ($sudahAda === 0) {
                    $this->db->table('hak_akses')->insert([
                        'workspace_id' => $workspace['id'],
                        'kode_hak_akses' => $izin[0],
                        'nama_hak_akses' => $izin[1],
                        'modul' => $izin[2],
                        'urutan' => $izin[3],
                        'dibuat_pada' => date('Y-m-d H:i:s'),
                    ]);
                }
            }
        }

        // Hak dasar beranda diberikan kepada ADMIN dan PENGGUNA; PEMILIK selalu memiliki akses penuh.
        $peran = $this->db->table('peran')->whereIn('kode_peran', ['ADMIN', 'PENGGUNA'])->get()->getResultArray();
        $izinBeranda = $this->db->table('hak_akses')->where('kode_hak_akses', 'beranda.lihat')->get()->getResultArray();
        foreach ($peran as $r) {
            foreach ($izinBeranda as $izin) {
                $ada = $this->db->table('peran_hak_akses')->where('peran_id', $r['id'])->where('hak_akses_id', $izin['id'])->countAllResults();
                if ($ada === 0) {
                    $this->db->table('peran_hak_akses')->insert([
                        'peran_id' => $r['id'],
                        'hak_akses_id' => $izin['id'],
                        'dibuat_pada' => date('Y-m-d H:i:s'),
                    ]);
                }
            }
        }
    }
}
