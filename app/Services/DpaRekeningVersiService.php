<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

class DpaRekeningVersiService
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Membuat identitas permanen untuk snapshot rekening yang sudah tersimpan.
     * Identitas tidak dibentuk dari kode rekening agar perubahan kode tidak
     * dianggap sebagai rekening baru secara otomatis.
     */
    public function buatIdentitas(int $rekeningId, int $workspaceId): int
    {
        $rekening = $this->rekeningDalamWorkspace($rekeningId, $workspaceId);
        if (!empty($rekening['rekening_identitas_id'])) {
            return (int) $rekening['rekening_identitas_id'];
        }

        $waktu = date('Y-m-d H:i:s');
        $this->db->transBegin();

        try {
            // Kunci baris snapshot untuk mencegah dua proses membuat identitas ganda.
            $terkunci = $this->db->query(
                'SELECT id, rekening_identitas_id FROM dpa_rekening WHERE id = ? FOR UPDATE',
                [$rekeningId]
            )->getRowArray();

            if (!$terkunci) {
                throw new RuntimeException('Rekening tidak ditemukan.');
            }
            if (!empty($terkunci['rekening_identitas_id'])) {
                $this->db->transCommit();
                return (int) $terkunci['rekening_identitas_id'];
            }

            $this->db->table('dpa_rekening_identitas')->insert([
                'workspace_id' => $workspaceId,
                'kode_identitas' => 'RID-' . strtoupper(bin2hex(random_bytes(12))),
                'kode_rekening_pertama' => $rekening['kode_rekening'],
                'uraian_pertama' => $rekening['uraian_rekening'],
                'dibuat_pada' => $waktu,
            ]);
            $identitasId = (int) $this->db->insertID();

            $this->db->table('dpa_rekening')
                ->where('id', $rekeningId)
                ->update(['rekening_identitas_id' => $identitasId]);

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Identitas rekening gagal disimpan.');
            }

            $this->db->transCommit();
            return $identitasId;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Menghubungkan snapshot versi baru dengan identitas lama setelah
     * kesamaan rekening diperiksa oleh petugas.
     */
    public function tetapkanIdentitas(int $rekeningId, int $identitasId, int $workspaceId): void
    {
        $rekening = $this->rekeningDalamWorkspace($rekeningId, $workspaceId);
        $identitas = $this->db->table('dpa_rekening_identitas')
            ->where('id', $identitasId)
            ->where('workspace_id', $workspaceId)
            ->get()->getRowArray();

        if (!$identitas) {
            throw new RuntimeException('Identitas rekening tidak ditemukan pada workspace ini.');
        }

        if (!empty($rekening['rekening_identitas_id'])
            && (int) $rekening['rekening_identitas_id'] !== $identitasId) {
            throw new RuntimeException('Snapshot rekening sudah memiliki identitas lain.');
        }

        // Satu identitas hanya boleh muncul sekali dalam satu versi dokumen.
        $duplikat = $this->db->table('dpa_rekening r')
            ->join('dpa_subkegiatan s', 's.id = r.dpa_subkegiatan_id')
            ->join('dpa_kegiatan k', 'k.id = s.dpa_kegiatan_id')
            ->where('k.dpa_versi_id', $rekening['dpa_versi_id'])
            ->where('r.rekening_identitas_id', $identitasId)
            ->where('r.id !=', $rekeningId)
            ->countAllResults();

        if ($duplikat > 0) {
            throw new RuntimeException('Identitas yang sama sudah digunakan pada versi dokumen ini.');
        }

        $this->db->table('dpa_rekening')
            ->where('id', $rekeningId)
            ->update(['rekening_identitas_id' => $identitasId]);
    }

    /**
     * Mencatat hubungan snapshot rekening lintas versi.
     * Pemetaan tidak memindahkan transaksi dan tidak mengubah identitas asal.
     */
    public function buatPemetaan(
        int $rekeningAsalId,
        int $rekeningTujuanId,
        string $jenis,
        int $workspaceId,
        int $penggunaId,
        ?string $catatan = null
    ): int {
        $jenis = strtoupper(trim($jenis));
        $jenisDiizinkan = ['SAMA', 'BERUBAH', 'PECAH', 'GABUNG'];

        if (!in_array($jenis, $jenisDiizinkan, true)) {
            throw new RuntimeException('Jenis pemetaan tidak valid.');
        }
        if ($rekeningAsalId === $rekeningTujuanId) {
            throw new RuntimeException('Rekening asal dan tujuan tidak boleh sama.');
        }

        $asal = $this->rekeningDalamWorkspace($rekeningAsalId, $workspaceId);
        $tujuan = $this->rekeningDalamWorkspace($rekeningTujuanId, $workspaceId);

        if ((int) $asal['dpa_id'] !== (int) $tujuan['dpa_id']) {
            throw new RuntimeException('Pemetaan hanya dapat dilakukan dalam dokumen DPA yang sama.');
        }
        if ((int) $asal['dpa_versi_id'] === (int) $tujuan['dpa_versi_id']) {
            throw new RuntimeException('Pemetaan harus menghubungkan dua versi dokumen yang berbeda.');
        }
        if ((int) $asal['nomor_versi'] >= (int) $tujuan['nomor_versi']) {
            throw new RuntimeException('Rekening tujuan harus berasal dari versi yang lebih baru.');
        }
        if (empty($asal['rekening_identitas_id']) || empty($tujuan['rekening_identitas_id'])) {
            throw new RuntimeException('Kedua rekening harus memiliki identitas permanen sebelum dipetakan.');
        }
        if ((int) $asal['rekening_identitas_id'] === (int) $tujuan['rekening_identitas_id']) {
            throw new RuntimeException('Kedua rekening sudah menggunakan identitas yang sama; pemetaan tambahan tidak diperlukan.');
        }

        $ada = $this->db->table('dpa_rekening_pemetaan')
            ->where('rekening_asal_id', $rekeningAsalId)
            ->where('rekening_tujuan_id', $rekeningTujuanId)
            ->countAllResults();
        if ($ada > 0) {
            throw new RuntimeException('Pemetaan antara kedua rekening sudah tercatat.');
        }

        $waktu = date('Y-m-d H:i:s');
        $this->db->table('dpa_rekening_pemetaan')->insert([
            'rekening_asal_id' => $rekeningAsalId,
            'rekening_tujuan_id' => $rekeningTujuanId,
            'jenis_pemetaan' => $jenis,
            'status_validasi' => 'MENUNGGU',
            'catatan' => $catatan,
            'dibuat_oleh' => $penggunaId,
            'dibuat_pada' => $waktu,
        ]);

        return (int) $this->db->insertID();
    }

    public function validasiPemetaan(
        int $pemetaanId,
        string $keputusan,
        int $workspaceId,
        int $penggunaId,
        ?string $catatan = null
    ): void {
        $keputusan = strtoupper(trim($keputusan));
        if (!in_array($keputusan, ['DISETUJUI', 'DITOLAK'], true)) {
            throw new RuntimeException('Keputusan validasi tidak dikenal.');
        }

        $pemetaan = $this->db->table('dpa_rekening_pemetaan p')
            ->join('dpa_rekening r', 'r.id = p.rekening_asal_id')
            ->join('dpa_subkegiatan s', 's.id = r.dpa_subkegiatan_id')
            ->join('dpa_kegiatan k', 'k.id = s.dpa_kegiatan_id')
            ->join('dpa_versi v', 'v.id = k.dpa_versi_id')
            ->join('dpa d', 'd.id = v.dpa_id')
            ->select('p.*')
            ->where('p.id', $pemetaanId)
            ->where('d.workspace_id', $workspaceId)
            ->get()->getRowArray();

        if (!$pemetaan) {
            throw new RuntimeException('Pemetaan tidak ditemukan pada workspace ini.');
        }
        if ($pemetaan['status_validasi'] !== 'MENUNGGU') {
            throw new RuntimeException('Pemetaan sudah pernah diproses.');
        }

        $catatanFinal = trim((string) $catatan);
        $this->db->transBegin();
        try {
            // Pemetaan satu-ke-satu yang disetujui memakai identitas permanen
            // yang sama. Transaksi tetap berada pada snapshot rekening asal.
            // Pemetaan PECAH/GABUNG hanya menjadi catatan relasi, tanpa
            // mengalokasikan atau menggabungkan nominal realisasi.
            if ($keputusan === 'DISETUJUI' && in_array($pemetaan['jenis_pemetaan'], ['SAMA', 'BERUBAH'], true)) {
                $detail = $this->db->table('dpa_rekening_pemetaan p')
                    ->select('p.*, ra.rekening_identitas_id AS identitas_asal, rt.rekening_identitas_id AS identitas_tujuan, kt.dpa_versi_id AS versi_tujuan')
                    ->join('dpa_rekening ra', 'ra.id = p.rekening_asal_id')
                    ->join('dpa_rekening rt', 'rt.id = p.rekening_tujuan_id')
                    ->join('dpa_subkegiatan st', 'st.id = rt.dpa_subkegiatan_id')
                    ->join('dpa_kegiatan kt', 'kt.id = st.dpa_kegiatan_id')
                    ->where('p.id', $pemetaanId)
                    ->get()->getRowArray();

                if (!$detail || empty($detail['identitas_asal'])) {
                    throw new RuntimeException('Rekening asal belum memiliki identitas permanen.');
                }
                if (!empty($detail['identitas_tujuan'])
                    && (int) $detail['identitas_tujuan'] !== (int) $detail['identitas_asal']) {
                    // Identitas awal yang otomatis dibuat saat impor boleh diganti
                    // hanya jika snapshot tujuan belum memiliki transaksi.
                    $adaTransaksiTujuan = $this->db->table('realisasi_keuangan')
                        ->where('dpa_rekening_id', (int) $detail['rekening_tujuan_id'])
                        ->countAllResults();
                    if ($adaTransaksiTujuan > 0) {
                        throw new RuntimeException('Rekening tujuan sudah memiliki transaksi. Identitas tidak dapat diganti otomatis.');
                    }
                }

                $duplikat = $this->db->table('dpa_rekening')
                    ->where('rekening_identitas_id', (int) $detail['identitas_asal'])
                    ->where('dpa_rekening.id !=', (int) $detail['rekening_tujuan_id'])
                    ->join('dpa_subkegiatan s', 's.id = dpa_rekening.dpa_subkegiatan_id')
                    ->join('dpa_kegiatan k', 'k.id = s.dpa_kegiatan_id')
                    ->where('k.dpa_versi_id', (int) $detail['versi_tujuan'])
                    ->countAllResults();
                if ($duplikat > 0) {
                    throw new RuntimeException('Identitas rekening sudah digunakan pada versi tujuan.');
                }

                $this->db->table('dpa_rekening')
                    ->where('id', (int) $detail['rekening_tujuan_id'])
                    ->update(['rekening_identitas_id' => (int) $detail['identitas_asal']]);
            }

            $data = [
                'status_validasi' => $keputusan,
                'divalidasi_oleh' => $penggunaId,
                'divalidasi_pada' => date('Y-m-d H:i:s'),
            ];
            if ($catatanFinal !== '') {
                $data['catatan'] = $catatanFinal;
            }

            $this->db->table('dpa_rekening_pemetaan')
                ->where('id', $pemetaanId)
                ->update($data);

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Validasi pemetaan gagal disimpan.');
            }
            $this->db->transCommit();
        } catch (\\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function daftarPemetaan(int $dpaId, int $workspaceId): array
    {
        $dpa = $this->db->table('dpa')
            ->where('id', $dpaId)
            ->where('workspace_id', $workspaceId)
            ->where('status_aktif', 1)
            ->get()->getRowArray();

        if (!$dpa) {
            throw new RuntimeException('Dokumen DPA tidak ditemukan pada workspace ini.');
        }

        return $this->db->table('dpa_rekening_pemetaan p')
            ->select('p.*, ra.kode_rekening AS kode_asal, ra.uraian_rekening AS uraian_asal, rt.kode_rekening AS kode_tujuan, rt.uraian_rekening AS uraian_tujuan, va.nomor_versi AS versi_asal, vt.nomor_versi AS versi_tujuan')
            ->join('dpa_rekening ra', 'ra.id = p.rekening_asal_id')
            ->join('dpa_subkegiatan sa', 'sa.id = ra.dpa_subkegiatan_id')
            ->join('dpa_kegiatan ka', 'ka.id = sa.dpa_kegiatan_id')
            ->join('dpa_versi va', 'va.id = ka.dpa_versi_id')
            ->join('dpa_rekening rt', 'rt.id = p.rekening_tujuan_id')
            ->join('dpa_subkegiatan st', 'st.id = rt.dpa_subkegiatan_id')
            ->join('dpa_kegiatan kt', 'kt.id = st.dpa_kegiatan_id')
            ->join('dpa_versi vt', 'vt.id = kt.dpa_versi_id')
            ->where('va.dpa_id', $dpaId)
            ->where('vt.dpa_id', $dpaId)
            ->orderBy('va.nomor_versi')
            ->orderBy('vt.nomor_versi')
            ->get()->getResultArray();
    }

    private function rekeningDalamWorkspace(int $rekeningId, int $workspaceId): array
    {
        $rekening = $this->db->table('dpa_rekening r')
            ->select('r.*, k.dpa_versi_id, v.dpa_id, v.nomor_versi, d.workspace_id')
            ->join('dpa_subkegiatan s', 's.id = r.dpa_subkegiatan_id')
            ->join('dpa_kegiatan k', 'k.id = s.dpa_kegiatan_id')
            ->join('dpa_versi v', 'v.id = k.dpa_versi_id')
            ->join('dpa d', 'd.id = v.dpa_id')
            ->where('r.id', $rekeningId)
            ->where('d.workspace_id', $workspaceId)
            ->get()->getRowArray();

        if (!$rekening) {
            throw new RuntimeException('Rekening tidak ditemukan pada workspace ini.');
        }

        return $rekening;
    }
}
