<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

class RealisasiKeuanganService
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    public function daftar(int $workspaceId, int $dpaId): array
    {
        $dpa = $this->db->table('dpa')->where([
            'id' => $dpaId, 'workspace_id' => $workspaceId, 'status_aktif' => 1,
        ])->where('dihapus_pada', null)->get()->getRowArray();
        if (!$dpa) throw new RuntimeException('DPA tidak ditemukan.');
        if (($dpa['status_siklus'] ?? 'BERJALAN') === 'TUTUP_BUKU') throw new RuntimeException('DPA sudah tutup buku dan hanya dapat dibuka melalui Arsip.');

        $versi = $this->db->table('dpa_versi')
            ->where('dpa_id', $dpaId)->where('status_versi', 'DISETUJUI')
            ->orderBy('nomor_versi', 'DESC')->get()->getRowArray();
        if (!$versi) return ['dpa' => $dpa, 'versi' => null, 'rekening' => []];

        $kegiatan = $this->db->table('dpa_kegiatan')
            ->where('dpa_versi_id', $versi['id'])->get()->getRowArray();

        $subkegiatan = $this->db->table('dpa_subkegiatan')
            ->where('dpa_kegiatan_id', $kegiatan['id'] ?? 0)
            ->orderBy('urutan')->orderBy('id')->get()->getResultArray();

        $rows = $this->db->table('dpa_rekening r')
            ->select('r.id,r.rekening_induk_id,r.rekening_identitas_id,r.kode_rekening,r.uraian_rekening,r.jumlah_anggaran,r.tingkat,r.urutan,s.id AS subkegiatan_id,s.kode_subkegiatan,s.uraian_subkegiatan')
            ->join('dpa_subkegiatan s', 's.id=r.dpa_subkegiatan_id')
            ->join('dpa_kegiatan k', 'k.id=s.dpa_kegiatan_id')
            ->where('k.dpa_versi_id', $versi['id'])
            ->orderBy('s.urutan')->orderBy('r.urutan')->orderBy('r.id')
            ->get()->getResultArray();

        // Jumlah baris aktual dipakai untuk mendeteksi DPA yang tersimpan tidak lengkap.
        $jumlahRekeningTersimpan = count($rows);
        $jumlahAkar = count(array_filter($rows, static fn($r) => empty($r['rekening_induk_id'])));

        $imporTerakhir = $this->db->table('dpa_impor')
            ->where('dpa_versi_id', $versi['id'])
            ->orderBy('id', 'DESC')->get()->getRowArray();
        $validasiImpor = json_decode((string) ($imporTerakhir['hasil_validasi'] ?? ''), true);
        $jumlahRekeningDiharapkan = isset($validasiImpor['jumlah_rekening'])
            ? (int) $validasiImpor['jumlah_rekening'] : null;
        $hasilImpor = json_decode((string) ($imporTerakhir['hasil_ekstraksi'] ?? ''), true);
        $jumlahKandidatImpor = isset($hasilImpor['kandidat_rekening']) && is_array($hasilImpor['kandidat_rekening'])
            ? count($hasilImpor['kandidat_rekening']) : null;

        // Realisasi lintas versi hanya digabung jika snapshot memakai identitas
        // rekening permanen yang sama. Pemetaan perubahan/pecah/gabung tidak
        // memindahkan transaksi dan tidak mengalokasikan nominal otomatis.
        $totals = $this->db->table('realisasi_keuangan t')
            ->select('COALESCE(r.rekening_identitas_id, -r.id) AS kunci_rekening, SUM(t.nominal) AS total')
            ->join('dpa_rekening r', 'r.id = t.dpa_rekening_id')
            ->join('dpa_subkegiatan s', 's.id = r.dpa_subkegiatan_id')
            ->join('dpa_kegiatan k', 'k.id = s.dpa_kegiatan_id')
            ->join('dpa_versi v', 'v.id = k.dpa_versi_id')
            ->where('v.dpa_id', $dpaId)
            ->where('t.status_transaksi', 'AKTIF')
            ->groupBy('kunci_rekening')->get()->getResultArray();
        $map = [];
        foreach ($totals as $total) $map[(int) $total['kunci_rekening']] = (float) $total['total'];

        $anak = [];
        foreach ($rows as $row) {
            if ($row['rekening_induk_id']) $anak[(int) $row['rekening_induk_id']][] = (int) $row['id'];
        }
        $nilai = [];
        $hitung = function (int $id) use (&$hitung, &$nilai, &$map, &$anak, &$rows): float {
            if (isset($nilai[$id])) return $nilai[$id];
            if (empty($anak[$id])) {
                $rekening = null;
                foreach ($rows as $baris) {
                    if ((int) $baris['id'] === $id) { $rekening = $baris; break; }
                }
                $kunci = !empty($rekening['rekening_identitas_id'])
                    ? (int) $rekening['rekening_identitas_id'] : -$id;
                return $nilai[$id] = ($map[$kunci] ?? 0.0);
            }
            $jumlah = 0.0;
            foreach ($anak[$id] as $child) $jumlah += $hitung($child);
            return $nilai[$id] = $jumlah;
        };

        foreach ($rows as &$row) {
            $id = (int) $row['id'];
            $row['realisasi'] = $hitung($id);
            $row['sisa'] = (float) $row['jumlah_anggaran'] - $row['realisasi'];
            $row['persentase'] = (float) $row['jumlah_anggaran'] > 0
                ? ($row['realisasi'] / (float) $row['jumlah_anggaran']) * 100 : null;
            $row['rekening_akhir'] = empty($anak[$id]);
        }
        unset($row);

        return [
            'dpa' => $dpa,
            'versi' => $versi,
            'kegiatan' => $kegiatan,
            'subkegiatan' => $subkegiatan,
            'rekening' => $rows,
            'jumlah_rekening_tersimpan' => $jumlahRekeningTersimpan,
            'jumlah_rekening_akar' => $jumlahAkar,
            'jumlah_rekening_diharapkan' => $jumlahRekeningDiharapkan,
            'jumlah_kandidat_impor' => $jumlahKandidatImpor,
        ];
    }

    /**
     * Daftar seluruh versi DPA yang telah disetujui untuk arsip baca-saja.
     */
    public function daftarArsip(int $workspaceId): array
    {
        $dokumen = $this->db->table('dpa d')
            ->select('d.id AS dpa_id, d.nomor_dpa, d.tahun_anggaran, d.nama_dokumen, d.status_aktif, v.id AS versi_id, v.nomor_versi, v.jenis_versi, v.status_versi, v.tanggal_dokumen, v.tanggal_berlaku, v.disetujui_pada, v.catatan')
            ->join('dpa_versi v', 'v.dpa_id = d.id')
            ->where('d.workspace_id', $workspaceId)
            ->where('d.dihapus_pada', null)
            ->where('d.status_siklus', 'TUTUP_BUKU')
            ->where('v.status_versi', 'DISETUJUI')
            ->orderBy('d.tahun_anggaran', 'DESC')
            ->orderBy('d.nomor_dpa')
            ->orderBy('v.nomor_versi', 'DESC')
            ->get()->getResultArray();

        foreach ($dokumen as &$item) {
            $kegiatan = $this->db->table('dpa_kegiatan')->where('dpa_versi_id', $item['versi_id'])->get()->getRowArray();
            $item['kode_kegiatan'] = $kegiatan['kode_kegiatan'] ?? null;
            $item['uraian_kegiatan'] = $kegiatan['uraian_kegiatan'] ?? null;
            $item['pagu'] = (float) ($kegiatan['pagu_kegiatan'] ?? 0);
            $item['jumlah_rekening'] = 0;
            $item['jumlah_transaksi'] = 0;
            $item['total_realisasi'] = 0.0;
            $item['subkegiatan'] = [];
            if ($kegiatan) {
                $daftarSubkegiatan = $this->db->table('dpa_subkegiatan')
                    ->select('id,kode_subkegiatan,uraian_subkegiatan')
                    ->where('dpa_kegiatan_id', $kegiatan['id'])
                    ->orderBy('urutan')->orderBy('id')->get()->getResultArray();
                $item['subkegiatan'] = $daftarSubkegiatan;
                $subIds = array_column($daftarSubkegiatan, 'id');
                if ($subIds) {
                    $item['jumlah_rekening'] = (int) $this->db->table('dpa_rekening')->whereIn('dpa_subkegiatan_id', $subIds)->countAllResults();
                    $transaksi = $this->db->table('realisasi_keuangan t')
                        ->select('COUNT(t.id) AS jumlah, COALESCE(SUM(t.nominal),0) AS total')
                        ->join('dpa_rekening r', 'r.id = t.dpa_rekening_id')
                        ->whereIn('r.dpa_subkegiatan_id', $subIds)
                        ->where('t.status_transaksi', 'AKTIF')->get()->getRowArray();
                    $item['jumlah_transaksi'] = (int) ($transaksi['jumlah'] ?? 0);
                    $item['total_realisasi'] = (float) ($transaksi['total'] ?? 0);
                }
            }
        }
        unset($item);
        return $dokumen;
    }

    /**
     * Rincian satu versi DPA untuk arsip. Seluruh data hanya dibaca.
     */
    public function detailArsip(int $workspaceId, int $dpaId, int $versiId): array
    {
        $dokumen = $this->db->table('dpa d')
            ->select('d.id AS dpa_id, d.nomor_dpa, d.tahun_anggaran, d.nama_dokumen, v.id AS versi_id, v.nomor_versi, v.jenis_versi, v.status_versi, v.dokumen_pdf, v.catatan, v.tanggal_dokumen, v.tanggal_berlaku, v.disetujui_pada')
            ->join('dpa_versi v', 'v.dpa_id = d.id')
            ->where('d.id', $dpaId)->where('v.id', $versiId)
            ->where('d.workspace_id', $workspaceId)->where('d.dihapus_pada', null)
            ->where('d.status_siklus', 'TUTUP_BUKU')
            ->where('v.status_versi', 'DISETUJUI')->get()->getRowArray();
        if (!$dokumen) throw new RuntimeException('Arsip DPA tidak ditemukan atau tidak dapat diakses.');

        $kegiatan = $this->db->table('dpa_kegiatan')->where('dpa_versi_id', $versiId)->get()->getRowArray();
        if (!$kegiatan) throw new RuntimeException('Rincian kegiatan pada arsip tidak ditemukan.');
        $subkegiatan = $this->db->table('dpa_subkegiatan')->where('dpa_kegiatan_id', $kegiatan['id'])
            ->orderBy('urutan')->orderBy('id')->get()->getResultArray();
        $subIds = array_map('intval', array_column($subkegiatan, 'id'));
        $rekening = $subIds ? $this->db->table('dpa_rekening r')
            ->select('r.id,r.rekening_induk_id,r.kode_rekening,r.uraian_rekening,r.jumlah_anggaran,r.tingkat,r.urutan,s.id AS subkegiatan_id,s.kode_subkegiatan,s.uraian_subkegiatan')
            ->join('dpa_subkegiatan s', 's.id = r.dpa_subkegiatan_id')
            ->whereIn('r.dpa_subkegiatan_id', $subIds)
            ->orderBy('s.urutan')->orderBy('r.urutan')->orderBy('r.id')
            ->get()->getResultArray() : [];

        $rekeningIds = array_map('intval', array_column($rekening, 'id'));
        $transaksi = $rekeningIds ? $this->db->table('realisasi_keuangan t')
            ->select('t.*')->whereIn('t.dpa_rekening_id', $rekeningIds)
            ->orderBy('t.tanggal_transaksi')->orderBy('t.id')->get()->getResultArray() : [];
        $transaksiIds = array_map('intval', array_column($transaksi, 'id'));
        $audit = $transaksiIds ? $this->db->table('realisasi_riwayat')
            ->whereIn('realisasi_id', $transaksiIds)->orderBy('dibuat_pada')->orderBy('id')->get()->getResultArray() : [];

        $auditByTransaksi = [];
        foreach ($audit as $catatan) $auditByTransaksi[(int) $catatan['realisasi_id']][] = $catatan;
        $transaksiByRekening = [];
        $totalAktif = 0.0;
        foreach ($transaksi as &$item) {
            $item['riwayat_perubahan'] = $auditByTransaksi[(int) $item['id']] ?? [];
            $transaksiByRekening[(int) $item['dpa_rekening_id']][] = $item;
            if ($item['status_transaksi'] === 'AKTIF') $totalAktif += (float) $item['nominal'];
        }
        unset($item);

        $anak = [];
        $peta = [];
        foreach ($rekening as $baris) {
            $id = (int) $baris['id'];
            $peta[$id] = &$baris;
            if (!empty($baris['rekening_induk_id'])) $anak[(int) $baris['rekening_induk_id']][] = $id;
        }
        unset($baris);
        $langsung = [];
        foreach ($transaksiByRekening as $id => $daftar) {
            $langsung[$id] = array_sum(array_map(
                static fn($t) => $t['status_transaksi'] === 'AKTIF' ? (float) $t['nominal'] : 0.0,
                $daftar
            ));
        }
        $hitung = function (int $id) use (&$hitung, &$anak, &$langsung): float {
            if (empty($anak[$id])) return $langsung[$id] ?? 0.0;
            $jumlah = 0.0;
            foreach ($anak[$id] as $anakId) $jumlah += $hitung($anakId);
            return $jumlah;
        };
        foreach ($rekening as &$baris) {
            $id = (int) $baris['id'];
            $baris['rekening_akhir'] = empty($anak[$id]);
            $baris['realisasi'] = $hitung($id);
            $baris['sisa'] = (float) $baris['jumlah_anggaran'] - $baris['realisasi'];
            $baris['persentase'] = (float) $baris['jumlah_anggaran'] > 0
                ? ($baris['realisasi'] / (float) $baris['jumlah_anggaran']) * 100 : null;
            $baris['transaksi'] = $transaksiByRekening[$id] ?? [];
        }
        unset($baris);

        return [
            'dpa' => $dokumen,
            'kegiatan' => $kegiatan,
            'subkegiatan' => $subkegiatan,
            'rekening' => $rekening,
            'total_pagu' => (float) $kegiatan['pagu_kegiatan'],
            'total_realisasi' => $totalAktif,
            'total_sisa' => (float) $kegiatan['pagu_kegiatan'] - $totalAktif,
            'jumlah_transaksi' => count($transaksi),
        ];
    }

    public function tutupBuku(int $dpaId, string $alasan, int $workspaceId, int $penggunaId): void
    {
        if (trim($alasan) === '') throw new RuntimeException('Alasan tutup buku wajib diisi.');
        $dpa = $this->db->table('dpa')->where('id', $dpaId)->where('workspace_id', $workspaceId)
            ->where('dihapus_pada', null)->get()->getRowArray();
        if (!$dpa) throw new RuntimeException('DPA tidak ditemukan.');
        if (($dpa['status_siklus'] ?? 'BERJALAN') === 'TUTUP_BUKU') throw new RuntimeException('DPA sudah berstatus tutup buku.');
        if ($this->db->table('dpa_versi')->where('dpa_id', $dpaId)->where('status_versi', 'DRAFT')->countAllResults() > 0) {
            throw new RuntimeException('Masih ada versi DRAFT. Selesaikan pemeriksaan sebelum tutup buku.');
        }
        $imporTertunda = $this->db->table('dpa_impor')->where('dpa_id', $dpaId)->whereIn('status_impor', ['DIUNGGAH', 'BELUM_DIEKSTRAK', 'HASIL_EKSTRAKSI', 'EKSTRAKSI_GAGAL', 'MENUNGGU_PEMERIKSAAN'])->countAllResults();
        if ($imporTertunda > 0) throw new RuntimeException('Masih ada dokumen impor yang belum diselesaikan. Selesaikan atau batalkan proses impor sebelum tutup buku.');
        $waktu = date('Y-m-d H:i:s');
        $this->db->transBegin();
        try {
            $this->db->table('dpa')->where('id', $dpaId)->where('workspace_id', $workspaceId)
                ->where('status_siklus !=', 'TUTUP_BUKU')->update([
                    'status_siklus' => 'TUTUP_BUKU', 'ditutup_oleh' => $penggunaId,
                    'ditutup_pada' => $waktu, 'alasan_tutup_buku' => trim($alasan),
                ]);
            if ($this->db->affectedRows() !== 1) throw new RuntimeException('DPA sudah berubah atau telah ditutup. Muat ulang halaman.');
            $this->db->table('dpa_siklus_riwayat')->insert([
                'dpa_id' => $dpaId, 'status_sebelumnya' => $dpa['status_siklus'] ?? 'BERJALAN',
                'status_baru' => 'TUTUP_BUKU', 'alasan' => trim($alasan),
                'dilakukan_oleh' => $penggunaId, 'dibuat_pada' => $waktu,
            ]);
            if ($this->db->transStatus() === false) throw new RuntimeException('Catatan tutup buku gagal disimpan.');
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function tambah(array $data, int $workspaceId, int $penggunaId): int
    {
        $rekening = $this->rekeningAkhir((int) $data['dpa_rekening_id'], $workspaceId);
        if (($rekening['status_siklus'] ?? 'BERJALAN') === 'TUTUP_BUKU') throw new RuntimeException('DPA sudah tutup buku. Transaksi baru tidak dapat ditambahkan.');
        $nominal = (float) $data['nominal'];
        if ($nominal <= 0) throw new RuntimeException('Nominal harus lebih besar dari nol.');
        $sekarang = date('Y-m-d H:i:s');
        $this->db->transBegin();
        try {
            $this->db->table('realisasi_keuangan')->insert([
                'dpa_rekening_id' => $rekening['id'],
                'tanggal_transaksi' => $data['tanggal_transaksi'],
                'uraian' => $data['uraian'] ?: null,
                'nominal' => $nominal,
                'status_transaksi' => 'AKTIF',
                'dibuat_oleh' => $penggunaId, 'dibuat_pada' => $sekarang,
            ]);
            $id = (int) $this->db->insertID();
            $this->audit($id, 'TAMBAH', null, $data, null, $penggunaId, $sekarang);
            $this->db->transCommit();
            return $id;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function ubah(int $id, array $data, int $workspaceId, int $penggunaId): void
    {
        $lama = $this->transaksiMilikWorkspace($id, $workspaceId);
        if (!$lama) throw new RuntimeException('Transaksi tidak ditemukan.');
        if (($lama['status_siklus'] ?? 'BERJALAN') === 'TUTUP_BUKU') throw new RuntimeException('DPA sudah tutup buku. Transaksi tidak dapat dikoreksi.');
        $nominal = (float) $data['nominal'];
        if ($nominal <= 0) throw new RuntimeException('Nominal harus lebih besar dari nol.');
        $baru = ['tanggal_transaksi' => $data['tanggal_transaksi'], 'uraian' => $data['uraian'] ?: null, 'nominal' => $nominal];
        $sekarang = date('Y-m-d H:i:s');
        $this->db->transBegin();
        try {
            $this->db->table('realisasi_keuangan')->where('id', $id)->update($baru + ['diubah_oleh' => $penggunaId, 'diubah_pada' => $sekarang]);
            $this->audit($id, 'UBAH', $lama, $baru, $data['alasan'] ?? null, $penggunaId, $sekarang);
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function hapus(int $id, string $alasan, int $workspaceId, int $penggunaId): void
    {
        $lama = $this->transaksiMilikWorkspace($id, $workspaceId);
        if (!$lama) throw new RuntimeException('Transaksi tidak ditemukan.');
        if (($lama['status_siklus'] ?? 'BERJALAN') === 'TUTUP_BUKU') throw new RuntimeException('DPA sudah tutup buku. Transaksi tidak dapat dibatalkan.');
        if (trim($alasan) === '') throw new RuntimeException('Alasan pembatalan wajib diisi.');
        $sekarang = date('Y-m-d H:i:s');
        $this->db->transBegin();
        try {
            $this->db->table('realisasi_keuangan')->where('id', $id)->update([
                'status_transaksi' => 'DIBATALKAN', 'diubah_oleh' => $penggunaId, 'diubah_pada' => $sekarang,
            ]);
            $this->audit($id, 'BATAL', $lama, ['status_transaksi' => 'DIBATALKAN'], $alasan, $penggunaId, $sekarang);
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function riwayat(int $rekeningId, int $workspaceId): array
    {
        $rekening = $this->rekeningMilikWorkspace($rekeningId, $workspaceId);
        $query = $this->db->table('realisasi_keuangan t')
            ->select('t.*, r.kode_rekening AS kode_rekening_asal, r.uraian_rekening AS uraian_rekening_asal')
            ->join('dpa_rekening r', 'r.id = t.dpa_rekening_id')
            ->join('dpa_subkegiatan s', 's.id = r.dpa_subkegiatan_id')
            ->join('dpa_kegiatan k', 'k.id = s.dpa_kegiatan_id')
            ->join('dpa_versi v', 'v.id = k.dpa_versi_id')
            ->join('dpa d', 'd.id = v.dpa_id')
            ->where('d.workspace_id', $workspaceId)
            ->where('v.dpa_id', $rekening['dpa_id']);
        if (!empty($rekening['rekening_identitas_id'])) {
            $query->where('r.rekening_identitas_id', $rekening['rekening_identitas_id']);
        } else {
            $query->where('r.id', $rekeningId);
        }

        return $query->orderBy('t.tanggal_transaksi')->orderBy('t.id')
            ->get()->getResultArray();
    }

    private function rekeningAkhir(int $id, int $workspaceId): array
    {
        $row = $this->db->table('dpa_rekening r')
            ->select('r.*, k.dpa_versi_id, v.dpa_id, d.status_siklus')->join('dpa_subkegiatan s', 's.id=r.dpa_subkegiatan_id')
            ->join('dpa_kegiatan k', 'k.id=s.dpa_kegiatan_id')
            ->join('dpa_versi v', 'v.id=k.dpa_versi_id')
            ->join('dpa d', 'd.id=v.dpa_id')
            ->where('r.id', $id)->where('d.workspace_id', $workspaceId)
            ->where('v.status_versi', 'DISETUJUI')->get()->getRowArray();
        if (!$row) throw new RuntimeException('Rekening tidak ditemukan pada workspace aktif.');
        $adaAnak = $this->db->table('dpa_rekening')->where('rekening_induk_id', $id)->countAllResults() > 0;
        if ($adaAnak) throw new RuntimeException('Realisasi hanya dapat dicatat pada kode rekening akhir.');
        return $row;
    }


    private function rekeningMilikWorkspace(int $id, int $workspaceId): array
    {
        $row = $this->db->table('dpa_rekening r')
            ->select('r.*, k.dpa_versi_id, v.dpa_id')->join('dpa_subkegiatan s', 's.id=r.dpa_subkegiatan_id')
            ->join('dpa_kegiatan k', 'k.id=s.dpa_kegiatan_id')
            ->join('dpa_versi v', 'v.id=k.dpa_versi_id')
            ->join('dpa d', 'd.id=v.dpa_id')
            ->where('r.id', $id)->where('d.workspace_id', $workspaceId)->get()->getRowArray();
        if (!$row) throw new RuntimeException('Rekening tidak ditemukan pada workspace ini.');
        if ($this->db->table('dpa_rekening')->where('rekening_induk_id', $id)->countAllResults() > 0) {
            throw new RuntimeException('Riwayat transaksi hanya tersedia pada rekening akhir.');
        }
        return $row;
    }

    private function transaksiMilikWorkspace(int $id, int $workspaceId): ?array
    {
        return $this->db->table('realisasi_keuangan t')->select('t.*')
            ->join('dpa_rekening r', 'r.id=t.dpa_rekening_id')
            ->join('dpa_subkegiatan s', 's.id=r.dpa_subkegiatan_id')
            ->join('dpa_kegiatan k', 'k.id=s.dpa_kegiatan_id')
            ->join('dpa_versi v', 'v.id=k.dpa_versi_id')
            ->join('dpa d', 'd.id=v.dpa_id')
            ->select('d.status_siklus')->where('t.id', $id)->where('d.workspace_id', $workspaceId)
            ->get()->getRowArray() ?: null;
    }

    private function audit(int $id, string $aksi, ?array $lama, ?array $baru, ?string $alasan, int $penggunaId, string $waktu): void
    {
        $this->db->table('realisasi_riwayat')->insert([
            'realisasi_id' => $id, 'aksi' => $aksi,
            'data_sebelumnya' => $lama ? json_encode($lama, JSON_UNESCAPED_UNICODE) : null,
            'data_baru' => $baru ? json_encode($baru, JSON_UNESCAPED_UNICODE) : null,
            'alasan' => $alasan, 'dilakukan_oleh' => $penggunaId, 'dibuat_pada' => $waktu,
        ]);
    }
}