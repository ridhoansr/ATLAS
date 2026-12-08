<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

class DpaImporService
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Menyimpan hasil ekstraksi yang sudah dinormalisasi sebagai versi DRAFT.
     * Metode ini belum membaca PDF/OCR; sumber ekstraksi akan dihubungkan pada
     * tahap berikutnya. Tidak ada versi yang diaktifkan oleh proses impor ini.
     */
    public function simpanHasilEkstraksi(array $input, int $workspaceId, int $penggunaId): array
    {
        $this->validasiStruktur($input);

        $jenis = strtoupper(trim($input['jenis_versi']));
        if (!in_array($jenis, ['MURNI', 'PERGESERAN', 'PERUBAHAN'], true)) {
            throw new RuntimeException('Jenis versi dokumen tidak valid.');
        }

        $tahun = (int) $input['tahun_anggaran'];
        if ($tahun < 2000 || $tahun > 2200) {
            throw new RuntimeException('Tahun anggaran tidak valid.');
        }

        $waktu = date('Y-m-d H:i:s');
        $this->db->transBegin();

        try {
            $dpa = $this->db->table('dpa')
                ->where('workspace_id', $workspaceId)
                ->where('nomor_dpa', trim($input['nomor_dpa']))
                ->where('tahun_anggaran', $tahun)
                ->get()->getRowArray();

            if (!$dpa) {
                $this->db->table('dpa')->insert([
                    'workspace_id' => $workspaceId,
                    'nomor_dpa' => trim($input['nomor_dpa']),
                    'tahun_anggaran' => $tahun,
                    'nama_dokumen' => $input['nama_dokumen'] ?? null,
                    'status_aktif' => 1,
                    'dibuat_oleh' => $penggunaId,
                    'dibuat_pada' => $waktu,
                ]);
                $dpaId = (int) $this->db->insertID();
            } else {
                $dpaId = (int) $dpa['id'];
            }

            $versiTerakhir = $this->db->table('dpa_versi')
                ->where('dpa_id', $dpaId)
                ->orderBy('nomor_versi', 'DESC')
                ->get()->getRowArray();

            if (!$versiTerakhir && $jenis !== 'MURNI') {
                throw new RuntimeException('Versi pertama dokumen wajib berupa DPA Murni.');
            }
            if ($versiTerakhir && $jenis === 'MURNI') {
                throw new RuntimeException('DPA Murni sudah tercatat. Gunakan jenis versi pergeseran atau perubahan.');
            }

            $nomorVersi = $versiTerakhir ? ((int) $versiTerakhir['nomor_versi'] + 1) : 1;
            $this->db->table('dpa_versi')->insert([
                'dpa_id' => $dpaId,
                'nomor_versi' => $nomorVersi,
                'jenis_versi' => $jenis,
                'status_versi' => 'DRAFT',
                'dokumen_pdf' => $input['lokasi_file'] ?? null,
                'catatan' => $input['catatan'] ?? null,
                'tanggal_dokumen' => $input['tanggal_dokumen'] ?? null,
                'tanggal_berlaku' => $input['tanggal_berlaku'] ?? null,
                'versi_dasar_id' => $versiTerakhir['id'] ?? null,
                'dibuat_oleh' => $penggunaId,
                'dibuat_pada' => $waktu,
            ]);
            $versiId = (int) $this->db->insertID();

            $kegiatan = $input['kegiatan'];
            $this->db->table('dpa_kegiatan')->insert([
                'dpa_versi_id' => $versiId,
                'kode_kegiatan' => trim($kegiatan['kode']),
                'uraian_kegiatan' => trim($kegiatan['uraian']),
                'pagu_kegiatan' => $this->formatRupiah($this->rupiahKeSen($kegiatan['pagu'])),
            ]);
            $kegiatanId = (int) $this->db->insertID();

            $jumlahSub = 0;
            $jumlahRekening = 0;
            foreach ($kegiatan['subkegiatan'] as $urutanSub => $sub) {
                $this->db->table('dpa_subkegiatan')->insert([
                    'dpa_kegiatan_id' => $kegiatanId,
                    'kode_subkegiatan' => trim($sub['kode']),
                    'uraian_subkegiatan' => trim($sub['uraian']),
                    'urutan' => $urutanSub + 1,
                ]);
                $subId = (int) $this->db->insertID();
                $jumlahSub++;
                $jumlahRekening += $this->simpanRekeningBertingkat(
                    $sub['rekening'], $subId, null, $workspaceId, $waktu
                );
            }

            $this->db->table('dpa_impor')->insert([
                'dpa_id' => $dpaId,
                'dpa_versi_id' => $versiId,
                'nama_file_asli' => $input['nama_file_asli'] ?? 'Data hasil ekstraksi',
                'lokasi_file' => $input['lokasi_file'] ?? 'belum-tersedia',
                'mime_type' => $input['mime_type'] ?? null,
                'hash_file' => $input['hash_file'] ?? null,
                'metode_ekstraksi' => $input['metode_ekstraksi'] ?? 'MANUAL',
                'status_impor' => 'MENUNGGU_PEMERIKSAAN',
                'hasil_ekstraksi' => json_encode($input, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'hasil_validasi' => json_encode([
                    'jumlah_subkegiatan' => $jumlahSub,
                    'jumlah_rekening' => $jumlahRekening,
                    'status' => 'STRUKTUR_TERSIMPAN_SEBAGAI_DRAFT',
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'diunggah_oleh' => $penggunaId,
                'dibuat_pada' => $waktu,
                'diubah_pada' => $waktu,
            ]);
            $imporId = (int) $this->db->insertID();

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Data impor DPA gagal disimpan.');
            }

            $this->db->transCommit();

            return [
                'dpa_id' => $dpaId,
                'dpa_versi_id' => $versiId,
                'dpa_impor_id' => $imporId,
                'nomor_versi' => $nomorVersi,
                'jumlah_subkegiatan' => $jumlahSub,
                'jumlah_rekening' => $jumlahRekening,
                'status' => 'MENUNGGU_PEMERIKSAAN',
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function simpanRekeningBertingkat(
        array $daftar,
        int $subkegiatanId,
        ?int $indukId,
        int $workspaceId,
        string $waktu
    ): int {
        $jumlahTersimpan = 0;

        foreach ($daftar as $urutan => $rekening) {
            $kode = trim((string) ($rekening['kode'] ?? ''));
            $uraian = trim((string) ($rekening['uraian'] ?? ''));
            if ($kode === '' || $uraian === '') {
                throw new RuntimeException('Kode dan uraian rekening wajib diisi.');
            }

            $nominalSen = $this->rupiahKeSen($rekening['pagu'] ?? null);
            $this->db->table('dpa_rekening')->insert([
                'dpa_subkegiatan_id' => $subkegiatanId,
                'rekening_induk_id' => $indukId,
                'kode_rekening' => $kode,
                'uraian_rekening' => $uraian,
                'jumlah_anggaran' => $this->formatRupiah($nominalSen),
                'tingkat' => $indukId === null ? 1 : $this->tingkatRekening($indukId) + 1,
                'urutan' => $urutan + 1,
                'dibuat_pada' => $waktu,
            ]);
            $rekeningId = (int) $this->db->insertID();
            $jumlahTersimpan++;

            // Setiap snapshot rekening memperoleh identitas baru terlebih dahulu.
            // Penyamaan identitas dengan versi sebelumnya hanya setelah pemeriksaan.
            $this->db->table('dpa_rekening_identitas')->insert([
                'workspace_id' => $workspaceId,
                'kode_identitas' => 'RID-' . strtoupper(bin2hex(random_bytes(12))),
                'kode_rekening_pertama' => $kode,
                'uraian_pertama' => $uraian,
                'dibuat_pada' => $waktu,
            ]);
            $identitasId = (int) $this->db->insertID();
            $this->db->table('dpa_rekening')->where('id', $rekeningId)
                ->update(['rekening_identitas_id' => $identitasId]);

            $anak = $rekening['anak'] ?? [];
            if (!is_array($anak)) {
                throw new RuntimeException('Struktur rekening anak tidak valid.');
            }
            if ($anak) {
                $jumlahTersimpan += $this->simpanRekeningBertingkat(
                    $anak, $subkegiatanId, $rekeningId, $workspaceId, $waktu
                );
                $jumlahAnakSen = $this->jumlahPaguAnak($anak);
                if ($jumlahAnakSen !== $nominalSen) {
                    throw new RuntimeException('Total pagu anak tidak sama dengan pagu rekening induk: ' . $kode);
                }
            }
        }

        return $jumlahTersimpan;
    }

    private function jumlahPaguAnak(array $anak): int
    {
        $total = 0;
        foreach ($anak as $rekening) {
            $pagu = $this->rupiahKeSen($rekening['pagu'] ?? null);
            $cucu = $rekening['anak'] ?? [];
            $total += $cucu ? $this->jumlahPaguAnak($cucu) : $pagu;
        }
        return $total;
    }

    private function tingkatRekening(int $rekeningId): int
    {
        $row = $this->db->table('dpa_rekening')->select('tingkat')->where('id', $rekeningId)->get()->getRowArray();
        return (int) ($row['tingkat'] ?? 0);
    }

    private function validasiStruktur(array $input): void
    {
        foreach (['nomor_dpa', 'tahun_anggaran', 'jenis_versi', 'kegiatan'] as $field) {
            if (!isset($input[$field]) || $input[$field] === '') {
                throw new RuntimeException('Data ' . $field . ' wajib diisi.');
            }
        }

        if (trim((string) $input['nomor_dpa']) === '') {
            throw new RuntimeException('Nomor DPA wajib diisi.');
        }

        $kegiatan = $input['kegiatan'];
        if (!is_array($kegiatan)
            || trim((string) ($kegiatan['kode'] ?? '')) === ''
            || trim((string) ($kegiatan['uraian'] ?? '')) === ''
            || !isset($kegiatan['pagu'])
            || !isset($kegiatan['subkegiatan'])
            || !is_array($kegiatan['subkegiatan'])
            || count($kegiatan['subkegiatan']) === 0) {
            throw new RuntimeException('Struktur kegiatan dan minimal satu subkegiatan wajib tersedia.');
        }

        $totalSub = 0;
        foreach ($kegiatan['subkegiatan'] as $sub) {
            if (trim((string) ($sub['kode'] ?? '')) === ''
                || trim((string) ($sub['uraian'] ?? '')) === ''
                || empty($sub['rekening']) || !is_array($sub['rekening'])) {
                throw new RuntimeException('Setiap subkegiatan wajib memiliki kode, uraian, dan rekening.');
            }
            $totalSub += $this->jumlahPaguAnak($sub['rekening']);
        }

        if ($totalSub !== $this->rupiahKeSen($kegiatan['pagu'])) {
            throw new RuntimeException('Total pagu rekening akhir tidak sama dengan pagu kegiatan.');
        }
    }

    /**
     * Konversi nilai rupiah ke satuan sen tanpa operasi float.
     * Terima format angka polos atau format Indonesia (contoh 1.234.567,89).
     */
    private function rupiahKeSen($nilai): int
    {
        if (!is_string($nilai) && !is_int($nilai) && !is_float($nilai)) {
            throw new RuntimeException('Nilai pagu tidak valid.');
        }

        $teks = trim((string) $nilai);
        if ($teks === '') {
            throw new RuntimeException('Nilai pagu tidak boleh kosong.');
        }

        $teks = preg_replace('/[^0-9,.-]/u', '', $teks);
        if (str_contains($teks, ',')) {
            $teks = str_replace('.', '', $teks);
            $teks = str_replace(',', '.', $teks);
        }

        if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $teks)) {
            throw new RuntimeException('Format nilai pagu tidak valid: ' . $nilai);
        }

        [$rupiah, $pecahan] = array_pad(explode('.', $teks, 2), 2, '0');
        return ((int) $rupiah * 100) + (int) str_pad($pecahan, 2, '0');
    }

    private function formatRupiah(int $sen): string
    {
        return intdiv($sen, 100) . '.' . str_pad((string) ($sen % 100), 2, '0');
    }
}
