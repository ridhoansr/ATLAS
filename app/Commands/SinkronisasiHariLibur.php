<?php

namespace App\Commands;

use App\Libraries\LayananHariLibur;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

class SinkronisasiHariLibur extends BaseCommand
{
    protected $group = 'ATLAS';
    protected $name = 'atlas:sinkronisasi-hari-libur';
    protected $description = 'Menyinkronkan libur nasional dan cuti bersama dari API OPICA.';
    protected $usage = 'php spark atlas:sinkronisasi-hari-libur';

    public function run(array $params)
    {
        $tahunIni = (int) date('Y');
        $tahunTujuan = [$tahunIni, $tahunIni + 1];
        $layanan = new LayananHariLibur();
        $gagal = false;

        foreach ($tahunTujuan as $tahun) {
            try {
                $hasil = $layanan->sinkronkanTahun($tahun);
                CLI::write(
                    sprintf(
                        '%d: %d data API, %d baru, %d diperbarui, %d dinonaktifkan.',
                        $tahun,
                        $hasil['jumlah_data_api'],
                        $hasil['jumlah_baru'],
                        $hasil['jumlah_diperbarui'],
                        $hasil['jumlah_dinonaktifkan']
                    ),
                    'green'
                );
            } catch (Throwable $e) {
                $gagal = true;
                CLI::error($tahun . ': ' . $e->getMessage());
            }
        }

        return $gagal ? EXIT_ERROR : EXIT_SUCCESS;
    }
}
