<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Melengkapi katalog hak akses workspace OFFICE.
 * Seeder aman dijalankan berulang kali dan tidak mengubah penugasan izin peran.
 */
class DataHakAksesOfficeLengkap extends Seeder
{
    public function run()
    {
        $workspace = $this->db->table('workspace')
            ->where('kode_workspace', 'OFFICE')
            ->get()->getRowArray();

        if (!$workspace) {
            throw new \RuntimeException('Workspace OFFICE belum tersedia.');
        }

        $daftar = [
            ['agenda.lihat', 'Melihat Agenda', 'Agenda', 20],
            ['agenda.tambah', 'Menambah Agenda dan Jenis Agenda', 'Agenda', 21],
            ['agenda.ubah', 'Mengubah Agenda dan Jenis Agenda', 'Agenda', 22],
            ['agenda.hapus', 'Menghapus dan Memulihkan Agenda', 'Agenda', 23],
            ['petugas.lihat', 'Melihat Master Petugas', 'Master Petugas', 40],
            ['petugas.tambah', 'Menambah Petugas', 'Master Petugas', 41],
            ['petugas.ubah', 'Mengubah Petugas', 'Master Petugas', 42],
            ['petugas.nonaktifkan', 'Menonaktifkan Petugas', 'Master Petugas', 43],
            ['tugas.lihat', 'Melihat Tugas', 'Tugas', 30],
            ['tugas.tambah', 'Menambah Tugas dan Rincian', 'Tugas', 31],
            ['tugas.ubah', 'Mengubah Tugas dan Progres', 'Tugas', 32],
            ['tugas.hapus', 'Menghapus Tugas dan Rincian', 'Tugas', 33],
            ['realisasi.lihat', 'Melihat Realisasi Keuangan dan Arsip', 'Realisasi Keuangan', 50],
            ['realisasi.catat', 'Mencatat Realisasi Keuangan', 'Realisasi Keuangan', 51],
            ['realisasi.ubah', 'Mengubah Realisasi Keuangan', 'Realisasi Keuangan', 52],
            ['realisasi.batal', 'Membatalkan Realisasi Keuangan', 'Realisasi Keuangan', 53],
            ['realisasi.impor', 'Mengimpor dan Mengelola DPA/DPPA', 'Impor DPA/DPPA', 60],
            ['realisasi.arsip', 'Mengarsipkan dan Memulihkan DPA/DPPA', 'Arsip DPA/DPPA', 62],
            ['realisasi.pemeriksaan', 'Memeriksa dan Memutuskan Impor DPA/DPPA', 'Impor DPA/DPPA', 61],
            ['saving.lihat', 'Melihat Saving', 'Saving', 70],
            ['saving.tambah', 'Menambah Kategori dan Transaksi Saving', 'Saving', 71],
            ['saving.ubah', 'Mengubah Saldo Awal Saving', 'Saving', 72],
            ['saving.hapus', 'Menghapus Kategori dan Transaksi Saving', 'Saving', 73],
            ['saving.tutup_buku', 'Membuka dan Menutup Buku Saving', 'Saving', 74],
        ];

        foreach ($daftar as [$kode, $nama, $modul, $urutan]) {
            $ada = $this->db->table('hak_akses')
                ->where('workspace_id', $workspace['id'])
                ->where('kode_hak_akses', $kode)
                ->countAllResults();

            if ($ada === 0) {
                $this->db->table('hak_akses')->insert([
                    'workspace_id' => $workspace['id'],
                    'kode_hak_akses' => $kode,
                    'nama_hak_akses' => $nama,
                    'modul' => $modul,
                    'urutan' => $urutan,
                    'dibuat_pada' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }
}
