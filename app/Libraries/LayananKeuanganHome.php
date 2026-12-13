<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;

class LayananKeuanganHome
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Mengambil ringkasan transaksi pada satu bulan tanpa mengubah data.
     */
    public function ringkasan(int $penggunaId, int $workspaceId, string $periode): array
    {
        if ($penggunaId < 1 || $workspaceId < 1 || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode)) {
            throw new InvalidArgumentException('Periode atau identitas workspace tidak valid.');
        }

        $awal = $periode . '-01';
        $akhir = date('Y-m-t', strtotime($awal));

        $jumlah = $this->db->table('home_keuangan_transaksi')
            ->select("jenis, COALESCE(SUM(total_jumlah), 0) AS total, COUNT(*) AS jumlah", false)
            ->where('pengguna_id', $penggunaId)
            ->where('workspace_id', $workspaceId)
            ->where('tanggal_transaksi >=', $awal)
            ->where('tanggal_transaksi <=', $akhir)
            ->groupBy('jenis')
            ->get()->getResultArray();

        $total = ['pemasukan' => 0.0, 'pengeluaran' => 0.0, 'jumlah_transaksi' => 0];
        foreach ($jumlah as $baris) {
            $jenis = (string) $baris['jenis'];
            if (array_key_exists($jenis, $total)) {
                $total[$jenis] = (float) $baris['total'];
                $total['jumlah_transaksi'] += (int) $baris['jumlah'];
            }
        }

        $transaksi = $this->db->table('home_keuangan_transaksi')
            ->select('id, jenis, tanggal_transaksi, deskripsi, total_jumlah, sumber')
            ->where('pengguna_id', $penggunaId)
            ->where('workspace_id', $workspaceId)
            ->where('tanggal_transaksi >=', $awal)
            ->where('tanggal_transaksi <=', $akhir)
            ->orderBy('tanggal_transaksi', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit(10)
            ->get()->getResultArray();

        return [
            'periode' => $periode,
            'pemasukan' => $total['pemasukan'],
            'pengeluaran' => $total['pengeluaran'],
            'selisih' => $total['pemasukan'] - $total['pengeluaran'],
            'jumlah_transaksi' => $total['jumlah_transaksi'],
            'transaksi_terbaru' => $transaksi,
        ];
    }
}
