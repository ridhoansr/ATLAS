<?php

namespace App\Services;

use RuntimeException;

/**
 * Ekstraksi awal dokumen DPA menggunakan Poppler pdftotext.
 * Hasil hanya berupa kandidat untuk pratinjau; tidak membuat versi atau
 * menyimpan struktur anggaran ke tabel DPA.
 */
class DpaPdfEkstraksiService
{
    public function ekstrak(string $filePath, string $jenis): array
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new RuntimeException('Berkas PDF tidak ditemukan atau tidak dapat dibaca.');
        }
        if (!function_exists('proc_open')) {
            throw new RuntimeException('Fitur ekstraksi membutuhkan proc_open yang aktif pada PHP.');
        }

        $bin = trim((string) env('ATLAS_PDFTOTEXT_PATH', 'pdftotext'));
        $perintah = [$bin, '-layout', '-enc', 'UTF-8', $filePath, '-'];
        $deskriptor = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $proses = @proc_open($perintah, $deskriptor, $pipa);
        if (!is_resource($proses)) {
            throw new RuntimeException('Poppler pdftotext tidak ditemukan. Pasang Poppler dan atur ATLAS_PDFTOTEXT_PATH.');
        }

        fclose($pipa[0]);
        stream_set_timeout($pipa[1], 60);
        stream_set_timeout($pipa[2], 10);
        $teks = stream_get_contents($pipa[1]);
        $galat = stream_get_contents($pipa[2]);
        fclose($pipa[1]);
        fclose($pipa[2]);
        $kodeKeluar = proc_close($proses);

        if ($kodeKeluar !== 0 || trim((string) $teks) === '') {
            throw new RuntimeException('PDF tidak berhasil dibaca sebagai teks. Dokumen mungkin berupa hasil pindai; OCR diperlukan. ' . trim((string) $galat));
        }

        $teks = str_replace(["\r\n", "\r"], "\n", (string) $teks);
        $baris = preg_split('/\n/u', $teks);
        $akun = [];
        $jumlahHalaman = preg_match_all('/\f/u', $teks) + 1;
        foreach ($baris as $nomorBaris => $barisTeks) {
            $barisTeks = trim(preg_replace('/\s+/u', ' ', $barisTeks));
            if ($barisTeks === '') continue;

            // Hanya ambil baris yang diawali kode rekening numerik bertingkat.
            if (preg_match('/^(\d+(?:\.\d+){0,8})\s+(.+?)\s+(?:Rp\s*)?([\d.]+,\d{2})$/u', $barisTeks, $m)) {
                $akun[] = [
                    'kode' => $m[1],
                    'uraian' => trim($m[2]),
                    'nilai_terbaca' => $m[3],
                    'baris_sumber' => $nomorBaris + 1,
                    'perlu_pemeriksaan' => true,
                ];
            }
        }

        $nomorLabel = $jenis === 'MURNI' ? 'Nomor DPA' : 'Nomor DPPA';
        $nomor = null;
        if (preg_match('/Nomor\s+(?:DPA|DPPA)\s*:\s*([^\n]+)/iu', $teks, $m)) {
            $nomor = trim($m[1]);
        }
        $tahun = null;
        if (preg_match('/TAHUN\s+ANGGARAN\s+(\d{4})/iu', $teks, $m)) {
            $tahun = (int) $m[1];
        }
        $kegiatan = null;
        if (preg_match('/^Kegiatan\s*:\s*([^\n]+)/imu', $teks, $m)) {
            $kegiatan = trim($m[1]);
        }
        $subkegiatan = [];
        if (preg_match('/^Sub Kegiatan\s*:\s*([^\n]+(?:\n\s+[^\n]+)?)/imu', $teks, $m)) {
            $subkegiatan[] = trim(preg_replace('/\s+/u', ' ', $m[1]));
        }

        return [
            'metode' => 'PDFTOTEXT',
            'jenis_versi' => strtoupper($jenis),
            'jumlah_halaman' => $jumlahHalaman,
            'nomor_dokumen' => $nomor,
            'tahun_anggaran' => $tahun,
            'kegiatan_terbaca' => $kegiatan,
            'subkegiatan_terbaca' => $subkegiatan,
            'jumlah_kandidat_rekening' => count($akun),
            'kandidat_rekening' => $akun,
            'teks_lengkap' => $teks,
            'catatan' => [
                'Nilai rekening adalah kandidat berdasarkan baris teks dan wajib diperiksa.',
                'Baris rincian belanja [#] dan [-] tidak diperlakukan sebagai rekening.',
                'Pagu induk dan pagu anak belum disahkan oleh parser ini.',
                'Dokumen DPPA memerlukan pemeriksaan kolom sebelum, setelah, dan selisih secara khusus.',
            ],
        ];
    }
}
