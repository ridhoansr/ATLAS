<?php

namespace App\Commands;

use App\Libraries\LayananPenjadwalanNotifikasi;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

class ProsesNotifikasi extends BaseCommand
{
    protected $group = 'ATLAS';
    protected $name = 'atlas:notifikasi-proses';
    protected $description = 'Menyusun dan memproses antrean notifikasi Agenda dan Tugas.';
    protected $usage = 'php spark atlas:notifikasi-proses';

    public function run(array $params)
    {
        try {
            $hasil = (new LayananPenjadwalanNotifikasi())->susunAntrean();
            CLI::write('Antrean baru Agenda: ' . $hasil['agenda'], 'green');
            CLI::write('Antrean baru Tugas: ' . $hasil['tugas'], 'green');

            $db = db_connect();
            $sekarang = (new DateTimeImmutable('now', new DateTimeZone('Asia/Makassar')))
                ->format('Y-m-d H:i:s');
            $antrean = $db->table('antrean_notifikasi')
                ->where('status_antrean', 'MENUNGGU')
                ->where('jadwal_kirim <=', $sekarang)
                ->orderBy('jadwal_kirim', 'ASC')
                ->limit(100)
                ->get()->getResultArray();

            $berhasil = 0;
            foreach ($antrean as $item) {
                $db->transBegin();
                try {
                    $kodeNotifikasi = 'ANTREAN:' . $item['id'];
                    $ada = $db->table('notifikasi')->where('kode_unik', $kodeNotifikasi)->countAllResults();
                    if ($ada === 0) {
                        $db->table('notifikasi')->insert([
                            'pengguna_id' => $item['pengguna_id'],
                            'workspace_id' => $item['workspace_id'],
                            'judul' => $item['judul'],
                            'pesan' => $item['pesan'],
                            'jenis_notifikasi' => 'PENGINGAT_' . $item['sumber_modul'],
                            'sumber_modul' => $item['sumber_modul'],
                            'sumber_id' => $item['sumber_id'],
                            'url_tujuan' => $item['url_tujuan'],
                            'kode_unik' => $kodeNotifikasi,
                            'status_baca' => 0,
                            'dibuat_pada' => $sekarang,
                        ]);
                    }

                    $nomorPercobaan = (int) $item['jumlah_percobaan'] + 1;
                    $db->table('riwayat_notifikasi')->insert([
                        'antrean_notifikasi_id' => $item['id'],
                        'kanal' => 'DALAM_APLIKASI',
                        'nomor_percobaan' => $nomorPercobaan,
                        'status_hasil' => 'BERHASIL',
                        'diproses_pada' => $sekarang,
                    ]);
                    $db->table('antrean_notifikasi')->where('id', $item['id'])->update([
                        'status_antrean' => 'TERKIRIM',
                        'jumlah_percobaan' => $nomorPercobaan,
                        'terakhir_dicoba' => $sekarang,
                        'dikirim_pada' => $sekarang,
                        'diubah_pada' => $sekarang,
                        'pesan_kesalahan' => null,
                    ]);

                    if ($db->transStatus() === false) {
                        throw new \RuntimeException('Penyimpanan notifikasi gagal.');
                    }
                    $db->transCommit();
                    $berhasil++;
                } catch (Throwable $e) {
                    $db->transRollback();
                    log_message('error', 'Memproses antrean notifikasi {id} gagal: {pesan}', [
                        'id' => $item['id'], 'pesan' => $e->getMessage(),
                    ]);
                }
            }

            CLI::write('Antrean diproses dalam aplikasi: ' . $berhasil, 'green');
            CLI::write('Waktu acuan: ' . $sekarang . ' WITA');
            return EXIT_SUCCESS;
        } catch (Throwable $e) {
            CLI::error('Proses notifikasi gagal: ' . $e->getMessage());
            log_message('error', 'Proses notifikasi gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return EXIT_ERROR;
        }
    }
}
