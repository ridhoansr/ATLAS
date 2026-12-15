<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use RuntimeException;

/**
 * Katalog izin granular ATLAS untuk workspace HOME dan OFFICE.
 *
 * Jalankan setelah seluruh seeder katalog hak akses lama.
 * Seeder ini:
 * - hanya menambahkan izin yang belum tersedia;
 * - tidak mengubah atau menghapus katalog lama;
 * - memberikan seluruh izin workspace kepada peran ADMIN;
 * - tidak memberikan izin baru kepada PENGGUNA;
 * - tidak menghapus penugasan izin yang sudah ada.
 *
 * Tidak menjalankan migration dan tidak mengubah data bisnis.
 */
class DataHakAksesGranular extends Seeder
{
    public function run()
    {
        $db = $this->db;
        $workspace = $db->table('workspace')
            ->whereIn('kode_workspace', ['HOME', 'OFFICE'])
            ->get()->getResultArray();

        $daftarWorkspace = [];
        foreach ($workspace as $item) {
            $daftarWorkspace[$item['kode_workspace']] = $item;
        }

        foreach (['HOME', 'OFFICE'] as $kode) {
            if (!isset($daftarWorkspace[$kode])) {
                throw new RuntimeException('Workspace ' . $kode . ' belum tersedia.');
            }
        }

        $peranAdmin = $db->table('peran')
            ->where('kode_peran', 'ADMIN')
            ->get()->getRowArray();

        if (!$peranAdmin) {
            throw new RuntimeException('Peran ADMIN belum tersedia.');
        }

        $katalog = [
            'HOME' => [
                // Beranda dan Saku Baiman.
                ['beranda.lihat', 'Melihat Beranda HOME', 'Beranda', 10],
                ['keuangan.dashboard.lihat', 'Melihat Dashboard Saku Baiman', 'Saku Baiman - Dashboard', 20],

                // Transaksi.
                ['keuangan.transaksi.lihat', 'Melihat Transaksi', 'Saku Baiman - Transaksi', 30],
                ['keuangan.transaksi.tambah', 'Menambah Transaksi', 'Saku Baiman - Transaksi', 31],
                ['keuangan.transaksi.ubah', 'Mengubah Transaksi', 'Saku Baiman - Transaksi', 32],
                ['keuangan.transaksi.hapus', 'Menghapus Transaksi', 'Saku Baiman - Transaksi', 33],
                ['keuangan.transaksi.batalkan', 'Membatalkan Transaksi Berkala', 'Saku Baiman - Transaksi', 34],

                // Kategori dan subkategori.
                ['keuangan.kategori.lihat', 'Melihat Kategori dan Subkategori', 'Saku Baiman - Kategori', 40],
                ['keuangan.kategori.tambah', 'Menambah Kategori dan Subkategori', 'Saku Baiman - Kategori', 41],
                ['keuangan.kategori.ubah', 'Mengubah Kategori dan Subkategori', 'Saku Baiman - Kategori', 42],
                ['keuangan.kategori.hapus', 'Menghapus Kategori dan Subkategori', 'Saku Baiman - Kategori', 43],
                ['keuangan.kategori.status', 'Mengubah Status Kategori dan Subkategori', 'Saku Baiman - Kategori', 44],

                // Anggaran.
                ['keuangan.anggaran.lihat', 'Melihat Anggaran', 'Saku Baiman - Anggaran', 50],
                ['keuangan.anggaran.ubah', 'Mengelola Anggaran dan Pagu', 'Saku Baiman - Anggaran', 51],

                // Tabungan.
                ['keuangan.tabungan.lihat', 'Melihat Tabungan', 'Saku Baiman - Tabungan', 60],
                ['keuangan.tabungan.tambah', 'Menambah Tabungan', 'Saku Baiman - Tabungan', 61],
                ['keuangan.tabungan.ubah', 'Mengubah Tabungan', 'Saku Baiman - Tabungan', 62],
                ['keuangan.tabungan.hapus', 'Menghapus Tabungan', 'Saku Baiman - Tabungan', 63],

                // Pemasukan tetap.
                ['keuangan.pemasukan_tetap.lihat', 'Melihat Pemasukan Tetap', 'Saku Baiman - Pemasukan Tetap', 70],
                ['keuangan.pemasukan_tetap.tambah', 'Menambah Pemasukan Tetap', 'Saku Baiman - Pemasukan Tetap', 71],
                ['keuangan.pemasukan_tetap.ubah', 'Mengubah Pemasukan Tetap', 'Saku Baiman - Pemasukan Tetap', 72],
                ['keuangan.pemasukan_tetap.hapus', 'Menghapus Pemasukan Tetap', 'Saku Baiman - Pemasukan Tetap', 73],
                ['keuangan.pemasukan_tetap.terima', 'Mencatat Penerimaan Pemasukan Tetap', 'Saku Baiman - Pemasukan Tetap', 74],
                ['keuangan.pemasukan_tetap.batalkan_penerimaan', 'Membatalkan Penerimaan Pemasukan Tetap', 'Saku Baiman - Pemasukan Tetap', 75],

                // Pengeluaran tetap.
                ['keuangan.pengeluaran_tetap.lihat', 'Melihat Pengeluaran Tetap', 'Saku Baiman - Pengeluaran Tetap', 80],
                ['keuangan.pengeluaran_tetap.tambah', 'Menambah Pengeluaran Tetap', 'Saku Baiman - Pengeluaran Tetap', 81],
                ['keuangan.pengeluaran_tetap.ubah', 'Mengubah Pengeluaran Tetap', 'Saku Baiman - Pengeluaran Tetap', 82],
                ['keuangan.pengeluaran_tetap.hapus', 'Menghapus Pengeluaran Tetap', 'Saku Baiman - Pengeluaran Tetap', 83],
                ['keuangan.pengeluaran_tetap.bayar', 'Mencatat Pembayaran Pengeluaran Tetap', 'Saku Baiman - Pengeluaran Tetap', 84],
                ['keuangan.pengeluaran_tetap.batalkan_pembayaran', 'Membatalkan Pembayaran Pengeluaran Tetap', 'Saku Baiman - Pengeluaran Tetap', 85],

                // Rekening dan rekonsiliasi.
                ['keuangan.rekening.lihat', 'Melihat Rekening', 'Saku Baiman - Rekening', 90],
                ['keuangan.rekening.ubah', 'Mengubah Data Rekening', 'Saku Baiman - Rekening', 91],
                ['keuangan.rekening.rekonsiliasi.lihat', 'Melihat Rekonsiliasi Rekening', 'Saku Baiman - Rekening', 92],
                ['keuangan.rekening.rekonsiliasi.ubah', 'Mengelola Rekonsiliasi Rekening', 'Saku Baiman - Rekening', 93],

                // Penutupan buku.
                ['keuangan.penutupan.lihat', 'Melihat Penutupan Buku', 'Saku Baiman - Penutupan Buku', 100],
                ['keuangan.penutupan.tutup', 'Melakukan Penutupan Buku', 'Saku Baiman - Penutupan Buku', 101],
                ['keuangan.penutupan.buka_kembali', 'Membuka Kembali Buku', 'Saku Baiman - Penutupan Buku', 102],

                // Laporan.
                ['keuangan.laporan.lihat', 'Melihat Laporan Keuangan', 'Saku Baiman - Laporan', 110],
                ['keuangan.laporan.ekspor_pdf', 'Mengekspor Laporan PDF', 'Saku Baiman - Laporan', 111],
                ['keuangan.laporan.ekspor_excel', 'Mengekspor Laporan Excel', 'Saku Baiman - Laporan', 112],

                // Daftar Belanja.
                ['belanja.lihat', 'Melihat Daftar Belanja', 'Daftar Belanja', 120],
                ['belanja.tambah', 'Menambah Produk dan Item Belanja', 'Daftar Belanja', 121],
                ['belanja.ubah', 'Mengubah Item, Status, dan Urutan Belanja', 'Daftar Belanja', 122],
                ['belanja.hapus', 'Menonaktifkan Produk Belanja', 'Daftar Belanja', 123],
                ['belanja.kunci', 'Mengunci Daftar Belanja', 'Daftar Belanja', 124],
                ['belanja.buka_kunci', 'Membuka Kunci Daftar Belanja', 'Daftar Belanja', 125],

                // Rapor Anak.
                ['rapor.lihat', 'Melihat Dashboard dan Data Rapor', 'Rapor Anak', 130],
                ['rapor.anak.tambah', 'Menambah Data Anak', 'Rapor Anak - Data Anak', 131],
                ['rapor.anak.ubah', 'Mengubah Data Anak', 'Rapor Anak - Data Anak', 132],
                ['rapor.anak.status', 'Mengaktifkan atau Menonaktifkan Data Anak', 'Rapor Anak - Data Anak', 133],
                ['rapor.sekolah.tambah', 'Menambah Sekolah', 'Rapor Anak - Sekolah', 140],
                ['rapor.sekolah.ubah', 'Mengubah Sekolah', 'Rapor Anak - Sekolah', 141],
                ['rapor.sekolah.status', 'Mengaktifkan atau Menonaktifkan Sekolah', 'Rapor Anak - Sekolah', 142],
                ['rapor.kelas.tambah', 'Menambah Kelas', 'Rapor Anak - Kelas', 150],
                ['rapor.kelas.ubah', 'Mengubah Kelas', 'Rapor Anak - Kelas', 151],
                ['rapor.kelas.status', 'Mengaktifkan atau Menonaktifkan Kelas', 'Rapor Anak - Kelas', 152],
                ['rapor.mata_pelajaran.tambah', 'Menambah Mata Pelajaran', 'Rapor Anak - Mata Pelajaran', 160],
                ['rapor.mata_pelajaran.ubah', 'Mengubah Mata Pelajaran', 'Rapor Anak - Mata Pelajaran', 161],
                ['rapor.mata_pelajaran.status', 'Mengaktifkan atau Menonaktifkan Mata Pelajaran', 'Rapor Anak - Mata Pelajaran', 162],
                ['rapor.tahun_ajaran.tambah', 'Menambah Tahun Ajaran', 'Rapor Anak - Tahun Ajaran', 170],
                ['rapor.tahun_ajaran.ubah', 'Mengubah Tahun Ajaran', 'Rapor Anak - Tahun Ajaran', 171],
                ['rapor.tahun_ajaran.status', 'Mengaktifkan atau Menonaktifkan Tahun Ajaran', 'Rapor Anak - Tahun Ajaran', 172],
                ['rapor.riwayat.tambah', 'Menambah Riwayat Pendidikan', 'Rapor Anak - Riwayat Pendidikan', 180],
                ['rapor.riwayat.ubah', 'Mengubah Riwayat Pendidikan', 'Rapor Anak - Riwayat Pendidikan', 181],
                ['rapor.nilai.lihat', 'Melihat Nilai Rapor', 'Rapor Anak - Nilai', 190],
                ['rapor.nilai.ubah', 'Mengubah Nilai Rapor', 'Rapor Anak - Nilai', 191],
                ['rapor.status', 'Mengubah Status Data Master Rapor', 'Rapor Anak', 192],
            ],
            'OFFICE' => [
                // Beranda.
                ['beranda.lihat', 'Melihat Beranda OFFICE', 'Beranda', 10],

                // Agenda dan jenis agenda.
                ['agenda.lihat', 'Melihat Agenda', 'Agenda', 20],
                ['agenda.tambah', 'Menambah Agenda', 'Agenda', 21],
                ['agenda.ubah', 'Mengubah Agenda', 'Agenda', 22],
                ['agenda.hapus', 'Menghapus Agenda', 'Agenda', 23],
                ['agenda.arsip.lihat', 'Melihat Arsip Agenda', 'Agenda - Arsip', 24],
                ['agenda.arsip.pulihkan', 'Memulihkan Agenda dari Arsip', 'Agenda - Arsip', 25],
                ['agenda.jenis.lihat', 'Melihat Jenis Agenda', 'Agenda - Jenis Agenda', 26],
                ['agenda.jenis.tambah', 'Menambah Jenis Agenda', 'Agenda - Jenis Agenda', 27],
                ['agenda.jenis.ubah', 'Mengubah Jenis Agenda', 'Agenda - Jenis Agenda', 28],
                ['agenda.jenis.hapus', 'Menghapus Jenis Agenda', 'Agenda - Jenis Agenda', 29],
                ['agenda.hari_libur.lihat', 'Melihat Hari Libur', 'Agenda - Hari Libur', 30],

                // Petugas dan tugas.
                ['petugas.lihat', 'Melihat Master Petugas', 'Master Petugas', 40],
                ['petugas.tambah', 'Menambah Petugas', 'Master Petugas', 41],
                ['petugas.ubah', 'Mengubah Petugas', 'Master Petugas', 42],
                ['petugas.nonaktifkan', 'Menonaktifkan Petugas', 'Master Petugas', 43],
                ['tugas.lihat', 'Melihat Tugas', 'Tugas', 50],
                ['tugas.tambah', 'Menambah Tugas dan Rincian', 'Tugas', 51],
                ['tugas.ubah', 'Mengubah Tugas, Progres, dan Urutan', 'Tugas', 52],
                ['tugas.hapus', 'Menghapus Tugas dan Rincian', 'Tugas', 53],

                // Realisasi dan dokumen DPA.
                ['realisasi.lihat', 'Melihat Realisasi Keuangan', 'Realisasi Keuangan', 60],
                ['realisasi.catat', 'Mencatat Realisasi Keuangan', 'Realisasi Keuangan', 61],
                ['realisasi.ubah', 'Mengubah Realisasi Keuangan', 'Realisasi Keuangan', 62],
                ['realisasi.batal', 'Membatalkan Realisasi Keuangan', 'Realisasi Keuangan', 63],
                ['realisasi.impor', 'Mengunggah dan Mengimpor DPA/DPPA', 'Impor DPA/DPPA', 70],
                ['realisasi.ekstrak', 'Menjalankan Ekstraksi Dokumen DPA/DPPA', 'Impor DPA/DPPA', 71],
                ['realisasi.koreksi', 'Mengoreksi Hasil Ekstraksi DPA/DPPA', 'Impor DPA/DPPA', 72],
                ['realisasi.draft', 'Menyimpan Draft Hasil Impor DPA/DPPA', 'Impor DPA/DPPA', 73],
                ['realisasi.pemeriksaan', 'Melihat dan Memeriksa Hasil Impor DPA/DPPA', 'Impor DPA/DPPA', 74],
                ['realisasi.persetujuan', 'Memberikan Keputusan Persetujuan DPA/DPPA', 'Impor DPA/DPPA', 75],
                ['realisasi.arsip.lihat', 'Melihat Arsip DPA/DPPA', 'Arsip DPA/DPPA', 80],
                ['realisasi.arsip.ubah', 'Mengarsipkan dan Memulihkan DPA/DPPA', 'Arsip DPA/DPPA', 81],
                ['realisasi.riwayat.lihat', 'Melihat Riwayat Perubahan Realisasi', 'Riwayat Perubahan', 82],
                ['realisasi.pdf.unduh', 'Mengunduh Dokumen PDF Realisasi', 'Realisasi Keuangan', 83],

                // Saving.
                ['saving.lihat', 'Melihat Saving', 'Saving', 90],
                ['saving.kategori.tambah', 'Menambah Kategori Saving', 'Saving - Kategori', 91],
                ['saving.kategori.hapus', 'Menghapus Kategori Saving', 'Saving - Kategori', 92],
                ['saving.saldo_awal.ubah', 'Mengubah Saldo Awal Saving', 'Saving - Saldo Awal', 93],
                ['saving.transaksi.tambah', 'Menambah Transaksi Saving', 'Saving - Transaksi', 94],
                ['saving.transaksi.ubah', 'Mengubah Transaksi Saving', 'Saving - Transaksi', 941],
                ['saving.transaksi.hapus', 'Menghapus Transaksi Saving', 'Saving - Transaksi', 95],
                ['saving.penutupan.tutup', 'Menutup Buku Saving', 'Saving - Penutupan Buku', 96],
                ['saving.penutupan.buka_kembali', 'Membuka Kembali Buku Saving', 'Saving - Penutupan Buku', 97],
                ['saving.pdf.unduh', 'Mengunduh Laporan PDF Saving', 'Saving', 98],

                // Pusat notifikasi.
                ['notifikasi.lihat', 'Melihat Notifikasi', 'Notifikasi', 110],
                ['notifikasi.baca', 'Menandai Notifikasi Dibaca', 'Notifikasi', 111],
                ['notifikasi.baca_semua', 'Menandai Semua Notifikasi Dibaca', 'Notifikasi', 112],
            ],
        ];

        $db->transBegin();
        try {
            foreach ($katalog as $kodeWorkspace => $daftarIzin) {
                $workspaceId = (int) $daftarWorkspace[$kodeWorkspace]['id'];

                foreach ($daftarIzin as [$kodeIzin, $namaIzin, $modul, $urutan]) {
                    $ada = $db->table('hak_akses')
                        ->where('workspace_id', $workspaceId)
                        ->where('kode_hak_akses', $kodeIzin)
                        ->countAllResults();

                    if ($ada === 0) {
                        $db->table('hak_akses')->insert([
                            'workspace_id' => $workspaceId,
                            'kode_hak_akses' => $kodeIzin,
                            'nama_hak_akses' => $namaIzin,
                            'modul' => $modul,
                            'deskripsi' => $namaIzin,
                            'urutan' => $urutan,
                            'dibuat_pada' => date('Y-m-d H:i:s'),
                        ]);
                    }
                }

                // ADMIN menerima seluruh izin yang telah tersedia pada workspace ini.
                $semuaIzin = $db->table('hak_akses')
                    ->select('id')
                    ->where('workspace_id', $workspaceId)
                    ->get()->getResultArray();

                foreach ($semuaIzin as $izin) {
                    $sudahDiberikan = $db->table('peran_hak_akses')
                        ->where('peran_id', (int) $peranAdmin['id'])
                        ->where('hak_akses_id', (int) $izin['id'])
                        ->countAllResults();

                    if ($sudahDiberikan === 0) {
                        $db->table('peran_hak_akses')->insert([
                            'peran_id' => (int) $peranAdmin['id'],
                            'hak_akses_id' => (int) $izin['id'],
                            'dibuat_pada' => date('Y-m-d H:i:s'),
                        ]);
                    }
                }
            }

            if ($db->transStatus() === false) {
                throw new RuntimeException('Penyusunan katalog hak akses granular gagal.');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Gagal menyiapkan katalog hak akses granular: {pesan}', ['pesan' => $e->getMessage()]);
            throw $e;
        }
    }
}
