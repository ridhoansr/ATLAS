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

        // Pemulihan idempotent untuk versi yang telanjur disetujui sebelum
        // pewarisan identitas diterapkan. Hanya kode rekening dan subkegiatan
        // yang sama persis yang disambungkan ke identitas versi dasar.
        if (!empty($versi['versi_dasar_id'])) {
            $this->pastikanIdentitasVersiDasar(
                (int) $versi['versi_dasar_id'],
                (int) $versi['id']
            );
        }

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
     * Menautkan snapshot rekening versi aktif ke identitas versi dasar
     * untuk rekening yang tidak berubah. Aman dipanggil berulang kali.
     */
    private function pastikanIdentitasVersiDasar(int $versiDasarId, int $versiAktifId): void
    {
        $lama = $this->db->table('dpa_rekening r')
            ->select('r.rekening_identitas_id, r.kode_rekening, s.kode_subkegiatan')
            ->join('dpa_subkegiatan s', 's.id = r.dpa_subkegiatan_id')
            ->join('dpa_kegiatan k', 'k.id = s.dpa_kegiatan_id')
            ->where('k.dpa_versi_id', $versiDasarId)
            ->where('r.rekening_identitas_id IS NOT NULL', null, false)
            ->get()->getResultArray();

        $baru = $this->db->table('dpa_rekening r')
            ->select('r.id, r.rekening_identitas_id, r.kode_rekening, s.kode_subkegiatan')
            ->join('dpa_subkegiatan s', 's.id = r.dpa_subkegiatan_id')
            ->join('dpa_kegiatan k', 'k.id = s.dpa_kegiatan_id')
            ->where('k.dpa_versi_id', $versiAktifId)
            ->where('r.rekening_identitas_id IS NOT NULL', null, false)
            ->get()->getResultArray();

        $indeksLama = [];
        foreach ($lama as $row) {
            $key = 'sub:' . (string) $row['kode_subkegiatan']
                . '|rekening:' . (string) $row['kode_rekening'];
            $indeksLama[$key][] = (int) $row['rekening_identitas_id'];
        }

        foreach ($baru as $row) {
            $key = 'sub:' . (string) $row['kode_subkegiatan']
                . '|rekening:' . (string) $row['kode_rekening'];
            $identitasLama = $indeksLama[$key] ?? [];

            if (count($identitasLama) !== 1
                || (int) $row['rekening_identitas_id'] === $identitasLama[0]) {
                continue;
            }

            $this->db->table('dpa_rekening')
                ->where('id', (int) $row['id'])
                ->where('rekening_identitas_id', (int) $row['rekening_identitas_id'])
                ->update(['rekening_identitas_id' => $identitasLama[0]]);
        }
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

    /**
     * Daftar audit transaksi realisasi untuk halaman Riwayat Perubahan.
     * Seluruh hasil dibatasi pada workspace pemanggil.
     */
    public function daftarPerubahan(int $workspaceId, array $filter): array
    {
        $builder = $this->db->table('realisasi_riwayat h')
            ->select('h.id, h.realisasi_id, h.aksi, h.alasan, h.dibuat_pada, h.dilakukan_oleh,
                t.tanggal_transaksi, t.uraian, t.nominal, t.status_transaksi,
                r.kode_rekening, r.uraian_rekening, d.nomor_dpa, d.tahun_anggaran,
                u.nama_lengkap')
            ->join('realisasi_keuangan t', 't.id = h.realisasi_id')
            ->join('dpa_rekening r', 'r.id = t.dpa_rekening_id')
            ->join('dpa_subkegiatan s', 's.id = r.dpa_subkegiatan_id')
            ->join('dpa_kegiatan k', 'k.id = s.dpa_kegiatan_id')
            ->join('dpa_versi v', 'v.id = k.dpa_versi_id')
            ->join('dpa d', 'd.id = v.dpa_id')
            ->join('pengguna u', 'u.id = h.dilakukan_oleh', 'left')
            ->where('d.workspace_id', $workspaceId);

        if (!empty($filter['tanggal_mulai'])) $builder->where('h.dibuat_pada >=', $filter['tanggal_mulai'] . ' 00:00:00');
        if (!empty($filter['tanggal_akhir'])) $builder->where('h.dibuat_pada <=', $filter['tanggal_akhir'] . ' 23:59:59');
        if (!empty($filter['tahun_anggaran'])) $builder->where('d.tahun_anggaran', (int) $filter['tahun_anggaran']);
        if (!empty($filter['dpa_id'])) $builder->where('d.id', (int) $filter['dpa_id']);
        if (!empty($filter['aksi'])) $builder->where('h.aksi', $filter['aksi']);
        if (!empty($filter['pengguna_id'])) $builder->where('h.dilakukan_oleh', (int) $filter['pengguna_id']);
        if (!empty($filter['q'])) {
            $q = trim((string) $filter['q']);
            $builder->groupStart()
                ->like('r.kode_rekening', $q)
                ->orLike('r.uraian_rekening', $q)
                ->orLike('t.uraian', $q)
                ->orLike('d.nomor_dpa', $q)
                ->orLike('u.nama_lengkap', $q)
                ->groupEnd();
        }

        $jumlah = (clone $builder)->countAllResults();
        $ringkasanQuery = clone $builder;
        $ringkasan = $ringkasanQuery->select('h.aksi, COUNT(*) AS jumlah', false)
            ->groupBy('h.aksi')->get()->getResultArray();
        $ringkasanAksi = ['TAMBAH' => 0, 'UBAH' => 0, 'BATAL' => 0];
        foreach ($ringkasan as $item) {
            if (isset($ringkasanAksi[$item['aksi']])) $ringkasanAksi[$item['aksi']] = (int) $item['jumlah'];
        }
        $halaman = max(1, (int) ($filter['halaman'] ?? 1));
        $batas = min(100, max(10, (int) ($filter['batas'] ?? 20)));
        $data = $builder->orderBy('h.dibuat_pada', 'DESC')->orderBy('h.id', 'DESC')
            ->limit($batas, ($halaman - 1) * $batas)->get()->getResultArray();

        return [
            'data' => $data,
            'jumlah' => $jumlah,
            'ringkasan' => $ringkasanAksi,
            'halaman' => $halaman,
            'batas' => $batas,
            'total_halaman' => (int) ceil($jumlah / $batas),
        ];
    }

    /**
     * Detail satu catatan audit; tidak dapat mengambil data workspace lain.
     */
    public function detailPerubahan(int $riwayatId, int $workspaceId): array
    {
        $row = $this->db->table('realisasi_riwayat h')
            ->select('h.*, t.tanggal_transaksi, t.uraian, t.nominal, t.status_transaksi,
                r.kode_rekening, r.uraian_rekening, s.kode_subkegiatan, s.uraian_subkegiatan,
                d.nomor_dpa, d.tahun_anggaran, u.nama_lengkap')
            ->join('realisasi_keuangan t', 't.id = h.realisasi_id')
            ->join('dpa_rekening r', 'r.id = t.dpa_rekening_id')
            ->join('dpa_subkegiatan s', 's.id = r.dpa_subkegiatan_id')
            ->join('dpa_kegiatan k', 'k.id = s.dpa_kegiatan_id')
            ->join('dpa_versi v', 'v.id = k.dpa_versi_id')
            ->join('dpa d', 'd.id = v.dpa_id')
            ->join('pengguna u', 'u.id = h.dilakukan_oleh', 'left')
            ->where('h.id', $riwayatId)
            ->where('d.workspace_id', $workspaceId)
            ->get()->getRowArray();

        if (!$row) throw new RuntimeException('Riwayat perubahan tidak ditemukan.');
        $row['data_sebelumnya'] = json_decode((string) ($row['data_sebelumnya'] ?? ''), true) ?: [];
        $row['data_baru'] = json_decode((string) ($row['data_baru'] ?? ''), true) ?: [];
        return $row;
    }

    private function rekeningAkhir(int $id, int $workspaceId): array
    {
        $row = $this->db->table('dpa_rekening r')
            ->select('r.*, k.dpa_versi_id, v.dpa_id')->join('dpa_subkegiatan s', 's.id=r.dpa_subkegiatan_id')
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