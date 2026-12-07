<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class BuatPemilikAtlas extends BaseCommand
{
    protected $group       = 'ATLAS';
    protected $name        = 'atlas:buat-pemilik';
    protected $description = 'Membuat akun pemilik pertama ATLAS dari konfigurasi .env.';
    protected $usage       = 'php spark atlas:buat-pemilik';

    public function run(array $params)
    {
        $nama     = trim((string) env('ATLAS_PEMILIK_NAMA'));
        $username = trim((string) env('ATLAS_PEMILIK_USERNAME'));
        $email    = trim((string) env('ATLAS_PEMILIK_EMAIL'));
        $password = (string) env('ATLAS_PEMILIK_PASSWORD');

        if ($nama === '' || $username === '' || $email === '' || $password === '') {
            CLI::error('Lengkapi ATLAS_PEMILIK_NAMA, USERNAME, EMAIL, dan PASSWORD di .env.');
            return EXIT_ERROR;
        }

        if (strlen($password) < 12) {
            CLI::error('Kata sandi pemilik minimal 12 karakter.');
            return EXIT_ERROR;
        }

        $db = db_connect();
        if ((int) $db->table('pengguna')->countAllResults() > 0) {
            CLI::error('Akun pengguna sudah ada. Perintah ini hanya untuk setup pertama.');
            return EXIT_ERROR;
        }

        $db->transBegin();

        try {
            $db->table('pengguna')->insert([
                'nama_lengkap' => $nama,
                'nama_pengguna' => $username,
                'email' => $email,
                'kata_sandi' => password_hash($password, PASSWORD_DEFAULT),
                'status_aktif' => 1,
                'dibuat_pada' => date('Y-m-d H:i:s'),
            ]);
            $penggunaId = (int) $db->insertID();

            $workspace = $db->table('workspace')->get()->getResultArray();
            $peran = $db->table('peran')->where('kode_peran', 'PEMILIK')->get()->getRowArray();

            if (! $penggunaId || count($workspace) !== 2 || ! $peran) {
                throw new \RuntimeException('Data awal workspace atau peran belum tersedia. Jalankan seeder DataAwalAtlas terlebih dahulu.');
            }

            $relasi = [];
            foreach ($workspace as $ruang) {
                $relasi[] = [
                    'pengguna_id' => $penggunaId,
                    'workspace_id' => $ruang['id'],
                    'peran_id' => $peran['id'],
                    'dibuat_pada' => date('Y-m-d H:i:s'),
                ];
            }
            $db->table('pengguna_workspace')->insertBatch($relasi);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi database gagal.');
            }

            $db->transCommit();
            CLI::write('Akun pemilik ATLAS berhasil dibuat.', 'green');
            CLI::write('Nama pengguna: ' . $username);
            CLI::write('Akses: HOME dan OFFICE');
            CLI::write('Hapus empat variabel ATLAS_PEMILIK_* dari .env setelah proses ini.');
            return EXIT_SUCCESS;
        } catch (\Throwable $e) {
            $db->transRollback();
            CLI::error('Gagal membuat akun pemilik: ' . $e->getMessage());
            return EXIT_ERROR;
        }
    }
}
