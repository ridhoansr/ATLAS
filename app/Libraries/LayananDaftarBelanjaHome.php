<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;
use Throwable;

/** Layanan daftar belanja bulanan HOME. */
class LayananDaftarBelanjaHome
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    private function periodeValid(string $periode): string
    {
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode)) {
            throw new RuntimeException('Periode belanja tidak valid.');
        }
        return $periode;
    }

    /** Membuat periode sekali saja dengan menyalin produk aktif dan kebutuhan default. */
    public function pastikanPeriode(string $periode, int $penggunaId, int $workspaceId): int
    {
        $periode = $this->periodeValid($periode);
        $ada = $this->db->table('home_belanja_periode')
            ->where(['periode' => $periode, 'pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId])
            ->get()->getRowArray();
        if ($ada) return (int) $ada['id'];

        $this->db->transBegin();
        try {
            $this->db->table('home_belanja_periode')->insert([
                'pengguna_id' => $penggunaId,
                'workspace_id' => $workspaceId,
                'periode' => $periode,
                'dibuat_pada' => date('Y-m-d H:i:s'),
            ]);
            $periodeId = (int) $this->db->insertID();
            $produk = $this->db->table('home_belanja_produk')
                ->where(['pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId, 'status_aktif' => 1])
                ->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();

            $waktu = date('Y-m-d H:i:s');
            $baris = [];
            foreach ($produk as $p) {
                $baris[] = [
                    'pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId,
                    'periode_id' => $periodeId, 'produk_id' => $p['id'],
                    'nama_produk' => $p['nama'], 'kuantitas_default' => $p['kuantitas_default'],
                    'kuantitas' => $p['kuantitas_default'], 'satuan' => $p['satuan'],
                    'harga_estimasi' => $p['harga_default'], 'sudah_dibeli' => 0,
                    'urutan' => $p['urutan'], 'dibuat_pada' => $waktu, 'diperbarui_pada' => $waktu,
                ];
            }
            if ($baris) $this->db->table('home_belanja_item')->insertBatch($baris);
            if ($this->db->transStatus() === false) throw new RuntimeException('Periode belanja gagal dibuat.');
            $this->db->transCommit();
            return $periodeId;
        } catch (Throwable $e) {
            $this->db->transRollback();
            $ada = $this->db->table('home_belanja_periode')
                ->where(['periode' => $periode, 'pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId])
                ->get()->getRowArray();
            if ($ada) return (int) $ada['id'];
            throw $e;
        }
    }

    public function data(string $periode, int $penggunaId, int $workspaceId): array
    {
        $periodeId = $this->pastikanPeriode($periode, $penggunaId, $workspaceId);
        $items = $this->db->table('home_belanja_item')
            ->where(['periode_id' => $periodeId, 'pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId])
            ->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
        $riwayat = $this->db->table('home_belanja_periode')
            ->select('periode')->where(['pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId])
            ->orderBy('periode', 'DESC')->get()->getResultArray();
        $produk = $this->db->table('home_belanja_produk')
            ->where(['pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId])
            ->orderBy('status_aktif', 'DESC')->orderBy('urutan', 'ASC')->orderBy('nama', 'ASC')
            ->get()->getResultArray();

        return ['periode_id' => $periodeId, 'items' => $items, 'riwayat' => $riwayat, 'produk' => $produk];
    }

    private function item(int $id, int $penggunaId, int $workspaceId): array
    {
        $item = $this->db->table('home_belanja_item')
            ->where(['id' => $id, 'pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId])
            ->get()->getRowArray();
        if (!$item) throw new RuntimeException('Item belanja tidak ditemukan.');
        return $item;
    }

    public function ubahStatus(int $id, int $penggunaId, int $workspaceId): bool
    {
        $item = $this->item($id, $penggunaId, $workspaceId);
        $status = (int) !(bool) $item['sudah_dibeli'];
        $this->db->table('home_belanja_item')->where('id', $id)->update([
            'sudah_dibeli' => $status, 'diperbarui_pada' => date('Y-m-d H:i:s'),
        ]);
        return (bool) $status;
    }

    public function ubahItem(int $id, array $data, int $penggunaId, int $workspaceId): array
    {
        $this->item($id, $penggunaId, $workspaceId);
        $jumlah = str_replace(',', '.', (string) ($data['kuantitas'] ?? ''));
        $harga = str_replace(',', '.', (string) ($data['harga_estimasi'] ?? ''));
        if (!is_numeric($jumlah) || (float) $jumlah < 0 || floor((float) $jumlah) !== (float) $jumlah
            || !is_numeric($harga) || (float) $harga < 0) {
            throw new RuntimeException('Jumlah harus bilangan bulat nol atau lebih, dan harga harus berupa angka nol atau lebih.');
        }
        $nilaiJumlah = (int) $jumlah;
        $nilaiHarga = round((float) $harga, 2);
        $this->db->table('home_belanja_item')->where('id', $id)->update([
            'kuantitas' => $nilaiJumlah, 'harga_estimasi' => $nilaiHarga,
            'diperbarui_pada' => date('Y-m-d H:i:s'),
        ]);
        return ['kuantitas' => $nilaiJumlah, 'harga_estimasi' => $nilaiHarga];
    }

    public function simpanProduk(array $data, string $periode, int $penggunaId, int $workspaceId): int
    {
        $id = (int) ($data['id'] ?? 0);
        $nama = trim(strip_tags((string) ($data['nama'] ?? '')));
        $satuan = trim(strip_tags((string) ($data['satuan'] ?? '')));
        $jumlah = str_replace(',', '.', (string) ($data['kuantitas_default'] ?? ''));
        $harga = str_replace(',', '.', (string) ($data['harga_default'] ?? ''));
        if ($nama === '' || mb_strlen($nama) > 100 || $satuan === '' || mb_strlen($satuan) > 30
            || !is_numeric($jumlah) || (float) $jumlah < 0 || floor((float) $jumlah) !== (float) $jumlah
            || !is_numeric($harga) || (float) $harga < 0) {
            throw new RuntimeException('Nama, satuan, kebutuhan default bilangan bulat, dan harga default harus diisi dengan benar.');
        }
        $waktu = date('Y-m-d H:i:s');
        $baris = [
            'nama' => $nama, 'satuan' => $satuan,
            'kuantitas_default' => (int) $jumlah,
            'harga_default' => round((float) $harga, 2), 'diperbarui_pada' => $waktu,
        ];

        if ($id > 0) {
            $produk = $this->db->table('home_belanja_produk')
                ->where(['id' => $id, 'pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId])
                ->get()->getRowArray();
            if (!$produk) throw new RuntimeException('Produk master tidak ditemukan.');
            $this->db->table('home_belanja_produk')->where('id', $id)->update($baris);
            $periodeId = $this->pastikanPeriode($periode, $penggunaId, $workspaceId);
            $this->db->table('home_belanja_item')
                ->where(['periode_id' => $periodeId, 'produk_id' => $id, 'pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId])
                ->update([
                    'nama_produk' => $nama, 'kuantitas_default' => $baris['kuantitas_default'],
                    'satuan' => $satuan, 'harga_estimasi' => $baris['harga_default'], 'diperbarui_pada' => $waktu,
                ]);
            return $id;
        }

        $maks = $this->db->table('home_belanja_produk')
            ->selectMax('urutan', 'maks')->where(['pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId])
            ->get()->getRowArray();
        $baris += [
            'pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId,
            'status_aktif' => 1, 'urutan' => ((int) ($maks['maks'] ?? 0)) + 1, 'dibuat_pada' => $waktu,
        ];
        $this->db->table('home_belanja_produk')->insert($baris);
        $produkId = (int) $this->db->insertID();
        $periodeId = $this->pastikanPeriode($periode, $penggunaId, $workspaceId);
        $this->db->table('home_belanja_item')->insert([
            'pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId,
            'periode_id' => $periodeId, 'produk_id' => $produkId, 'nama_produk' => $nama,
            'kuantitas_default' => $baris['kuantitas_default'], 'kuantitas' => $baris['kuantitas_default'],
            'satuan' => $satuan, 'harga_estimasi' => $baris['harga_default'],
            'sudah_dibeli' => 0, 'urutan' => $baris['urutan'],
            'dibuat_pada' => $waktu, 'diperbarui_pada' => $waktu,
        ]);
        return $produkId;
    }

    public function nonaktifkanProduk(int $id, string $periode, int $penggunaId, int $workspaceId): void
    {
        $produk = $this->db->table('home_belanja_produk')
            ->where(['id' => $id, 'pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId])
            ->get()->getRowArray();
        if (!$produk) throw new RuntimeException('Produk master tidak ditemukan.');
        $this->db->table('home_belanja_produk')->where('id', $id)->update([
            'status_aktif' => 0, 'diperbarui_pada' => date('Y-m-d H:i:s'),
        ]);
        $periodeId = $this->pastikanPeriode($periode, $penggunaId, $workspaceId);
        // Item periode aktif dihapus; periode terdahulu tetap utuh.
        $this->db->table('home_belanja_item')->where([
            'periode_id' => $periodeId, 'produk_id' => $id,
            'pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId,
        ])->delete();
    }

    public function urutkan(array $ids, string $periode, int $penggunaId, int $workspaceId): void
    {
        if (count($ids) > 300) throw new RuntimeException('Jumlah item terlalu banyak untuk diurutkan.');
        $periodeId = $this->pastikanPeriode($periode, $penggunaId, $workspaceId);
        $jumlah = $this->db->table('home_belanja_item')->where([
            'periode_id' => $periodeId, 'pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId,
        ])->countAllResults();
        if (count($ids) !== $jumlah) throw new RuntimeException('Daftar produk berubah. Muat ulang sebelum mengurutkan.');
        $this->db->transBegin();
        try {
            foreach (array_values($ids) as $i => $id) {
                $this->db->table('home_belanja_item')->where([
                    'id' => (int) $id, 'periode_id' => $periodeId,
                    'pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId,
                ])->update(['urutan' => $i + 1, 'diperbarui_pada' => date('Y-m-d H:i:s')]);
            }
            if ($this->db->transStatus() === false) throw new RuntimeException('Urutan item gagal disimpan.');
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }
}
