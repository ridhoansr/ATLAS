<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;
use Throwable;

class DpaImporController extends BaseController
{
    private function workspaceId(): int
    {
        return strtoupper((string) session()->get('workspace_kode')) === 'OFFICE'
            ? (int) session()->get('workspace_id') : 0;
    }

    private function boleh(string $aksi): bool
    {
        return (new \App\Libraries\LayananHakAkses())->boleh(
            (int) session()->get('pengguna_id'),
            $this->workspaceId(),
            'realisasi.' . $aksi
        );
    }

    private function json(array $data, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)
            ->setJSON($data + ['csrfHash' => csrf_hash()]);
    }

    public function index()
    {
        $bolehImpor = $this->boleh('impor');
        $bolehPeriksa = $this->boleh('pemeriksaan');
        $bolehSetujui = $this->boleh('persetujuan');
        if (!$bolehImpor && !$bolehPeriksa && !$bolehSetujui) {
            return redirect()->to(site_url('office/realisasi-keuangan'))
                ->with('pesan_gagal', 'Anda tidak memiliki izin mengelola pemeriksaan DPA.');
        }
        return view('atlas/realisasi-keuangan/impor', [
            'judul' => 'Impor Dokumen DPA',
            'bolehImpor' => $bolehImpor,
        ]);
    }

    /** Daftar DPA Murni yang telah disetujui dan dapat menjadi induk versi berikutnya. */
    public function daftarDpaMurni(): ResponseInterface
    {
        if (!$this->boleh('impor')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin melihat daftar DPA Murni.'], 403);
        }

        $db = db_connect();
        $dpaTertunda = $db->table('dpa_impor')
            ->select('dpa_id')
            ->whereIn('status_impor', ['DIUNGGAH', 'EKSTRAKSI_GAGAL', 'HASIL_EKSTRAKSI', 'MENUNGGU_PEMERIKSAAN'])
            ->groupBy('dpa_id')
            ->get()->getResultArray();
        $idTertunda = array_map(static fn ($baris) => (int) $baris['dpa_id'], $dpaTertunda);

        $builder = $db->table('dpa d')
            ->select('d.id, d.nomor_dpa, d.tahun_anggaran, d.nama_dokumen, v.nomor_versi, v.nomor_dokumen')
            ->join('dpa_versi v', 'v.dpa_id = d.id')
            ->where('d.workspace_id', $this->workspaceId())
            ->where('d.status_aktif', 1)
            ->where('v.jenis_versi', 'MURNI')
            ->where('v.status_versi', 'DISETUJUI');
        if ($idTertunda) {
            $builder->whereNotIn('d.id', $idTertunda);
        }
        $data = $builder
            ->orderBy('d.tahun_anggaran', 'DESC')
            ->orderBy('d.nomor_dpa', 'ASC')
            ->get()->getResultArray();

        return $this->json(['berhasil' => true, 'data' => $data]);
    }

    public function daftar(): ResponseInterface
    {
        if (!$this->boleh('impor') && !$this->boleh('pemeriksaan') && !$this->boleh('persetujuan')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin melihat daftar pemeriksaan DPA.'], 403);
        }

        $data = db_connect()->table('dpa_impor i')
            ->select("i.id, i.nama_file_asli, i.metode_ekstraksi, i.status_impor, i.dibuat_pada, d.nomor_dpa, COALESCE(v.nomor_dokumen, JSON_UNQUOTE(JSON_EXTRACT(i.hasil_ekstraksi, '$.nomor_dokumen')), d.nomor_dpa) AS nomor_dokumen, d.tahun_anggaran, i.dpa_versi_id, v.status_versi")
            ->join('dpa d', 'd.id = i.dpa_id')
            ->join('dpa_versi v', 'v.id = i.dpa_versi_id', 'left')
            ->where('d.workspace_id', $this->workspaceId())
            ->orderBy('i.id', 'DESC')
            ->get()->getResultArray();

        return $this->json(['berhasil' => true, 'data' => $data]);
    }

    public function unggah(): ResponseInterface
    {
        if (!$this->boleh('impor')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengimpor dokumen DPA.'], 403);
        }

        $jenis = strtoupper(trim((string) $this->request->getPost('jenis_versi')));
        $nomorDokumen = trim((string) $this->request->getPost('nomor_dokumen'));
        $dpaIndukId = (int) $this->request->getPost('dpa_id_induk');
        $tahunInput = (int) $this->request->getPost('tahun_anggaran');
        $file = $this->request->getFile('dokumen');

        if (!in_array($jenis, ['MURNI', 'PERGESERAN', 'PERUBAHAN'], true) || $nomorDokumen === '') {
            return $this->json(['berhasil' => false, 'pesan' => 'Jenis dan nomor dokumen wajib diisi.'], 422);
        }
        if (mb_strlen($nomorDokumen) > 150) {
            return $this->json(['berhasil' => false, 'pesan' => 'Nomor dokumen maksimal 150 karakter.'], 422);
        }
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return $this->json(['berhasil' => false, 'pesan' => 'Pilih file PDF yang valid.'], 422);
        }
        if ($file->getSizeByUnit('mb') > 20 || strtolower($file->getExtension()) !== 'pdf'
            || $file->getMimeType() !== 'application/pdf') {
            return $this->json(['berhasil' => false, 'pesan' => 'Dokumen harus berupa PDF dengan ukuran maksimal 20 MB.'], 422);
        }

        $db = db_connect();
        $workspaceId = $this->workspaceId();
        $penggunaId = (int) session()->get('pengguna_id');
        $hash = hash_file('sha256', $file->getTempName());
        $waktu = date('Y-m-d H:i:s');

        $duplikat = $db->table('dpa_impor i')
            ->join('dpa d', 'd.id = i.dpa_id')
            ->where('d.workspace_id', $workspaceId)
            ->where('i.hash_file', $hash)
            ->countAllResults();
        if ($duplikat > 0) {
            return $this->json(['berhasil' => false, 'pesan' => 'File yang sama sudah pernah diunggah pada workspace ini.'], 409);
        }

        $dpa = null;
        if ($jenis === 'MURNI') {
            $tahun = $tahunInput;
            if ($tahun < 2000 || $tahun > 2200 || $dpaIndukId > 0) {
                return $this->json(['berhasil' => false, 'pesan' => 'Tahun anggaran DPA Murni tidak valid.'], 422);
            }
            $sudahAda = $db->table('dpa')
                ->where('workspace_id', $workspaceId)
                ->where('nomor_dpa', $nomorDokumen)
                ->where('tahun_anggaran', $tahun)
                ->countAllResults();
            if ($sudahAda > 0) {
                return $this->json(['berhasil' => false, 'pesan' => 'Nomor DPA Murni untuk tahun tersebut sudah terdaftar. Pilih DPA Murni yang tersedia jika ingin mengunggah versi berikutnya.'], 409);
            }
        } else {
            if ($dpaIndukId < 1) {
                return $this->json(['berhasil' => false, 'pesan' => 'Pilih DPA Murni yang akan menjadi induk dokumen ini.'], 422);
            }
            $dpa = $db->table('dpa d')
                ->select('d.*')
                ->where('d.id', $dpaIndukId)
                ->where('d.workspace_id', $workspaceId)
                ->where('d.status_aktif', 1)
                ->get()->getRowArray();
            if (!$dpa) {
                return $this->json(['berhasil' => false, 'pesan' => 'DPA Murni tidak ditemukan atau tidak aktif pada workspace ini.'], 404);
            }
            $tahun = (int) $dpa['tahun_anggaran'];
            $versiMurni = $db->table('dpa_versi')
                ->where('dpa_id', $dpaIndukId)
                ->where('jenis_versi', 'MURNI')
                ->where('status_versi', 'DISETUJUI')
                ->countAllResults();
            if ($versiMurni < 1) {
                return $this->json(['berhasil' => false, 'pesan' => 'DPA Murni induk harus sudah diperiksa dan disetujui.'], 422);
            }
            $imporBerjalan = $db->table('dpa_impor')
                ->where('dpa_id', $dpaIndukId)
                ->whereIn('status_impor', ['DIUNGGAH', 'EKSTRAKSI_GAGAL', 'HASIL_EKSTRAKSI', 'MENUNGGU_PEMERIKSAAN'])
                ->countAllResults();
            if ($imporBerjalan > 0) {
                return $this->json(['berhasil' => false, 'pesan' => 'Masih ada dokumen DPA yang belum selesai diperiksa. Selesaikan pemeriksaan tersebut sebelum mengunggah versi berikutnya.'], 409);
            }
            $nomorDipakai = $db->table('dpa_versi')
                ->where('dpa_id', $dpaIndukId)
                ->where('nomor_dokumen', $nomorDokumen)
                ->countAllResults();
            if ($nomorDipakai > 0) {
                return $this->json(['berhasil' => false, 'pesan' => 'Nomor dokumen tersebut sudah digunakan pada rangkaian DPA ini.'], 409);
            }
        }

        $db->transBegin();
        try {
            if ($jenis === 'MURNI') {
                $db->table('dpa')->insert([
                    'workspace_id' => $workspaceId,
                    'nomor_dpa' => $nomorDokumen,
                    'tahun_anggaran' => $tahun,
                    'nama_dokumen' => $file->getClientName(),
                    'status_aktif' => 1,
                    'dibuat_oleh' => $penggunaId,
                    'dibuat_pada' => $waktu,
                ]);
                $dpaId = (int) $db->insertID();
            } else {
                $dpaId = (int) $dpa['id'];
            }

            $direktori = WRITEPATH . 'uploads/dpa/' . $workspaceId;
            if (!is_dir($direktori) && !mkdir($direktori, 0750, true) && !is_dir($direktori)) {
                throw new RuntimeException('Direktori penyimpanan dokumen tidak dapat dibuat.');
            }
            $namaSimpan = $hash . '.pdf';
            $file->move($direktori, $namaSimpan, true);
            $lokasi = 'uploads/dpa/' . $workspaceId . '/' . $namaSimpan;

            $db->table('dpa_impor')->insert([
                'dpa_id' => $dpaId,
                'dpa_versi_id' => null,
                'nama_file_asli' => $file->getClientName(),
                'lokasi_file' => $lokasi,
                'mime_type' => 'application/pdf',
                'hash_file' => $hash,
                'metode_ekstraksi' => 'BELUM_DIEKSTRAK',
                'status_impor' => 'DIUNGGAH',
                'hasil_ekstraksi' => json_encode([
                    'jenis_versi' => $jenis,
                    'nomor_dokumen' => $nomorDokumen,
                    'dpa_id_induk' => $dpaId,
                    'tahun_anggaran' => $tahun,
                ], JSON_UNESCAPED_UNICODE),
                'diunggah_oleh' => $penggunaId,
                'dibuat_pada' => $waktu,
                'diubah_pada' => $waktu,
            ]);
            $imporId = (int) $db->insertID();

            if ($db->transStatus() === false) {
                throw new RuntimeException('Metadata dokumen gagal disimpan.');
            }
            $db->transCommit();

            return $this->json([
                'berhasil' => true,
                'pesan' => 'Dokumen berhasil diunggah dan menunggu proses ekstraksi.',
                'id' => $imporId,
                'status' => 'DIUNGGAH',
            ], 201);
        } catch (Throwable $e) {
            $db->transRollback();
            if (isset($lokasi) && is_file(WRITEPATH . $lokasi)) {
                @unlink(WRITEPATH . $lokasi);
            }
            log_message('error', 'Unggah DPA gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Dokumen gagal disimpan. Periksa log aplikasi.'], 500);
        }
    }
    /** Membaca PDF dan membandingkan kandidat rekening dengan versi DPA terakhir. */
    public function ekstrak(int $id): ResponseInterface
    {
        if (!$this->boleh('ekstrak')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengekstrak dokumen.'], 403);
        }

        $db = db_connect();
        $impor = $db->table('dpa_impor i')
            ->select('i.*, d.workspace_id, d.id AS dokumen_dpa_id')
            ->join('dpa d', 'd.id = i.dpa_id')
            ->where('i.id', $id)
            ->where('d.workspace_id', $this->workspaceId())
            ->get()->getRowArray();

        if (!$impor) return $this->json(['berhasil' => false, 'pesan' => 'Dokumen impor tidak ditemukan.'], 404);
        if (!in_array($impor['status_impor'], ['DIUNGGAH', 'EKSTRAKSI_GAGAL'], true)) {
            return $this->json(['berhasil' => false, 'pesan' => 'Status dokumen tidak mengizinkan ekstraksi ulang.'], 409);
        }

        $metadata = json_decode((string) $impor['hasil_ekstraksi'], true) ?: [];
        $jenis = strtoupper((string) ($metadata['jenis_versi'] ?? ''));
        $lokasi = WRITEPATH . ltrim((string) $impor['lokasi_file'], '/\\\\');
        try {
            $hasil = (new \App\Services\DpaPdfEkstraksiService())->ekstrak($lokasi, $jenis);
            // Nomor resmi mengikuti input pengguna; hasil pembacaan PDF hanya menjadi pembanding.
            $hasil['nomor_dokumen_terbaca'] = $hasil['nomor_dokumen'] ?? null;
            $hasil['nomor_dokumen'] = $metadata['nomor_dokumen'] ?? ($hasil['nomor_dokumen'] ?? null);
            $hasil['jenis_versi'] = $jenis;
            $hasil['perbandingan'] = [
                'status' => 'TIDAK_DIBANDINGKAN',
                'ringkasan' => ['tetap' => 0, 'berubah' => 0, 'baru' => 0, 'tidak_ditemukan' => 0],
                'rekening' => [],
            ];

            if ($jenis !== 'MURNI') {
                $versiDasar = $db->table('dpa_versi')
                    ->where('dpa_id', (int) $impor['dokumen_dpa_id'])
                    ->where('status_versi', 'DISETUJUI')
                    ->orderBy('nomor_versi', 'DESC')->get()->getRowArray();

                if ($versiDasar) {
                    $kegiatan = $db->table('dpa_kegiatan')->where('dpa_versi_id', $versiDasar['id'])->get()->getRowArray();
                    $lama = [];
                    if ($kegiatan) {
                        $sub = $db->table('dpa_subkegiatan')->where('dpa_kegiatan_id', $kegiatan['id'])->get()->getResultArray();
                        foreach ($sub as $s) {
                            $rows = $db->table('dpa_rekening')->where('dpa_subkegiatan_id', $s['id'])->get()->getResultArray();
                            foreach ($rows as $r) $lama[$r['kode_rekening']] = $r;
                        }
                    }

                    $baru = [];
                    foreach ($hasil['kandidat_rekening'] as &$kandidat) {
                        $kode = $kandidat['kode'];
                        $lamaRow = $lama[$kode] ?? null;
                        if (!$lamaRow) {
                            $kandidat['status_perbandingan'] = 'BARU';
                            $hasil['perbandingan']['ringkasan']['baru']++;
                        } else {
                            $nilaiLama = $this->rupiahKeSen($lamaRow['jumlah_anggaran']);
                            $nilaiBaru = $kandidat['pagu_sesudah'] ?? null;
                            $kandidat['pagu_versi_sebelumnya'] = $lamaRow['jumlah_anggaran'];

                            if ($nilaiBaru === null || $nilaiBaru === '') {
                                $kandidat['status_perbandingan'] = 'PERLU_DICEK';
                                $hasil['perbandingan']['ringkasan']['perlu_diperiksa'] =
                                    ($hasil['perbandingan']['ringkasan']['perlu_diperiksa'] ?? 0) + 1;
                            } else {
                                $nilaiBaruSen = $this->rupiahKeSen($nilaiBaru);
                                $kandidat['status_perbandingan'] = $nilaiLama === $nilaiBaruSen ? 'TETAP' : 'BERUBAH';
                                $hasil['perbandingan']['ringkasan'][strtolower($kandidat['status_perbandingan'])]++;
                            }
                            unset($lama[$kode]);
                        }
                        $baru[] = $kode;
                    }
                    unset($kandidat);
                    foreach ($lama as $rowLama) {
                        $hasil['perbandingan']['rekening'][] = [
                            'kode' => $rowLama['kode_rekening'],
                            'uraian' => $rowLama['uraian_rekening'],
                            'pagu_sebelumnya' => $rowLama['jumlah_anggaran'],
                            'status_perbandingan' => 'TIDAK_DITEMUKAN',
                        ];
                        $hasil['perbandingan']['ringkasan']['tidak_ditemukan']++;
                    }
                    $hasil['perbandingan']['status'] = 'DIBANDINGKAN_BERDASARKAN_KODE';
                } else {
                    $hasil['perbandingan']['status'] = 'VERSI_DASAR_BELUM_DISETUJUI';
                }
            }

            $db->table('dpa_impor')->where('id', $id)->update([
                'metode_ekstraksi' => $hasil['metode'],
                'status_impor' => 'HASIL_EKSTRAKSI',
                'hasil_ekstraksi' => json_encode($hasil, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'catatan_kesalahan' => null,
                'diubah_pada' => date('Y-m-d H:i:s'),
            ]);
            if ($db->transStatus() === false) throw new RuntimeException('Hasil ekstraksi gagal disimpan.');

            return $this->json([
                'berhasil' => true,
                'pesan' => 'PDF berhasil diekstrak. Hasil perbandingan masih perlu diverifikasi.',
                'hasil' => [
                    'jumlah_halaman' => $hasil['jumlah_halaman'],
                    'jumlah_kandidat_rekening' => $hasil['jumlah_kandidat_rekening'],
                    'nomor_dokumen' => $hasil['nomor_dokumen'],
                    'kegiatan_terbaca' => $hasil['kegiatan_terbaca'],
                    'perbandingan' => $hasil['perbandingan'],
                ],
            ]);
        } catch (Throwable $e) {
            $db->table('dpa_impor')->where('id', $id)->update([
                'status_impor' => 'EKSTRAKSI_GAGAL',
                'catatan_kesalahan' => $e->getMessage(),
                'diubah_pada' => date('Y-m-d H:i:s'),
            ]);
            log_message('error', 'Ekstraksi DPA gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        }
    }

    /**
     * Mengubah nominal rupiah menjadi satuan sen tanpa operasi float.
     * Mendukung format Indonesia (1.234.567,89) dan DECIMAL MySQL (1234567.89).
     */
    private function rupiahKeSen($nilai): int
    {
        $teks = trim((string) $nilai);
        $teks = preg_replace('/[^0-9,.-]/', '', $teks);
        if ($teks === '' || $teks === '-') {
            throw new RuntimeException('Nominal rekening tidak valid untuk dibandingkan.');
        }

        $negatif = str_starts_with($teks, '-');
        $teks = ltrim($teks, '-');

        if (str_contains($teks, ',')) {
            $teks = str_replace('.', '', $teks);
            $teks = str_replace(',', '.', $teks);
        }

        $bagian = explode('.', $teks, 2);
        $rupiah = preg_replace('/\\D/', '', $bagian[0]) ?: '0';
        $sen = isset($bagian[1]) ? substr(str_pad(preg_replace('/\\D/', '', $bagian[1]), 2, '0'), 0, 2) : '00';
        $hasil = ((int) $rupiah * 100) + (int) $sen;

        return $negatif ? -$hasil : $hasil;
    }

    public function pratinjau(int $id): ResponseInterface
    {
        if (!$this->boleh('impor')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin melihat pratinjau.'], 403);
        }
        $impor = db_connect()->table('dpa_impor i')
            ->select('i.id, i.status_impor, i.hasil_ekstraksi, d.workspace_id')
            ->join('dpa d', 'd.id = i.dpa_id')
            ->where('i.id', $id)
            ->where('d.workspace_id', $this->workspaceId())
            ->get()->getRowArray();
        if (!$impor) return $this->json(['berhasil' => false, 'pesan' => 'Dokumen impor tidak ditemukan.'], 404);
        if ($impor['status_impor'] !== 'HASIL_EKSTRAKSI') {
            return $this->json(['berhasil' => false, 'pesan' => 'Dokumen belum memiliki hasil ekstraksi.'], 409);
        }
        $hasil = json_decode((string) $impor['hasil_ekstraksi'], true);
        if (!is_array($hasil) || !isset($hasil['kandidat_rekening']) || !is_array($hasil['kandidat_rekening'])) {
            return $this->json(['berhasil' => false, 'pesan' => 'Data hasil ekstraksi tidak valid.'], 422);
        }
        return $this->json([
            'berhasil' => true,
            'data' => [
                'nomor_dokumen' => $hasil['nomor_dokumen'] ?? null,
                'tahun_anggaran' => $hasil['tahun_anggaran'] ?? null,
                'jenis_versi' => $hasil['jenis_versi'] ?? null,
                'kegiatan' => $hasil['kegiatan'] ?? ['kode' => null, 'uraian' => null, 'pagu' => null],
                'subkegiatan' => $hasil['subkegiatan'] ?? [],
                'kegiatan_terbaca' => $hasil['kegiatan_terbaca'] ?? null,
                'subkegiatan_terbaca' => $hasil['subkegiatan_terbaca'] ?? null,
                'rekening' => $hasil['kandidat_rekening'],
                'catatan' => $hasil['catatan'] ?? [],
            ],
        ]);
    }

    /**
     * Menyimpan koreksi metadata dan kandidat rekening hasil ekstraksi.
     * Koreksi hanya memperbarui data staging; belum membuat atau mengaktifkan versi DPA.
     */
    public function simpanKoreksi(int $id): ResponseInterface
    {
        if (!$this->boleh('koreksi')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengoreksi hasil impor.'], 403);
        }

        $db = db_connect();
        $impor = $db->table('dpa_impor i')
            ->select('i.id, i.status_impor, i.hasil_ekstraksi, d.workspace_id')
            ->join('dpa d', 'd.id = i.dpa_id')
            ->where('i.id', $id)
            ->where('d.workspace_id', $this->workspaceId())
            ->get()->getRowArray();

        if (!$impor) return $this->json(['berhasil' => false, 'pesan' => 'Dokumen impor tidak ditemukan.'], 404);
        if ($impor['status_impor'] !== 'HASIL_EKSTRAKSI') {
            return $this->json(['berhasil' => false, 'pesan' => 'Hanya hasil ekstraksi yang dapat dikoreksi.'], 409);
        }

        $payload = json_decode((string) $this->request->getPost('hasil_koreksi'), true);
        if (!is_array($payload) || !isset($payload['kandidat_rekening']) || !is_array($payload['kandidat_rekening'])) {
            return $this->json(['berhasil' => false, 'pesan' => 'Format koreksi hasil ekstraksi tidak valid.'], 422);
        }
        if (count($payload['kandidat_rekening']) < 1 || count($payload['kandidat_rekening']) > 5000) {
            return $this->json(['berhasil' => false, 'pesan' => 'Jumlah kandidat rekening tidak valid.'], 422);
        }

        foreach ($payload['kandidat_rekening'] as $i => &$rekening) {
            if (!is_array($rekening)) {
                return $this->json(['berhasil' => false, 'pesan' => 'Baris rekening ke-' . ($i + 1) . ' tidak valid.'], 422);
            }
            $kode = trim((string) ($rekening['kode'] ?? ''));
            $uraian = trim((string) ($rekening['uraian'] ?? ''));
            if (!preg_match('/^\d+(?:\.\d+){0,8}$/', $kode) || $uraian === '' || mb_strlen($uraian) > 500) {
                return $this->json(['berhasil' => false, 'pesan' => 'Kode atau uraian rekening pada baris ke-' . ($i + 1) . ' tidak valid.'], 422);
            }
            foreach (['pagu', 'pagu_sebelum', 'pagu_sesudah', 'selisih'] as $kolom) {
                $nilai = trim((string) ($rekening[$kolom] ?? ''));
                if ($nilai !== '' && !preg_match('/^-?[\d.]+(?:,\d{1,2})?$/', $nilai)) {
                    return $this->json(['berhasil' => false, 'pesan' => 'Format nominal ' . $kolom . ' pada baris ke-' . ($i + 1) . ' tidak valid.'], 422);
                }
                $rekening[$kolom] = $nilai === '' ? null : $nilai;
            }
            $rekening['kode'] = $kode;
            $rekening['uraian'] = $uraian;
            $rekening['perlu_pemeriksaan'] = true;
        }
        unset($rekening);

        if (isset($payload['kegiatan'])) {
            $k = $payload['kegiatan'];
            $kodeKegiatan = trim((string) ($k['kode'] ?? ''));
            $uraianKegiatan = trim((string) ($k['uraian'] ?? ''));
            $paguKegiatan = trim((string) ($k['pagu'] ?? ''));
            if (!preg_match('/^\d+(?:\.\d+){0,8}$/', $kodeKegiatan)
                || $uraianKegiatan === '' || mb_strlen($uraianKegiatan) > 1000
                || ($paguKegiatan !== '' && !preg_match('/^[\d.]+(?:,\d{1,2})?$/', $paguKegiatan))) {
                return $this->json(['berhasil' => false, 'pesan' => 'Metadata kegiatan belum valid. Periksa kode, uraian, dan pagu kegiatan.'], 422);
            }
        }
        if (isset($payload['subkegiatan'])) {
            if (!is_array($payload['subkegiatan']) || count($payload['subkegiatan']) < 1 || count($payload['subkegiatan']) > 100) {
                return $this->json(['berhasil' => false, 'pesan' => 'Daftar subkegiatan tidak valid.'], 422);
            }
            foreach ($payload['subkegiatan'] as $i => $sub) {
                $kodeSub = trim((string) ($sub['kode'] ?? ''));
                $uraianSub = trim((string) ($sub['uraian'] ?? ''));
                if (!preg_match('/^\d+(?:\.\d+){0,8}$/', $kodeSub) || $uraianSub === '' || mb_strlen($uraianSub) > 1000) {
                    return $this->json(['berhasil' => false, 'pesan' => 'Kode atau uraian subkegiatan ke-' . ($i + 1) . ' belum valid.'], 422);
                }
            }
        }

        $lama = json_decode((string) $impor['hasil_ekstraksi'], true) ?: [];
        $lama['kandidat_rekening'] = $payload['kandidat_rekening'];
        foreach ($lama['kandidat_rekening'] as &$kandidat) {
            unset($kandidat['status_perbandingan'], $kandidat['pagu_versi_sebelumnya']);
            $kandidat['status_perbandingan'] = 'PERLU_DIPERIKSA_ULANG';
        }
        unset($kandidat);
        if (isset($lama['perbandingan']) && is_array($lama['perbandingan'])) {
            $lama['perbandingan']['status'] = 'KOREKSI_PERLU_DIBANDINGKAN_ULANG';
            $lama['perbandingan']['ringkasan'] = [
                'tetap' => 0, 'berubah' => 0, 'baru' => 0,
                'tidak_ditemukan' => 0, 'perlu_diperiksa' => count($lama['kandidat_rekening'])
            ];
            $lama['perbandingan']['rekening'] = [];
        }
        if (isset($payload['kegiatan']) && is_array($payload['kegiatan'])) {
            $lama['kegiatan'] = $payload['kegiatan'];
            $lama['kegiatan_terbaca'] = trim((string) ($payload['kegiatan']['kode'] ?? '') . ' - ' . (string) ($payload['kegiatan']['uraian'] ?? ''), ' -');
        }
        if (isset($payload['subkegiatan']) && is_array($payload['subkegiatan'])) {
            $lama['subkegiatan'] = $payload['subkegiatan'];
            $pertama = $payload['subkegiatan'][0] ?? null;
            $lama['subkegiatan_terbaca'] = is_array($pertama)
                ? trim((string) ($pertama['kode'] ?? '') . ' - ' . (string) ($pertama['uraian'] ?? ''), ' -')
                : null;
        }

        $berhasil = $db->table('dpa_impor')->where('id', $id)->update([
            'hasil_ekstraksi' => json_encode($lama, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'hasil_validasi' => json_encode([
                'status' => 'KOREKSI_HASIL_EKSTRAKSI',
                'jumlah_kandidat_rekening' => count($lama['kandidat_rekening']),
                'dikoreksi_oleh' => (int) session()->get('pengguna_id'),
                'dikoreksi_pada' => date('Y-m-d H:i:s'),
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'diubah_pada' => date('Y-m-d H:i:s'),
        ]);

        if (!$berhasil) {
            return $this->json(['berhasil' => false, 'pesan' => 'Koreksi hasil ekstraksi gagal disimpan.'], 500);
        }

        return $this->json(['berhasil' => true, 'pesan' => 'Koreksi hasil ekstraksi berhasil disimpan sebagai data staging.']);
    }

    public function detailPemeriksaan(int $id): ResponseInterface
    {
        if (!$this->boleh('pemeriksaan') && !$this->boleh('persetujuan')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin memeriksa DPA.'], 403);
        }
        try {
            $data = (new \App\Services\DpaImporService())->detailPemeriksaan($id, $this->workspaceId());
            return $this->json(['berhasil' => true, 'data' => $data]);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Memuat rincian pemeriksaan DPA gagal (impor {id}): {pesan}', [
                'id' => $id,
                'pesan' => $e->getMessage(),
            ]);
            return $this->json(['berhasil' => false, 'pesan' => 'Rincian pemeriksaan gagal dimuat. Periksa log aplikasi untuk detail teknis.'], 500);
        }
    }

    public function putusanPemeriksaan(int $id): ResponseInterface
    {
        $keputusan = strtoupper(trim((string) $this->request->getPost('keputusan')));
        $izin = $keputusan === 'DISETUJUI' ? 'setujui' : 'periksa';
        if (!in_array($keputusan, ['DISETUJUI', 'DITOLAK'], true) || !$this->boleh($izin)) {
            return $this->json(['berhasil' => false, 'pesan' => 'Keputusan tidak valid atau Anda tidak memiliki izin.'], 403);
        }
        $catatan = trim((string) $this->request->getPost('catatan'));
        try {
            $data = (new \App\Services\DpaImporService())->putuskanPemeriksaan(
                $id, $this->workspaceId(), (int) session()->get('pengguna_id'), $keputusan, $catatan
            );
            return $this->json([
                'berhasil' => true,
                'pesan' => $keputusan === 'DISETUJUI'
                    ? 'DPA berhasil disetujui dan menjadi versi yang dapat digunakan.'
                    : 'DPA ditolak. Versi tetap tersimpan sebagai arsip dan tidak diaktifkan.',
                'data' => $data,
            ]);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Keputusan pemeriksaan DPA gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Keputusan pemeriksaan gagal disimpan.'], 500);
        }
    }

    /** Validasi ulang hasil koreksi dan bentuk satu versi DPA berstatus DRAFT. */
    public function simpanDraft(int $id): ResponseInterface
    {
        if (!$this->boleh('draft')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin membuat DPA DRAFT.'], 403);
        }

        try {
            $hasil = (new \App\Services\DpaImporService())->buatDraftDariImpor(
                $id,
                $this->workspaceId(),
                (int) session()->get('pengguna_id')
            );
            return $this->json([
                'berhasil' => true,
                'pesan' => 'Struktur DPA berhasil divalidasi dan disimpan sebagai DRAFT.',
                'data' => $hasil,
            ], 201);
        } catch (Throwable $e) {
            log_message('warning', 'Pembuatan DPA DRAFT gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        }
    }

}
