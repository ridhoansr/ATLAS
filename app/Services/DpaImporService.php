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
            if ($dpa && ($dpa['status_siklus'] ?? 'BERJALAN') === 'TUTUP_BUKU') throw new RuntimeException('DPA sudah tutup buku dan tidak dapat menerima versi baru.');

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

            $dataImpor = [
                'dpa_id' => $dpaId,
                'dpa_versi_id' => $versiId,
                'nama_file_asli' => $input['nama_file_asli'] ?? 'Data hasil ekstraksi',
                'lokasi_file' => $input['lokasi_file'] ?? 'belum-tersedia',
                'mime_type' => $input['mime_type'] ?? null,
                'hash_file' => $input['hash_file'] ?? null,
                'metode_ekstraksi' => $input['metode_ekstraksi'] ?? 'MANUAL',
                'status_impor' => 'MENUNGGU_PEMERIKSAAN',
                'hasil_ekstraksi' => json_encode($input['hasil_ekstraksi_asli'] ?? $input, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'hasil_validasi' => json_encode([
                    'jumlah_subkegiatan' => $jumlahSub,
                    'jumlah_rekening' => $jumlahRekening,
                    'status' => 'STRUKTUR_TERSIMPAN_SEBAGAI_DRAFT',
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'diubah_pada' => $waktu,
            ];
            if (!empty($input['impor_id'])) {
                $this->db->table('dpa_impor')->where('id', (int) $input['impor_id'])
                    ->where('dpa_id', $dpaId)->update($dataImpor);
                $imporId = (int) $input['impor_id'];
            } else {
                $dataImpor['diunggah_oleh'] = $penggunaId;
                $dataImpor['dibuat_pada'] = $waktu;
                $this->db->table('dpa_impor')->insert($dataImpor);
                $imporId = (int) $this->db->insertID();
            }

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

    public function detailPemeriksaan(int $imporId, int $workspaceId): array
    {
        $impor = $this->db->table('dpa_impor i')
            ->select('i.id, i.nama_file_asli, i.status_impor, i.hasil_validasi, d.nomor_dpa, d.tahun_anggaran, v.id AS versi_id, v.nomor_versi, v.jenis_versi, v.status_versi, v.dokumen_pdf')
            ->join('dpa d', 'd.id = i.dpa_id')
            ->join('dpa_versi v', 'v.id = i.dpa_versi_id')
            ->where('i.id', $imporId)
            ->where('d.workspace_id', $workspaceId)
            ->get()->getRowArray();
        if (!$impor) throw new RuntimeException('DPA tidak ditemukan pada workspace ini.');

        $kegiatan = $this->db->table('dpa_kegiatan')
            ->where('dpa_versi_id', $impor['versi_id'])->get()->getRowArray();
        if (!$kegiatan) throw new RuntimeException('Data kegiatan pada DPA DRAFT tidak ditemukan.');

        $sub = $this->db->table('dpa_subkegiatan')
            ->where('dpa_kegiatan_id', $kegiatan['id'])->orderBy('urutan')->get()->getResultArray();
        $rekening = $this->db->table('dpa_rekening r')
            ->select('r.id, r.rekening_induk_id, r.kode_rekening, r.uraian_rekening, r.jumlah_anggaran, r.tingkat, r.urutan, s.kode_subkegiatan')
            ->join('dpa_subkegiatan s', 's.id = r.dpa_subkegiatan_id')
            ->where('s.dpa_kegiatan_id', $kegiatan['id'])
            ->orderBy('s.urutan')->orderBy('r.urutan')->orderBy('r.id')
            ->get()->getResultArray();

        return [
            'impor' => $impor,
            'kegiatan' => $kegiatan,
            'subkegiatan' => $sub,
            'rekening' => $rekening,
            'jumlah_rekening' => count($rekening),
        ];
    }

    /**
     * Membentuk struktur hierarki dan menyimpan hasil impor sebagai DPA DRAFT.
     * Seluruh pemeriksaan dilakukan ulang di server; data browser tidak dipercaya.
     */
    public function buatDraftDariImpor(int $imporId, int $workspaceId, int $penggunaId): array
    {
        $impor = $this->db->table('dpa_impor i')
            ->select('i.*, d.workspace_id, d.nomor_dpa, d.tahun_anggaran, d.status_siklus')
            ->join('dpa d', 'd.id = i.dpa_id')
            ->where('i.id', $imporId)
            ->where('d.workspace_id', $workspaceId)
            ->get()->getRowArray();

        if (!$impor) {
            throw new RuntimeException('Dokumen impor tidak ditemukan pada workspace ini.');
        }
        if (($impor['status_siklus'] ?? 'BERJALAN') === 'TUTUP_BUKU') throw new RuntimeException('DPA sudah tutup buku. DRAFT baru tidak dapat dibuat.');
        if ($impor['status_impor'] !== 'HASIL_EKSTRAKSI') {
            throw new RuntimeException('Hanya hasil ekstraksi yang sudah diperiksa yang dapat disimpan sebagai DRAFT.');
        }

        $hasil = json_decode((string) $impor['hasil_ekstraksi'], true);
        if (!is_array($hasil) || empty($hasil['kandidat_rekening']) || empty($hasil['subkegiatan'])) {
            throw new RuntimeException('Data hasil ekstraksi belum lengkap.');
        }
        $kegiatan = $hasil['kegiatan'] ?? [];
        if (empty($kegiatan['kode']) || empty($kegiatan['uraian']) || !isset($kegiatan['pagu'])) {
            throw new RuntimeException('Metadata kegiatan belum lengkap.');
        }

        $daftarSub = [];
        foreach ($hasil['subkegiatan'] as $sub) {
            $kodeSub = trim((string) ($sub['kode'] ?? ''));
            if ($kodeSub === '' || trim((string) ($sub['uraian'] ?? '')) === '' || isset($daftarSub[$kodeSub])) {
                throw new RuntimeException('Kode atau uraian subkegiatan kosong/duplikat.');
            }
            $daftarSub[$kodeSub] = [
                'kode' => $kodeSub,
                'uraian' => trim((string) $sub['uraian']),
                'rekening' => [],
            ];
        }

        $kelompok = [];
        foreach ($hasil['kandidat_rekening'] as $baris) {
            $kode = trim((string) ($baris['kode'] ?? ''));
            $uraian = trim((string) ($baris['uraian'] ?? ''));
            $kodeSub = trim((string) ($baris['kode_subkegiatan'] ?? ''));
            if ($kodeSub === '' && count($daftarSub) === 1) {
                $kodeSub = (string) array_key_first($daftarSub);
            }
            if (!isset($daftarSub[$kodeSub])) {
                throw new RuntimeException('Rekening ' . $kode . ' tidak terhubung ke subkegiatan yang dikenali.');
            }
            if (!preg_match('/^\\d+(?:\\.\\d+){0,8}$/', $kode) || $uraian === '') {
                throw new RuntimeException('Kode atau uraian rekening tidak valid: ' . $kode);
            }
            $nominal = $baris['pagu_sesudah'] ?? $baris['pagu'] ?? null;
            if ($nominal === null || trim((string) $nominal) === '') {
                throw new RuntimeException('Pagu rekening belum terbaca: ' . $kode . '. Lengkapi melalui Periksa & Koreksi.');
            }
            $this->rupiahKeSen($nominal);
            if (isset($kelompok[$kodeSub][$kode])) {
                throw new RuntimeException('Kode rekening duplikat pada subkegiatan ' . $kodeSub . ': ' . $kode);
            }
            $kelompok[$kodeSub][$kode] = [
                'kode' => $kode,
                'uraian' => $uraian,
                'pagu' => (string) $nominal,
                'anak' => [],
            ];
        }

        $totalKegiatanSen = 0;
        foreach ($daftarSub as $kodeSub => &$sub) {
            $barisSub = $kelompok[$kodeSub] ?? [];
            if (!$barisSub) {
                throw new RuntimeException('Tidak ada rekening untuk subkegiatan ' . $kodeSub . '.');
            }

            // Cari induk terdekat berdasarkan awalan kode yang benar-benar ada.
            $induk = [];
            foreach ($barisSub as $kode => $rekening) {
                $induk[$kode] = null;
                $panjangTerbaik = -1;
                foreach ($barisSub as $calonKode => $_) {
                    if ($calonKode !== $kode && str_starts_with($kode, $calonKode . '.')
                        && strlen($calonKode) > $panjangTerbaik) {
                        $induk[$kode] = $calonKode;
                        $panjangTerbaik = strlen($calonKode);
                    }
                }
            }
            $akar = [];
            foreach ($barisSub as $kode => $rekening) {
                if ($induk[$kode] === null) {
                    $akar[] = $this->bangunPohonRekening($kode, $barisSub, $induk);
                }
            }
            if (!$akar) {
                throw new RuntimeException('Hierarki rekening tidak dapat dibentuk untuk ' . $kodeSub . '.');
            }
            $jumlahNodeTerbentuk = $this->hitungNodeRekening($akar);
            if ($jumlahNodeTerbentuk !== count($barisSub)) {
                throw new RuntimeException(
                    'Jumlah node hierarki (' . $jumlahNodeTerbentuk . ') tidak sama dengan kandidat rekening ('
                    . count($barisSub) . ') pada subkegiatan ' . $kodeSub . '. DRAFT tidak dibuat.'
                );
            }

            $jumlahSubSen = $this->jumlahPaguAnak($akar);
            $sub['rekening'] = $akar;
            $sub['pagu'] = $this->formatRupiah($jumlahSubSen);
            $totalKegiatanSen += $jumlahSubSen;
        }
        unset($sub);

        $paguTerbacaSen = $this->rupiahKeSen($kegiatan['pagu']);
        if ($totalKegiatanSen !== $paguTerbacaSen) {
            throw new RuntimeException(
                'Total rekening akhir (' . $this->formatRupiah($totalKegiatanSen)
                . ') tidak sama dengan pagu kegiatan hasil ekstraksi (' . $this->formatRupiah($paguTerbacaSen)
                . '). Periksa seluruh rekening dan metadata pagu sebelum membuat DRAFT.'
            );
        }

        $input = [
            'impor_id' => $imporId,
            'nomor_dpa' => $impor['nomor_dpa'],
            'tahun_anggaran' => $impor['tahun_anggaran'],
            'jenis_versi' => $hasil['jenis_versi'] ?? '',
            'nama_dokumen' => $impor['nama_file_asli'],
            'lokasi_file' => $impor['lokasi_file'],
            'mime_type' => $impor['mime_type'],
            'hash_file' => $impor['hash_file'],
            'metode_ekstraksi' => $impor['metode_ekstraksi'],
            'hasil_ekstraksi_asli' => $hasil,
            'kegiatan' => [
                'kode' => $kegiatan['kode'],
                'uraian' => $kegiatan['uraian'],
                'pagu' => $this->formatRupiah($totalKegiatanSen),
                'subkegiatan' => array_values($daftarSub),
            ],
        ];

        $ringkasan = $this->simpanHasilEkstraksi($input, $workspaceId, $penggunaId);
        return $ringkasan;
    }

    /**
     * Memulihkan hierarki rekening pada versi yang sudah disetujui tanpa
     * menghapus rekening induk atau mengubah transaksi yang sudah ada.
     */
    public function pulihkanHierarkiDisetujui(int $imporId, int $workspaceId, int $penggunaId): array
    {
        $impor = $this->db->table('dpa_impor i')
            ->select('i.*, d.workspace_id, d.status_siklus, v.status_versi, v.id AS versi_id')
            ->join('dpa d', 'd.id = i.dpa_id')
            ->join('dpa_versi v', 'v.id = i.dpa_versi_id')
            ->where('i.id', $imporId)
            ->where('d.workspace_id', $workspaceId)
            ->get()->getRowArray();

        if (!$impor || ($impor['status_siklus'] ?? 'BERJALAN') === 'TUTUP_BUKU' || $impor['status_impor'] !== 'DISETUJUI' || $impor['status_versi'] !== 'DISETUJUI') {
            throw new RuntimeException('Pemulihan hanya berlaku untuk DPA yang sudah disetujui.');
        }

        $hasil = json_decode((string) $impor['hasil_ekstraksi'], true);
        if (!is_array($hasil) || empty($hasil['kandidat_rekening']) || empty($hasil['subkegiatan'])) {
            throw new RuntimeException('Data kandidat rekening pada dokumen impor tidak lengkap.');
        }

        $kegiatan = $hasil['kegiatan'] ?? [];
        if (empty($kegiatan['pagu'])) {
            throw new RuntimeException('Pagu kegiatan tidak tersedia pada hasil ekstraksi.');
        }

        $subMaster = [];
        foreach ($hasil['subkegiatan'] as $sub) {
            $kodeSub = trim((string) ($sub['kode'] ?? ''));
            if ($kodeSub === '' || isset($subMaster[$kodeSub])) {
                throw new RuntimeException('Kode subkegiatan kosong atau duplikat pada sumber impor.');
            }
            $subMaster[$kodeSub] = ['kode' => $kodeSub, 'uraian' => trim((string) ($sub['uraian'] ?? ''))];
        }

        $kelompok = [];
        foreach ($hasil['kandidat_rekening'] as $baris) {
            $kode = trim((string) ($baris['kode'] ?? ''));
            $uraian = trim((string) ($baris['uraian'] ?? ''));
            $kodeSub = trim((string) ($baris['kode_subkegiatan'] ?? ''));
            if ($kodeSub === '' && count($subMaster) === 1) $kodeSub = (string) array_key_first($subMaster);
            if (!isset($subMaster[$kodeSub]) || !preg_match('/^\d+(?:\.\d+){0,8}$/', $kode) || $uraian === '') {
                throw new RuntimeException('Kandidat rekening tidak valid atau tidak terhubung ke subkegiatan: ' . $kode);
            }
            if (isset($kelompok[$kodeSub][$kode])) {
                throw new RuntimeException('Kode rekening duplikat pada sumber impor: ' . $kode);
            }
            $nominal = $baris['pagu_sesudah'] ?? $baris['pagu'] ?? null;
            $nominalSen = $this->rupiahKeSen($nominal);
            $kelompok[$kodeSub][$kode] = [
                'kode' => $kode,
                'uraian' => $uraian,
                'pagu' => $this->formatRupiah($nominalSen),
                'anak' => [],
            ];
        }

        $pohonPerSub = [];
        $jumlahAkhir = 0;
        $jumlahAkar = 0;
        foreach ($subMaster as $kodeSub => $sub) {
            $barisSub = $kelompok[$kodeSub] ?? [];
            if (!$barisSub) throw new RuntimeException('Tidak ada rekening untuk subkegiatan ' . $kodeSub . '.');
            $induk = [];
            foreach ($barisSub as $kode => $_) {
                $induk[$kode] = null;
                $panjangTerbaik = -1;
                foreach ($barisSub as $calonKode => $_calon) {
                    if ((string) $calonKode !== (string) $kode
                        && str_starts_with((string) $kode, (string) $calonKode . '.')
                        && strlen((string) $calonKode) > $panjangTerbaik) {
                        $induk[$kode] = $calonKode;
                        $panjangTerbaik = strlen((string) $calonKode);
                    }
                }
            }
            $akar = [];
            foreach ($barisSub as $kode => $_) {
                if ($induk[$kode] === null) $akar[] = $this->bangunPohonRekening((string) $kode, $barisSub, $induk);
            }
            if (count($akar) !== 1) {
                throw new RuntimeException('Pemulihan dihentikan: subkegiatan ' . $kodeSub . ' memiliki ' . count($akar) . ' rekening akar; perlu pemeriksaan manual.');
            }
            $paguSub = $this->jumlahPaguAnak($akar);
            $jumlahAkhir += $paguSub;
            $jumlahAkar += $this->hitungNodeRekening($akar);
            $pohonPerSub[$kodeSub] = $akar;
        }

        if ($jumlahAkhir !== $this->rupiahKeSen($kegiatan['pagu'])) {
            throw new RuntimeException('Total pagu rekening akhir tidak sama dengan pagu kegiatan. Pemulihan dibatalkan.');
        }

        $this->db->transBegin();
        try {
            $kegiatanDb = $this->db->table('dpa_kegiatan')
                ->where('dpa_versi_id', (int) $impor['versi_id'])->get()->getRowArray();
            if (!$kegiatanDb) throw new RuntimeException('Kegiatan pada versi DPA tidak ditemukan.');

            $subDb = $this->db->table('dpa_subkegiatan')
                ->where('dpa_kegiatan_id', (int) $kegiatanDb['id'])->get()->getResultArray();
            $subIdByCode = [];
            foreach ($subDb as $s) $subIdByCode[(string) $s['kode_subkegiatan']] = (int) $s['id'];

            $jumlahSaatIni = (int) $this->db->table('dpa_rekening r')
                ->join('dpa_subkegiatan s', 's.id = r.dpa_subkegiatan_id')
                ->where('s.dpa_kegiatan_id', (int) $kegiatanDb['id'])->countAllResults();

            if ($jumlahSaatIni !== 1) {
                throw new RuntimeException('Pemulihan otomatis dihentikan karena jumlah rekening saat ini bukan satu. Diperlukan pemeriksaan khusus agar tidak menggandakan data.');
            }

            $jumlahDitambahkan = 0;
            foreach ($pohonPerSub as $kodeSub => $akar) {
                if (!isset($subIdByCode[$kodeSub])) throw new RuntimeException('Subkegiatan ' . $kodeSub . ' tidak ditemukan pada versi yang disetujui.');
                $akarNode = $akar[0];
                $akarDb = $this->db->table('dpa_rekening')
                    ->where('dpa_subkegiatan_id', $subIdByCode[$kodeSub])
                    ->where('kode_rekening', (string) $akarNode['kode'])
                    ->get()->getRowArray();
                if (!$akarDb || $akarNode['anak'] === []) {
                    throw new RuntimeException('Rekening akar yang sudah ada tidak cocok dengan sumber impor atau tidak memiliki turunan.');
                }

                // Pertahankan ID rekening akar agar seluruh referensi transaksi tetap utuh.
                $this->db->table('dpa_rekening')->where('id', (int) $akarDb['id'])->update([
                    'jumlah_anggaran' => $this->formatRupiah($this->rupiahKeSen($akarNode['pagu'])),
                    'tingkat' => 1,
                ]);
                $jumlahDitambahkan += $this->simpanAnakPemulihan(
                    $akarNode['anak'], $subIdByCode[$kodeSub], (int) $akarDb['id'],
                    $workspaceId, date('Y-m-d H:i:s')
                );
            }

            $jumlahSetelah = $jumlahSaatIni + $jumlahDitambahkan;
            if ($jumlahSetelah !== $jumlahAkar) {
                throw new RuntimeException('Jumlah rekening setelah pemulihan tidak sesuai jumlah kandidat. Transaksi dibatalkan.');
            }
            if ($this->db->transStatus() === false) throw new RuntimeException('Penyimpanan hierarki rekening gagal.');

            $validasi = json_decode((string) $impor['hasil_validasi'], true);
            if (!is_array($validasi)) $validasi = [];
            $validasi['jumlah_rekening'] = $jumlahSetelah;
            $validasi['jumlah_rekening_akhir'] = $jumlahSetelah;
            $validasi['status_pemulihan_hierarki'] = 'BERHASIL';
            $validasi['dipulihkan_oleh'] = $penggunaId;
            $validasi['dipulihkan_pada'] = date('Y-m-d H:i:s');
            $this->db->table('dpa_impor')->where('id', $imporId)->update([
                'hasil_validasi' => json_encode($validasi, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'diubah_pada' => date('Y-m-d H:i:s'),
            ]);

            if ($this->db->transStatus() === false) throw new RuntimeException('Catatan pemulihan gagal disimpan.');
            $this->db->transCommit();

            return [
                'dpa_versi_id' => (int) $impor['versi_id'],
                'jumlah_rekening' => $jumlahSetelah,
                'jumlah_ditambahkan' => $jumlahDitambahkan,
                'total_pagu' => $this->formatRupiah($jumlahAkhir),
                'status' => 'DISETUJUI',
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function hitungNodeRekening(array $daftar): int
    {
        $jumlah = 0;
        foreach ($daftar as $node) {
            $jumlah++;
            if (!empty($node['anak'])) $jumlah += $this->hitungNodeRekening($node['anak']);
        }
        return $jumlah;
    }

    private function simpanAnakPemulihan(
        array $daftar, int $subkegiatanId, int $indukId, int $workspaceId, string $waktu
    ): int {
        $jumlah = 0;
        foreach ($daftar as $urutan => $node) {
            $kode = (string) $node['kode'];
            $uraian = (string) $node['uraian'];
            $nominalSen = $this->rupiahKeSen($node['pagu']);
            $this->db->table('dpa_rekening')->insert([
                'dpa_subkegiatan_id' => $subkegiatanId,
                'rekening_induk_id' => $indukId,
                'kode_rekening' => $kode,
                'uraian_rekening' => $uraian,
                'jumlah_anggaran' => $this->formatRupiah($nominalSen),
                'tingkat' => $this->tingkatRekening($indukId) + 1,
                'urutan' => $urutan + 1,
                'dibuat_pada' => $waktu,
            ]);
            $id = (int) $this->db->insertID();
            $this->db->table('dpa_rekening_identitas')->insert([
                'workspace_id' => $workspaceId,
                'kode_identitas' => 'RID-' . strtoupper(bin2hex(random_bytes(12))),
                'kode_rekening_pertama' => $kode,
                'uraian_pertama' => $uraian,
                'dibuat_pada' => $waktu,
            ]);
            $this->db->table('dpa_rekening')->where('id', $id)->update([
                'rekening_identitas_id' => (int) $this->db->insertID(),
            ]);
            $jumlah++;
            if (!empty($node['anak'])) {
                $jumlah += $this->simpanAnakPemulihan($node['anak'], $subkegiatanId, $id, $workspaceId, $waktu);
            }
        }
        return $jumlah;
    }

    /**
     * Mencatat keputusan pemeriksaan atas satu versi DPA DRAFT.
     * Aktivasi terjadi hanya untuk keputusan DISETUJUI.
     */
    public function putuskanPemeriksaan(
        int $imporId,
        int $workspaceId,
        int $penggunaId,
        string $keputusan,
        ?string $catatan
    ): array {
        $keputusan = strtoupper(trim($keputusan));
        if (!in_array($keputusan, ['DISETUJUI', 'DITOLAK'], true)) {
            throw new RuntimeException('Keputusan pemeriksaan tidak valid.');
        }
        $catatan = trim((string) $catatan);
        if ($keputusan === 'DITOLAK' && $catatan === '') {
            throw new RuntimeException('Catatan atau alasan penolakan wajib diisi.');
        }

        $this->db->transBegin();
        try {
            $impor = $this->db->table('dpa_impor i')
                ->select('i.*, d.workspace_id, d.status_siklus, v.status_versi, v.id AS versi_id, v.nomor_versi')
                ->join('dpa d', 'd.id = i.dpa_id')
                ->join('dpa_versi v', 'v.id = i.dpa_versi_id')
                ->where('i.id', $imporId)
                ->where('d.workspace_id', $workspaceId)
                ->get()->getRowArray();

            if (!$impor) {
                throw new RuntimeException('DPA DRAFT tidak ditemukan pada workspace ini.');
            }
            if (($impor['status_siklus'] ?? 'BERJALAN') === 'TUTUP_BUKU') throw new RuntimeException('DPA sudah tutup buku. Pemeriksaan versi tidak dapat dilanjutkan.');
            if ($impor['status_impor'] !== 'MENUNGGU_PEMERIKSAAN' || $impor['status_versi'] !== 'DRAFT') {
                throw new RuntimeException('Dokumen ini bukan DPA DRAFT yang sedang menunggu pemeriksaan.');
            }

            $waktu = date('Y-m-d H:i:s');
            $statusVersi = $keputusan === 'DISETUJUI' ? 'DISETUJUI' : 'DITOLAK';
            $ubahVersi = $this->db->table('dpa_versi')->where('id', (int) $impor['versi_id'])
                ->where('status_versi', 'DRAFT')->update([
                'status_versi' => $statusVersi,
                'disetujui_oleh' => $keputusan === 'DISETUJUI' ? $penggunaId : null,
                'disetujui_pada' => $keputusan === 'DISETUJUI' ? $waktu : null,
            ]);
            if (!$ubahVersi) {
                throw new RuntimeException('Status versi sudah berubah. Muat ulang daftar pemeriksaan.');
            }

            $validasiSebelumnya = json_decode((string) $impor['hasil_validasi'], true);
            if (!is_array($validasiSebelumnya)) $validasiSebelumnya = [];
            $validasiSebelumnya['status_pemeriksaan'] = $statusVersi;
            $validasiSebelumnya['catatan_pemeriksaan'] = $catatan !== '' ? $catatan : null;
            $validasiSebelumnya['diperiksa_oleh'] = $penggunaId;
            $validasiSebelumnya['diperiksa_pada'] = $waktu;

            $this->db->table('dpa_impor')->where('id', $imporId)->update([
                'status_impor' => $statusVersi,
                'hasil_validasi' => json_encode($validasiSebelumnya, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'catatan_kesalahan' => $keputusan === 'DITOLAK' ? $catatan : null,
                'diperiksa_oleh' => $penggunaId,
                'diperiksa_pada' => $waktu,
                'diubah_pada' => $waktu,
            ]);

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Keputusan pemeriksaan gagal disimpan.');
            }
            $this->db->transCommit();

            return [
                'dpa_versi_id' => (int) $impor['versi_id'],
                'nomor_versi' => (int) $impor['nomor_versi'],
                'status' => $statusVersi,
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function bangunPohonRekening(string $kode, array $baris, array $induk): array
    {
        $node = $baris[$kode];
        $anak = [];
        foreach ($induk as $kodeAnak => $kodeInduk) {
            if ((string) $kodeInduk === (string) $kode) {
                $anak[] = $this->bangunPohonRekening($kodeAnak, $baris, $induk);
            }
        }
        if ($anak) {
            $node['anak'] = $anak;
            $node['pagu'] = $this->formatRupiah($this->jumlahPaguAnak($anak));
        }
        return $node;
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
