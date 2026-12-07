<?php

namespace App\Libraries;

use Config\HariLibur;
use DateTimeImmutable;
use RuntimeException;
use Throwable;

class LayananHariLibur
{
    private $db;
    private HariLibur $konfigurasi;

    public function __construct()
    {
        $this->db = db_connect();
        $this->konfigurasi = config(HariLibur::class);
    }

    /**
     * Mengambil data API dan menyinkronkan satu tahun secara atomik.
     */
    public function sinkronkanTahun(int $tahun): array
    {
        if ($tahun < 2000 || $tahun > 2200) {
            throw new RuntimeException('Tahun sinkronisasi berada di luar rentang yang diizinkan.');
        }

        $mulai = date('Y-m-d H:i:s');
        $hasil = [
            'tahun' => $tahun, 'jumlah_data_api' => 0,
            'jumlah_baru' => 0, 'jumlah_diperbarui' => 0,
            'jumlah_dinonaktifkan' => 0,
        ];
        $transaksiDimulai = false;

        try {
            $respons = service('curlrequest', [
                'timeout' => $this->konfigurasi->batasWaktu,
                'connect_timeout' => $this->konfigurasi->batasKoneksi,
                'http_errors' => false,
            ])->get($this->konfigurasi->urlApi, [
                'query' => ['year' => $tahun],
                'headers' => ['Accept' => 'application/json'],
            ]);

            if ($respons->getStatusCode() !== 200) {
                throw new RuntimeException('API OPICA mengembalikan HTTP ' . $respons->getStatusCode() . '.');
            }

            $json = json_decode($respons->getBody(), true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($json) || ($json['status'] ?? null) !== 'success'
                || !isset($json['count'], $json['data']) || !is_array($json['data'])) {
                throw new RuntimeException('Struktur respons API OPICA tidak sesuai spesifikasi.');
            }
            if ((int) $json['count'] !== count($json['data'])) {
                throw new RuntimeException('Nilai count API tidak sama dengan jumlah elemen data.');
            }

            $barisUnik = [];
            foreach ($json['data'] as $item) {
                if (!is_array($item)) {
                    throw new RuntimeException('Terdapat elemen data API yang bukan objek.');
                }
                $tanggal = (string) ($item['holiday_date'] ?? '');
                $keterangan = trim((string) ($item['description'] ?? ''));
                $jenisAsli = strtolower(trim((string) ($item['holiday_type'] ?? '')));
                $tanggalObjek = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
                $kesalahanTanggal = DateTimeImmutable::getLastErrors();

                if (!$tanggalObjek || $tanggalObjek->format('Y-m-d') !== $tanggal
                    || ($kesalahanTanggal !== false && ($kesalahanTanggal['warning_count'] || $kesalahanTanggal['error_count']))
                    || (int) substr($tanggal, 0, 4) !== $tahun || $keterangan === '' || mb_strlen($keterangan) > 255) {
                    throw new RuntimeException('Terdapat tanggal atau keterangan hari libur yang tidak valid.');
                }

                $jenis = match ($jenisAsli) {
                    'libur_nasional' => 'LIBUR_NASIONAL',
                    'cuti_bersama' => 'CUTI_BERSAMA',
                    default => throw new RuntimeException('Jenis libur tidak dikenal: ' . $jenisAsli),
                };

                $sidik = hash('sha256', $tanggal . '|' . $jenis . '|' . mb_strtolower($keterangan));
                $barisUnik[$sidik] = [
                    'tanggal_libur' => $tanggal,
                    'keterangan' => $keterangan,
                    'jenis_libur' => $jenis,
                    'tahun' => $tahun,
                    'sidik_data' => $sidik,
                ];
            }

            $hasil['jumlah_data_api'] = count($json['data']);
            $sekarang = date('Y-m-d H:i:s');
            $this->db->transBegin();
            $transaksiDimulai = true;

            $semuaLama = $this->db->table('hari_libur_nasional')
                ->where('tahun', $tahun)->get()->getResultArray();
            $lamaIndex = [];
            $lamaAktifIndex = [];
            foreach ($semuaLama as $item) {
                $lamaIndex[$item['sidik_data']] = $item;
                if ((int) $item['status_aktif'] === 1) {
                    $lamaAktifIndex[$item['sidik_data']] = $item;
                }
            }

            foreach ($barisUnik as $sidik => $baris) {
                $baris['status_aktif'] = 1;
                $baris['sumber_data'] = 'API OPICA';
                $baris['disinkronkan_pada'] = $sekarang;
                $baris['diubah_pada'] = $sekarang;

                if (isset($lamaIndex[$sidik])) {
                    $dataLama = $lamaIndex[$sidik];
                    $berubah = $dataLama['tanggal_libur'] !== $baris['tanggal_libur']
                        || $dataLama['keterangan'] !== $baris['keterangan']
                        || $dataLama['jenis_libur'] !== $baris['jenis_libur']
                        || (int) $dataLama['status_aktif'] !== 1;
                    $pembaruan = ['status_aktif' => 1, 'sumber_data' => 'API OPICA', 'disinkronkan_pada' => $sekarang];
                    if ($berubah) {
                        $pembaruan = array_merge($baris, $pembaruan, ['diubah_pada' => $sekarang]);
                        $hasil['jumlah_diperbarui']++;
                    }
                    $this->db->table('hari_libur_nasional')->where('id', $dataLama['id'])->update($pembaruan);
                } else {
                    $baris['dibuat_pada'] = $sekarang;
                    $this->db->table('hari_libur_nasional')->insert($baris);
                    $hasil['jumlah_baru']++;
                }
            }

            $sidikAktif = array_keys($barisUnik);
            $sidikYangDinonaktifkan = array_diff(array_keys($lamaAktifIndex), $sidikAktif);
            $hasil['jumlah_dinonaktifkan'] = count($sidikYangDinonaktifkan);
            if ($sidikAktif) {
                $this->db->table('hari_libur_nasional')
                    ->where('tahun', $tahun)->where('status_aktif', 1)
                    ->whereNotIn('sidik_data', $sidikAktif)
                    ->update(['status_aktif' => 0, 'diubah_pada' => $sekarang]);
            } elseif ($hasil['jumlah_data_api'] === 0) {
                // Respons kosong yang sah tidak boleh menonaktifkan seluruh tahun tanpa bukti kuat.
                throw new RuntimeException('API mengembalikan daftar kosong; data lama dipertahankan untuk keamanan.');
            }

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Transaksi sinkronisasi database gagal.');
            }
            $this->db->transCommit();
            $transaksiDimulai = false;
            $this->catatRiwayat($tahun, $mulai, $hasil, 'BERHASIL', 'Sinkronisasi berhasil.');
            return $hasil;
        } catch (Throwable $e) {
            if ($transaksiDimulai) {
                $this->db->transRollback();
            }
            $this->catatRiwayat($tahun, $mulai, $hasil, 'GAGAL', $e->getMessage());
            throw new RuntimeException($e->getMessage(), 0, $e);
        }
    }

    /**
     * Kalender hanya membaca data aktif dalam rentang tanggal yang diminta.
     */
    public function kalender(string $dari, string $sampai): array
    {
        $this->validasiRentang($dari, $sampai);
        return $this->db->table('hari_libur_nasional')
            ->select('tanggal_libur, keterangan, jenis_libur')
            ->where('status_aktif', 1)
            ->where('tanggal_libur >=', $dari)
            ->where('tanggal_libur <=', $sampai)
            ->orderBy('tanggal_libur', 'ASC')
            ->orderBy('jenis_libur', 'ASC')
            ->get()->getResultArray();
    }

    private function validasiRentang(string $dari, string $sampai): void
    {
        foreach ([$dari, $sampai] as $tanggal) {
            $objek = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
            if (!$objek || $objek->format('Y-m-d') !== $tanggal) {
                throw new RuntimeException('Rentang tanggal kalender tidak valid.');
            }
        }
        if ($sampai < $dari || (strtotime($sampai) - strtotime($dari)) > 370 * 86400) {
            throw new RuntimeException('Rentang tanggal kalender maksimal 371 hari.');
        }
    }

    private function catatRiwayat(int $tahun, string $mulai, array $hasil, string $status, string $pesan): void
    {
        try {
            $this->db->table('riwayat_sinkronisasi_libur')->insert([
                'tahun' => $tahun,
                'waktu_mulai' => $mulai,
                'waktu_selesai' => date('Y-m-d H:i:s'),
                'status' => $status,
                'jumlah_data_api' => $hasil['jumlah_data_api'],
                'jumlah_baru' => $hasil['jumlah_baru'],
                'jumlah_diperbarui' => $hasil['jumlah_diperbarui'],
                'jumlah_dinonaktifkan' => $hasil['jumlah_dinonaktifkan'],
                'pesan' => mb_substr($pesan, 0, 2000),
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Gagal mencatat riwayat sinkronisasi hari libur: {pesan}', ['pesan' => $e->getMessage()]);
        }
    }
}
