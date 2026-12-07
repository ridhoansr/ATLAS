<?php

namespace App\Libraries;

use Throwable;

class LayananNotifikasi
{
    private $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Membuat notifikasi dalam kotak masuk setiap penerima secara idempoten.
     */
    public function buatUntukPenerima(
        array $penerima,
        int $workspaceId,
        string $judul,
        string $pesan,
        string $jenis,
        string $modul,
        int $sumberId,
        ?string $urlTujuan = null,
        ?string $kodeUnikDasar = null
    ): int {
        $dibuat = 0;
        $penerima = array_values(array_unique(array_filter(array_map('intval', $penerima))));
        $kodeUnikDasar = $kodeUnikDasar ?: strtoupper($modul) . ':' . $sumberId . ':' . $jenis;

        foreach ($penerima as $penggunaId) {
            $kodeUnik = substr($kodeUnikDasar . ':' . $penggunaId, 0, 190);
            $ada = $this->db->table('notifikasi')->where('kode_unik', $kodeUnik)->countAllResults();
            if ($ada > 0) {
                continue;
            }

            $ok = $this->db->table('notifikasi')->insert([
                'pengguna_id' => $penggunaId,
                'workspace_id' => $workspaceId,
                'judul' => $judul,
                'pesan' => $pesan,
                'jenis_notifikasi' => $jenis,
                'sumber_modul' => strtoupper($modul),
                'sumber_id' => $sumberId,
                'url_tujuan' => $urlTujuan,
                'kode_unik' => $kodeUnik,
                'status_baca' => 0,
                'dibuat_pada' => date('Y-m-d H:i:s'),
            ]);

            if ($ok) {
                $dibuat++;
            }
        }

        return $dibuat;
    }

    /**
     * Penerima tugas adalah pembuat tugas dan seluruh ADMIN OFFICE.
     */
    public function penerimaTugas(int $workspaceId, int $pembuatId): array
    {
        $admin = $this->db->table('pengguna_workspace pw')
            ->select('pw.pengguna_id')
            ->join('peran r', 'r.id = pw.peran_id')
            ->where('pw.workspace_id', $workspaceId)
            ->where('r.kode_peran', 'ADMIN')
            ->get()->getResultArray();

        $penerima = [$pembuatId];
        foreach ($admin as $baris) {
            $penerima[] = (int) $baris['pengguna_id'];
        }

        return array_values(array_unique(array_filter($penerima)));
    }

    public function daftar(int $penggunaId, int $workspaceId, array $filter = [], int $batas = 10): array
    {
        $builder = $this->db->table('notifikasi')
            ->where('pengguna_id', $penggunaId)
            ->where('workspace_id', $workspaceId);

        if (($filter['status'] ?? '') === 'BELUM_DIBACA') {
            $builder->where('status_baca', 0);
        }
        if (in_array(($filter['modul'] ?? ''), ['AGENDA', 'TUGAS'], true)) {
            $builder->where('sumber_modul', $filter['modul']);
        }

        return $builder->orderBy('dibuat_pada', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit(max(1, min($batas, 50)))
            ->get()->getResultArray();
    }

    public function jumlahBelumDibaca(int $penggunaId, int $workspaceId): int
    {
        return $this->db->table('notifikasi')
            ->where('pengguna_id', $penggunaId)
            ->where('workspace_id', $workspaceId)
            ->where('status_baca', 0)
            ->countAllResults();
    }

    public function tandaiDibaca(int $id, int $penggunaId, int $workspaceId): bool
    {
        return $this->db->table('notifikasi')
            ->where('id', $id)
            ->where('pengguna_id', $penggunaId)
            ->where('workspace_id', $workspaceId)
            ->where('status_baca', 0)
            ->update([
                'status_baca' => 1,
                'dibaca_pada' => date('Y-m-d H:i:s'),
            ]);
    }

    public function tandaiSemuaDibaca(int $penggunaId, int $workspaceId): bool
    {
        return $this->db->table('notifikasi')
            ->where('pengguna_id', $penggunaId)
            ->where('workspace_id', $workspaceId)
            ->where('status_baca', 0)
            ->update([
                'status_baca' => 1,
                'dibaca_pada' => date('Y-m-d H:i:s'),
            ]);
    }
}
