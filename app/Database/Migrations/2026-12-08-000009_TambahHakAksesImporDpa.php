<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class TambahHakAksesImporDpa extends Migration
{
    public function up()
    {
        $workspace = $this->db->table('workspace')
            ->select('id')->where('kode_workspace', 'OFFICE')->get()->getRowArray();

        if (!$workspace) {
            return;
        }

        $izin = [
            ['realisasi.lihat', 'Melihat Realisasi Keuangan', 'Melihat dokumen DPA, versi, dan data realisasi'],
            ['realisasi.impor', 'Mengimpor Dokumen DPA', 'Mengunggah dokumen DPA dan memulai proses ekstraksi'],
            ['realisasi.periksa', 'Memeriksa Hasil Impor DPA', 'Memeriksa dan memperbaiki hasil ekstraksi dokumen'],
            ['realisasi.setujui', 'Menyetujui Versi DPA', 'Menyetujui versi DPA/DPPA agar menjadi versi aktif'],
            ['realisasi.catat', 'Mencatat Realisasi', 'Menambahkan transaksi pembayaran realisasi'],
            ['realisasi.ubah', 'Mengoreksi Realisasi', 'Mengoreksi transaksi realisasi yang aktif'],
            ['realisasi.batal', 'Membatalkan Realisasi', 'Membatalkan transaksi dengan alasan dan riwayat'],
        ];

        foreach ($izin as [$kode, $nama, $deskripsi]) {
            $ada = $this->db->table('hak_akses')
                ->where('workspace_id', $workspace['id'])
                ->where('kode_hak_akses', $kode)->countAllResults();

            if (!$ada) {
                $this->db->table('hak_akses')->insert([
                    'workspace_id' => $workspace['id'],
                    'kode_hak_akses' => $kode,
                    'nama_hak_akses' => $nama,
                    'modul' => 'Realisasi Keuangan',
                    'deskripsi' => $deskripsi,
                    'urutan' => 80,
                    'dibuat_pada' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    public function down()
    {
        $workspace = $this->db->table('workspace')
            ->select('id')->where('kode_workspace', 'OFFICE')->get()->getRowArray();

        if (!$workspace) {
            return;
        }

        $this->db->table('hak_akses')
            ->where('workspace_id', $workspace['id'])
            ->whereIn('kode_hak_akses', [
                'realisasi.lihat', 'realisasi.impor',
                'realisasi.periksa', 'realisasi.setujui', 'realisasi.catat',
                'realisasi.ubah', 'realisasi.batal',
            ])->delete();
    }
}
