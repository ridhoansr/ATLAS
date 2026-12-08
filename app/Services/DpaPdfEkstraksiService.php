<?php

namespace App\Services;

use RuntimeException;

/**
 * Ekstraksi kandidat struktur rekening DPA/DPPA.
 * Hasil tidak pernah langsung diaktifkan sebagai pagu.
 */
class DpaPdfEkstraksiService
{
    public function ekstrak(string $filePath, string $jenis): array
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new RuntimeException('Berkas PDF tidak ditemukan atau tidak dapat dibaca.');
        }
        if (!function_exists('proc_open')) {
            throw new RuntimeException('Ekstraksi memerlukan proc_open yang aktif pada PHP.');
        }

        $bin = trim((string) env('ATLAS_PDFTOTEXT_PATH', 'pdftotext'));
        $proses = @proc_open(
            [$bin, '-layout', '-enc', 'UTF-8', $filePath, '-'],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipa
        );
        if (!is_resource($proses)) {
            throw new RuntimeException('Poppler pdftotext tidak tersedia. Periksa ATLAS_PDFTOTEXT_PATH dan izin eksekusi hosting.');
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
            throw new RuntimeException('Teks PDF tidak dapat dibaca. Dokumen mungkin berupa hasil scan sehingga memerlukan OCR. ' . trim((string) $galat));
        }

        $teks = str_replace(["\r\n", "\r"], "\n", (string) $teks);
        $baris = preg_split('/\n/u', $teks);
        $jenis = strtoupper($jenis);
        $akun = [];

        foreach ($baris as $nomorBaris => $barisTeks) {
            $barisTeks = trim((string) $barisTeks);
            if ($barisTeks === '') continue;

            // Baris rekening dimulai kode akun; rincian belanja tidak memakai pola ini.
            if (!preg_match('/^\s*(\d+(?:\.\d+){0,8})\s+(.+)$/u', $barisTeks, $awal)) continue;
            $kode = $awal[1];
            $sisa = trim($awal[2]);
            preg_match_all('/(?:\(\s*)?Rp\s*([\d.]+,\d{2})(?:\s*\))?/u', $sisa, $nilai);
            $angka = $nilai[1] ?? [];
            $posisi = strpos($sisa, 'Rp');
            if ($posisi === false || count($angka) === 0) continue;

            $uraian = trim(substr($sisa, 0, $posisi));
            $uraian = preg_replace('/\s+/u', ' ', $uraian);
            if ($uraian === '') continue;

            $item = [
                'kode' => $kode,
                'uraian' => $uraian,
                'tingkat' => substr_count($kode, '.') + 1,
                'baris_sumber' => $nomorBaris + 1,
                'pagu' => null,
                'pagu_sebelum' => null,
                'pagu_sesudah' => null,
                'selisih' => null,
                'perlu_pemeriksaan' => true,
            ];

            if ($jenis === 'MURNI') {
                $item['pagu'] = $angka[count($angka) - 1];
                $item['pagu_sesudah'] = $item['pagu'];
            } elseif (count($angka) >= 3) {
                $item['pagu_sebelum'] = $angka[count($angka) - 3];
                $item['pagu_sesudah'] = $angka[count($angka) - 2];
                $potonganDelta = $nilai[0][count($angka) - 1] ?? '';
                $negatif = preg_match('/^\\(\\s*Rp/u', $potonganDelta) === 1;
                $item['selisih'] = ($negatif ? '-' : '') . $angka[count($angka) - 1];
                $item['pagu'] = $item['pagu_sesudah'];
            } else {
                // Jangan menebak kolom DPPA jika format baris tidak lengkap.
                $item['catatan_parser'] = 'Kolom sebelum/sesudah/selisih tidak terbaca lengkap.';
            }
            $akun[] = $item;
        }

        $nomor = null;
        if (preg_match('/Nomor\s+(?:DPA|DPPA)\s*:\s*([^\n]+)/iu', $teks, $m)) $nomor = trim($m[1]);
        $tahun = null;
        if (preg_match('/TAHUN\s+ANGGARAN\s+(\d{4})/iu', $teks, $m)) $tahun = (int) $m[1];
        $kegiatan = null;
        if (preg_match('/^\s*Kegiatan\s*:\s*([^\n]+)/imu', $teks, $m)) $kegiatan = trim($m[1]);
        $subkegiatan = null;
        if (preg_match('/^\s*Sub Kegiatan\s*:\s*([^\n]+)/imu', $teks, $m)) $subkegiatan = trim($m[1]);

        return [
            'metode' => 'PDFTOTEXT',
            'jenis_versi' => $jenis,
            'jumlah_halaman' => substr_count($teks, "\f") + 1,
            'nomor_dokumen' => $nomor,
            'tahun_anggaran' => $tahun,
            'kegiatan_terbaca' => $kegiatan,
            'subkegiatan_terbaca' => $subkegiatan,
            'jumlah_kandidat_rekening' => count($akun),
            'kandidat_rekening' => $akun,
            'catatan' => [
                'Nilai rekening merupakan kandidat hasil pembacaan PDF dan wajib diperiksa.',
                'Pagu induk dan pagu anak harus direkonsiliasi sebelum penyimpanan.',
                'Baris rincian belanja non-rekening tidak dimasukkan sebagai rekening.',
                $jenis === 'MURNI' ? 'Nilai pagu dibaca dari kolom anggaran DPA.' : 'Nilai DPPA dipisahkan menjadi sebelum, sesudah, dan selisih jika ketiga kolom terbaca.',
            ],
        ];
    }
}
