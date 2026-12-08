<?php

namespace App\Libraries;

class LayananHakAkses
{
    /**
     * Memeriksa izin pengguna pada workspace aktif.
     * Pemilik memiliki akses penuh tanpa perlu dicatat satu per satu.
     */
    public function boleh(int $penggunaId, int $workspaceId, string $kodeIzin): bool
    {
        if ($penggunaId < 1 || $workspaceId < 1 || $kodeIzin === '') {
            return false;
        }

        $db = db_connect();
        $keanggotaan = $db->table('pengguna_workspace pw')
            ->select('pw.peran_id, r.kode_peran')
            ->join('peran r', 'r.id = pw.peran_id')
            ->where('pw.pengguna_id', $penggunaId)
            ->where('pw.workspace_id', $workspaceId)
            ->get()->getRowArray();

        if (!$keanggotaan) {
            return false;
        }

        if ($keanggotaan['kode_peran'] === 'PEMILIK') {
            return true;
        }

        return $db->table('peran_hak_akses pha')
            ->join('hak_akses ha', 'ha.id = pha.hak_akses_id')
            ->where('pha.peran_id', (int) $keanggotaan['peran_id'])
            ->where('ha.workspace_id', $workspaceId)
            ->where('ha.kode_hak_akses', $kodeIzin)
            ->countAllResults() > 0;
    }
}
