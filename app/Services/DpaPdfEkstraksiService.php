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
        $subkegiatan = [];
        $subAktif = null;
        $kegiatan = ['kode' => null, 'uraian' => null, 'pagu' => null];

        foreach ($baris as $nomorBaris => $barisAsli) {
            $barisTeks = trim((string) $barisAsli);
            if ($barisTeks === '') continue;

            if (preg_match('/^Kegiatan\s*:\s*([0-9.]+)\s*-\s*(.*)$/iu', $barisTeks, $m)) {
                $kegiatan['kode'] = trim($m[1]);
                $kegiatan['uraian'] = trim($m[2]);
                if (isset($baris[$nomorBaris + 1])) {
                    $lanjutan = trim((string) $baris[$nomorBaris + 1]);
                    if ($lanjutan !== '' && !preg_match('/^(Organisasi|Unit|Alokasi Tahun|Masukan|Keluaran|Hasil|Sub Kegiatan)\s*[: ]/iu', $lanjutan)) {
                        $kegiatan['uraian'] = trim($kegiatan['uraian'] . ' ' . $lanjutan);
                    }
                }
                continue;
            }

            if (preg_match('/^Sub Kegiatan\s*:\s*([0-9.]+)\s*-\s*(.*)$/iu', $barisTeks, $m)) {
                $subAktif = ['kode' => trim($m[1]), 'uraian' => trim($m[2]), 'pagu' => null];
                if (isset($baris[$nomorBaris + 1])) {
                    $lanjutan = trim((string) $baris[$nomorBaris + 1]);
                    if ($lanjutan !== '' && !preg_match('/^(Sumber Pendanaan|Lokasi|Keluaran Sub Kegiatan|Waktu Pelaksanaan|Keterangan|Rincian Perhitungan)\s*[: ]/iu', $lanjutan)) {
                        $subAktif['uraian'] = trim($subAktif['uraian'] . ' ' . $lanjutan);
                    }
                }
                $subkegiatan[$subAktif['kode']] = $subAktif;
                continue;
            }

            // Pagu kegiatan dibaca dari indikator Masukan/Dana Yang Dibutuhkan.
            if ($kegiatan['pagu'] === null
                && preg_match('/Masukan\s+Dana Yang Dibutuhkan.*?Rp\s*([\d.]+,\d{2})/iu', $barisTeks, $m)) {
                $kegiatan['pagu'] = $m[1];
            }

            // Baris rekening dimulai kode akun; rincian belanja non-rekening diabaikan.
            if (!preg_match('/^(\s*)(\d+(?:\.\d+){0,8})\s+(.+)$/u', (string) $barisAsli, $awal)) continue;
            $indentasi = strlen($awal[1]);
            $kode = $awal[2];
            // Kode satu digit hanya diterima sebagai rekening induk bila berada di kolom kiri.
            // Baris rincian pengadaan seperti "4 Orang / Hari" biasanya jauh menjorok ke kanan.
            if (strpos($kode, '.') === false && $indentasi > 8) continue;
            $sisa = trim($awal[3]);
            preg_match_all('/(?:\(\s*)?Rp\s*([\d.]+,\d{2})(?:\s*\))?/u', $sisa, $nilai);
            $angka = $nilai[1] ?? [];
            $posisi = stripos($sisa, 'Rp');
            if ($posisi === false || count($angka) === 0) continue;

            $uraian = trim(substr($sisa, 0, $posisi));
            $uraian = preg_replace('/\s+/u', ' ', $uraian);
            if ($uraian === '') continue;

            $item = [
                'kode' => $kode,
                'uraian' => $uraian,
                'tingkat' => substr_count($kode, '.') + 1,
                'baris_sumber' => $nomorBaris + 1,
                'kode_subkegiatan' => $subAktif['kode'] ?? null,
                'uraian_subkegiatan' => $subAktif['uraian'] ?? null,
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
                $item['catatan_parser'] = 'Kolom sebelum/sesudah/selisih tidak terbaca lengkap.';
            }

            if ($subAktif !== null && !isset($subkegiatan[$subAktif['kode']]['pagu'])) {
                // Pagu subkegiatan dihitung kembali dari rekening daun saat validasi struktur.
                $subkegiatan[$subAktif['kode']]['pagu'] = null;
            }
            $akun[] = $item;
        }

        $nomor = null;
        if (preg_match('/Nomor\s+(?:DPA|DPPA)\s*:\s*([^\n]+)/iu', $teks, $m)) $nomor = trim($m[1]);
        $tahun = null;
        if (preg_match('/TAHUN\s+ANGGARAN\s+(\d{4})/iu', $teks, $m)) $tahun = (int) $m[1];

        // Hitung pagu subkegiatan dari rekening daun, bukan dari rincian pengadaan.
        foreach ($subkegiatan as $kodeSub => &$sub) {
            $daftarSub = array_values(array_filter($akun, static fn(array $r): bool =>
                (string) ($r['kode_subkegiatan'] ?? '') === (string) $kodeSub
            ));
            $totalSen = 0;
            $lengkap = count($daftarSub) > 0;
            foreach ($daftarSub as $rekening) {
                $punyaAnak = false;
                foreach ($daftarSub as $calonAnak) {
                    if (str_starts_with($calonAnak['kode'], $rekening['kode'] . '.')) {
                        $punyaAnak = true;
                        break;
                    }
                }
                if ($punyaAnak) continue;
                $nominal = $rekening['pagu_sesudah'] ?? $rekening['pagu'] ?? null;
                if ($nominal === null) {
                    $lengkap = false;
                    continue;
                }
                $totalSen += $this->rupiahKeSen($nominal);
            }
            $sub['pagu'] = $lengkap ? $this->formatRupiah($totalSen) : null;
        }
        unset($sub);

        $subkegiatanHasil = array_values($subkegiatan);
        $subPertama = $subkegiatanHasil[0] ?? null;
        $kegiatanTeks = trim(($kegiatan['kode'] ?? '') . ' - ' . ($kegiatan['uraian'] ?? ''), ' -');
        $subkegiatanTeks = $subPertama
            ? trim($subPertama['kode'] . ' - ' . $subPertama['uraian'], ' -')
            : null;

        return [
            'metode' => 'PDFTOTEXT',
            'jenis_versi' => $jenis,
            'jumlah_halaman' => substr_count($teks, "\f") + 1,
            'nomor_dokumen' => $nomor,
            'tahun_anggaran' => $tahun,
            'kegiatan_terbaca' => $kegiatanTeks ?: null,
            'kegiatan' => $kegiatan,
            'subkegiatan' => $subkegiatanHasil,
            'subkegiatan_terbaca' => $subkegiatanTeks,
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

    private function rupiahKeSen(string $nilai): int
    {
        $teks = trim($nilai);
        if (str_contains($teks, ',')) {
            $teks = str_replace('.', '', $teks);
            $teks = str_replace(',', '.', $teks);
        }
        $bagian = explode('.', $teks, 2);
        $rupiah = (int) preg_replace('/\D/', '', $bagian[0]);
        $sen = (int) substr(str_pad(preg_replace('/\D/', '', $bagian[1] ?? ''), 2, '0'), 0, 2);
        return ($rupiah * 100) + $sen;
    }

    private function formatRupiah(int $sen): string
    {
        $negatif = $sen < 0;
        $sen = abs($sen);
        return ($negatif ? '-' : '') . number_format(intdiv($sen, 100), 0, ',', '.') . ',' . str_pad((string) ($sen % 100), 2, '0', STR_PAD_LEFT);
    }
}
