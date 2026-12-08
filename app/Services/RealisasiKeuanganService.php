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

        $versi = $this->db->table('dpa_versi')
            ->where('dpa_id', $dpaId)->where('status_versi', 'DISETUJUI')
            ->orderBy('nomor_versi', 'DESC')->get()->getRowArray();
        if (!$versi) return ['dpa' => $dpa, 'versi' => null, 'rekening' => []];

        $rows = $this->db->table('dpa_rekening r')
            ->select('r.id,r.rekening_induk_id,r.kode_rekening,r.uraian_rekening,r.jumlah_anggaran,r.tingkat,r.urutan,s.id AS subkegiatan_id,s.kode_subkegiatan,s.uraian_subkegiatan')
            ->join('dpa_subkegiatan s', 's.id=r.dpa_subkegiatan_id')
            ->join('dpa_kegiatan k', 'k.id=s.dpa_kegiatan_id')
            ->where('k.dpa_versi_id', $versi['id'])
            ->orderBy('s.urutan')->orderBy('r.urutan')->orderBy('r.id')
            ->get()->getResultArray();

        $totals = $this->db->table('realisasi_keuangan')
            ->select('dpa_rekening_id, SUM(nominal) AS total')
            ->where('status_transaksi', 'AKTIF')
            ->groupBy('dpa_rekening_id')->get()->getResultArray();
        $map = [];
        foreach ($totals as $total) $map[(int) $total['dpa_rekening_id']] = (float) $total['total'];

        $anak = [];
        foreach ($rows as $row) {
            if ($row['rekening_induk_id']) $anak[(int) $row['rekening_induk_id']][] = (int) $row['id'];
        }
        $nilai = [];
        $hitung = function (int $id) use (&$hitung, &$nilai, &$map, &$anak): float {
            if (isset($nilai[$id])) return $nilai[$id];
            if (empty($anak[$id])) return $nilai[$id] = ($map[$id] ?? 0.0);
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

        return ['dpa' => $dpa, 'versi' => $versi, 'rekening' => $rows];
    }

    public function tambah(array $data, int $workspaceId, int $penggunaId): int
    {
        $rekening = $this->rekeningAkhir((int) $data['dpa_rekening_id'], $workspaceId);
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
        $this->rekeningMilikWorkspace($rekeningId, $workspaceId);
        return $this->db->table('realisasi_keuangan')
            ->where('dpa_rekening_id', $rekeningId)->orderBy('tanggal_transaksi')->orderBy('id')
            ->get()->getResultArray();
    }

    private function rekeningAkhir(int $id, int $workspaceId): array
    {
        $row = $this->db->table('dpa_rekening r')
            ->select('r.*')->join('dpa_subkegiatan s', 's.id=r.dpa_subkegiatan_id')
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
            ->select('r.*')->join('dpa_subkegiatan s', 's.id=r.dpa_subkegiatan_id')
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
            ->where('t.id', $id)->where('d.workspace_id', $workspaceId)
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