<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Mendaftarkan hak akses modul Keuangan dan Belanja pada workspace HOME.
 * Pemberian hak kepada peran selain PEMILIK dilakukan melalui menu Hak Akses.
 */
class DataHakAksesKeuanganHome extends Seeder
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
            ['keuangan.lihat', 'Melihat Keuangan', 'Keuangan', 40],
            ['keuangan.tambah', 'Menambah Transaksi Keuangan', 'Keuangan', 41],
            ['keuangan.ubah', 'Mengubah Transaksi Keuangan', 'Keuangan', 42],
            ['keuangan.hapus', 'Menghapus Transaksi Keuangan', 'Keuangan', 43],
            ['keuangan.anggaran', 'Mengelola Anggaran', 'Keuangan', 44],
            ['keuangan.tabungan', 'Mengelola Tabungan', 'Keuangan', 45],
            ['keuangan.emas', 'Mengelola Emas', 'Keuangan', 46],
            ['keuangan.rekonsiliasi', 'Melakukan Rekonsiliasi', 'Keuangan', 47],
            ['keuangan.tutup_buku', 'Melakukan Penutupan Buku', 'Keuangan', 48],
            ['belanja.lihat', 'Melihat Daftar Belanja', 'Belanja', 60],
            ['belanja.tambah', 'Menambah Item Belanja', 'Belanja', 61],
            ['belanja.ubah', 'Mengubah Item Belanja', 'Belanja', 62],
            ['belanja.hapus', 'Menghapus Item Belanja', 'Belanja', 63],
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
