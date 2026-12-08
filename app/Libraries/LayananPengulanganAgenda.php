<?php

namespace App\Libraries;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;

/**
 * Mesin pembentukan tanggal kejadian agenda berulang.
 *
 * Kelas ini tidak mengakses database. Data pengecualian disediakan oleh
 * LayananAgenda agar seluruh pembacaan dan perubahan tetap terkontrol.
 */
class LayananPengulanganAgenda
{
    private const ATURAN = ['TIDAK', 'HARIAN', 'MINGGUAN', 'BULANAN', 'TAHUNAN'];

    /**
     * Membentuk kejadian yang beririsan dengan rentang kalender.
     *
     * hari_pengulangan menggunakan nomor ISO: Senin=1 sampai Minggu=7.
     * jumlah_pengulangan menghitung seluruh kejadian sejak tanggal awal seri.
     */
    public function hasilkan(array $agenda, string $tanggalDari, string $tanggalSampai): array
    {
        $mulaiSeri = $this->tanggal($agenda['tanggal_mulai'] ?? null, 'Tanggal mulai agenda');
        $selesaiSeri = $this->tanggal($agenda['tanggal_selesai'] ?? null, 'Tanggal selesai agenda');
        $dari = $this->tanggal($tanggalDari, 'Tanggal awal kalender');
        $sampai = $this->tanggal($tanggalSampai, 'Tanggal akhir kalender');

        if ($selesaiSeri < $mulaiSeri) {
            throw new InvalidArgumentException('Tanggal selesai agenda tidak boleh sebelum tanggal mulai.');
        }
        if ($sampai < $dari) {
            throw new InvalidArgumentException('Rentang kalender tidak valid.');
        }

        $aturan = strtoupper((string) ($agenda['aturan_pengulangan'] ?? 'TIDAK'));
        if (!in_array($aturan, self::ATURAN, true)) {
            throw new InvalidArgumentException('Aturan pengulangan agenda tidak dikenal.');
        }

        $interval = max(1, (int) ($agenda['interval_pengulangan'] ?? 1));
        $batasPengulangan = !empty($agenda['tanggal_akhir_pengulangan'])
            ? $this->tanggal($agenda['tanggal_akhir_pengulangan'], 'Tanggal akhir pengulangan')
            : null;
        $jumlahMaksimal = isset($agenda['jumlah_pengulangan']) && $agenda['jumlah_pengulangan'] !== ''
            ? max(0, (int) $agenda['jumlah_pengulangan'])
            : null;

        $hari = $this->daftarHari($agenda['hari_pengulangan'] ?? null, (int) $mulaiSeri->format('N'));
        $durasi = (int) $mulaiSeri->diff($selesaiSeri)->format('%a');
        $tanggalTerakhir = $sampai;
        if ($batasPengulangan !== null && $batasPengulangan < $tanggalTerakhir) {
            $tanggalTerakhir = $batasPengulangan;
        }

        $hasil = [];
        $nomorKejadian = 0;

        // Pemindaian dimulai dari awal seri agar batas jumlah pengulangan akurat.
        for ($tanggal = $mulaiSeri; $tanggal <= $tanggalTerakhir; $tanggal = $tanggal->modify('+1 day')) {
            if (!$this->cocok($tanggal, $mulaiSeri, $aturan, $interval, $hari)) {
                continue;
            }

            $nomorKejadian++;
            if ($jumlahMaksimal !== null && $nomorKejadian > $jumlahMaksimal) {
                break;
            }

            $akhirKejadian = $tanggal->modify('+' . $durasi . ' day');
            if ($akhirKejadian < $dari || $tanggal > $sampai) {
                continue;
            }

            $hasil[] = [
                'tanggal_mulai_asli' => $tanggal->format('Y-m-d'),
                'tanggal_mulai' => $tanggal->format('Y-m-d'),
                'tanggal_selesai' => $akhirKejadian->format('Y-m-d'),
                'nomor_kejadian' => $nomorKejadian,
                'status_agenda' => (string) ($agenda['status_agenda'] ?? 'TERJADWAL'),
                'dibatalkan' => false,
                'agenda_id' => (int) ($agenda['id'] ?? 0),
                'judul_agenda' => (string) ($agenda['judul_agenda'] ?? ''),
                'sepanjang_hari' => (bool) ($agenda['sepanjang_hari'] ?? false),
                'waktu_mulai' => $agenda['waktu_mulai'] ?? null,
                'waktu_selesai' => $agenda['waktu_selesai'] ?? null,
            ];
        }

        return $hasil;
    }

    /**
     * Menerapkan perubahan per kejadian tanpa mengubah aturan seri induk.
     * Pengecualian dibaca berdasarkan tanggal_mulai_asli.
     */
    public function terapkanPengecualian(array $kejadian, array $pengecualian): array
    {
        $indeks = [];
        foreach ($pengecualian as $baris) {
            if (!empty($baris['tanggal_mulai_asli'])) {
                $indeks[$baris['tanggal_mulai_asli']] = $baris;
            }
        }

        $hasil = [];
        foreach ($kejadian as $item) {
            $asli = $item['tanggal_mulai_asli'];
            if (!isset($indeks[$asli])) {
                $hasil[] = $item;
                continue;
            }

            $ubah = $indeks[$asli];
            if (!empty($ubah['dibatalkan'])) {
                continue;
            }

            foreach (['tanggal_mulai', 'tanggal_selesai', 'waktu_mulai', 'waktu_selesai', 'status_kejadian'] as $kolom) {
                if (array_key_exists($kolom, $ubah) && $ubah[$kolom] !== null) {
                    $tujuan = $kolom === 'status_kejadian' ? 'status_agenda' : $kolom;
                    $item[$tujuan] = $ubah[$kolom];
                }
            }
            $item['pengecualian'] = true;
            $hasil[] = $item;
        }

        return $hasil;
    }

    private function cocok(
        DateTimeImmutable $tanggal,
        DateTimeImmutable $awal,
        string $aturan,
        int $interval,
        array $hari
    ): bool {
        $selisihHari = (int) $awal->diff($tanggal)->format('%a');

        if ($aturan === 'TIDAK') {
            return $selisihHari === 0;
        }
        if ($aturan === 'HARIAN') {
            return $selisihHari % $interval === 0;
        }
        if ($aturan === 'MINGGUAN') {
            $awalPekan = $awal->modify('monday this week');
            $pekanTanggal = $tanggal->modify('monday this week');
            $selisihPekan = intdiv((int) $awalPekan->diff($pekanTanggal)->format('%a'), 7);
            return $selisihPekan % $interval === 0
                && in_array((int) $tanggal->format('N'), $hari, true);
        }
        if ($aturan === 'BULANAN') {
            $selisihBulan = ((int) $tanggal->format('Y') - (int) $awal->format('Y')) * 12
                + (int) $tanggal->format('n') - (int) $awal->format('n');
            return $selisihBulan % $interval === 0
                && $tanggal->format('j') === $awal->format('j');
        }
        if ($aturan === 'TAHUNAN') {
            $selisihTahun = (int) $tanggal->format('Y') - (int) $awal->format('Y');
            return $selisihTahun % $interval === 0
                && $tanggal->format('m-d') === $awal->format('m-d');
        }

        return false;
    }

    private function daftarHari(mixed $nilai, int $hariAwal): array
    {
        if ($nilai === null || $nilai === '') {
            return [$hariAwal];
        }

        if (is_string($nilai)) {
            $nilai = json_decode($nilai, true) ?? explode(',', $nilai);
        }
        if (!is_array($nilai)) {
            throw new InvalidArgumentException('Daftar hari pengulangan tidak valid.');
        }

        $hari = array_values(array_unique(array_map('intval', $nilai)));
        foreach ($hari as $angka) {
            if ($angka < 1 || $angka > 7) {
                throw new InvalidArgumentException('Hari pengulangan harus bernilai 1 sampai 7.');
            }
        }
        sort($hari);
        return $hari ?: [$hariAwal];
    }

    private function tanggal(mixed $nilai, string $label): DateTimeImmutable
    {
        if (!is_string($nilai) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)) {
            throw new InvalidArgumentException($label . ' harus menggunakan format YYYY-MM-DD.');
        }

        $tanggal = DateTimeImmutable::createFromFormat('!Y-m-d', $nilai, new DateTimeZone('UTC'));
        $kesalahan = DateTimeImmutable::getLastErrors();
        if (!$tanggal || ($kesalahan !== false && ($kesalahan['warning_count'] > 0 || $kesalahan['error_count'] > 0))
            || $tanggal->format('Y-m-d') !== $nilai) {
            throw new InvalidArgumentException($label . ' tidak valid.');
        }
        return $tanggal;
    }
}
