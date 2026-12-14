<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;
use RuntimeException;

class LayananTransaksiKeuanganHome
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    private function periodeValid(string $periode): bool
    {
        return (bool) preg_match('/^\\d{4}-(0[1-9]|1[0-2])$/', $periode);
    }

    private function periodeDitutup(int $penggunaId, int $workspaceId, string $tanggal): bool
    {
        $periode = substr($tanggal, 0, 7);
        return $this->db->table('home_keuangan_penutupan_buku')
            ->where('pengguna_id', $penggunaId)
            ->where('workspace_id', $workspaceId)
            ->where('periode', $periode)
            ->where('dibuka_pada', null)
            ->countAllResults() > 0;
    }

    public function dataForm(int $penggunaId, int $workspaceId, string $jenis = 'pengeluaran'): array
    {
        if (!in_array($jenis, ['pemasukan', 'pengeluaran'], true)) {
            $jenis = 'pengeluaran';
        }

        return [
            'kategori' => $this->db->table('home_keuangan_kategori')
                ->where(['pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId, 'jenis' => $jenis, 'status_aktif' => 1])
                ->orderBy('urutan')->orderBy('nama')->get()->getResultArray(),
            'subkategori' => $this->db->table('home_keuangan_subkategori')
                ->where(['pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId, 'status_aktif' => 1])
                ->orderBy('urutan')->orderBy('nama')->get()->getResultArray(),
        ];
    }

    public function daftar(int $penggunaId, int $workspaceId, string $periode = ''): array
    {
        $builder = $this->db->table('home_keuangan_transaksi t')
            ->select("t.id, t.jenis, t.tanggal_transaksi, t.deskripsi, t.total_jumlah, t.catatan, t.sumber,
                t.bukti_path, t.bukti_nama_asli,
                COUNT(DISTINCT r.id) AS jumlah_item,
                GROUP_CONCAT(DISTINCT COALESCE(NULLIF(r.snapshot_nama_kategori, ''), k.nama)
                    ORDER BY COALESCE(NULLIF(r.snapshot_nama_kategori, ''), k.nama) SEPARATOR '|||') AS nama_kategori,
                GROUP_CONCAT(DISTINCT COALESCE(NULLIF(r.snapshot_nama_subkategori, ''), s.nama)
                    ORDER BY COALESCE(NULLIF(r.snapshot_nama_subkategori, ''), s.nama) SEPARATOR '|||') AS nama_subkategori", false)
            ->join('home_keuangan_rincian_transaksi r', 'r.transaksi_id = t.id', 'left')
            ->join('home_keuangan_kategori k', 'k.id = r.kategori_id', 'left')
            ->join('home_keuangan_subkategori s', 's.id = r.subkategori_id', 'left')
            ->where('t.pengguna_id', $penggunaId)
            ->where('t.workspace_id', $workspaceId)
            ->groupBy('t.id')
            ->orderBy('t.tanggal_transaksi', 'DESC')
            ->orderBy('t.id', 'DESC');

        if ($periode !== '') {
            if (!$this->periodeValid($periode)) {
                throw new InvalidArgumentException('Periode transaksi tidak valid.');
            }
            $builder->where('t.tanggal_transaksi >=', $periode . '-01')
                ->where('t.tanggal_transaksi <', date('Y-m-d', strtotime($periode . '-01 +1 month')));
        }

        return $builder->get()->getResultArray();
    }

    public function detail(int $penggunaId, int $workspaceId, int $id): ?array
    {
        $transaksi = $this->db->table('home_keuangan_transaksi')
            ->where(['id' => $id, 'pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId])
            ->get()->getRowArray();

        if (!$transaksi) {
            return null;
        }

        $transaksi['rincian'] = $this->db->table('home_keuangan_rincian_transaksi r')
            ->select('r.*, k.nama AS kategori_sekarang, s.nama AS subkategori_sekarang')
            ->join('home_keuangan_kategori k', 'k.id = r.kategori_id', 'left')
            ->join('home_keuangan_subkategori s', 's.id = r.subkategori_id', 'left')
            ->where(['r.transaksi_id' => $id, 'r.pengguna_id' => $penggunaId, 'r.workspace_id' => $workspaceId])
            ->orderBy('r.id')->get()->getResultArray();

        return $transaksi;
    }

    public function simpan(int $penggunaId, int $workspaceId, int $dibuatOleh, array $input, ?int $id = null, array $bukti = []): int
    {
        $jenis = (string) ($input['jenis'] ?? (($input['type'] ?? '') === 'income' ? 'pemasukan' : (($input['type'] ?? '') === 'expense' ? 'pengeluaran' : '')));
        $tanggal = (string) ($input['tanggal_transaksi'] ?? $input['transaction_date'] ?? '');
        $deskripsi = trim((string) ($input['deskripsi'] ?? $input['description'] ?? ''));
        $catatan = trim((string) ($input['catatan'] ?? $input['notes'] ?? ''));
        $rincian = $input['rincian'] ?? $input['items'] ?? [];

        if (!in_array($jenis, ['pemasukan', 'pengeluaran'], true)
            || !preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $tanggal)
            || !is_array($rincian) || count($rincian) < 1 || count($rincian) > 100) {
            throw new InvalidArgumentException('Lengkapi jenis, tanggal, dan minimal satu rincian transaksi.');
        }

        $tanggalObj = \DateTime::createFromFormat('!Y-m-d', $tanggal);
        if (!$tanggalObj || $tanggalObj->format('Y-m-d') !== $tanggal) {
            throw new InvalidArgumentException('Tanggal transaksi tidak valid.');
        }

        $lama = null;
        if ($id !== null) {
            $lama = $this->db->table('home_keuangan_transaksi')
                ->where(['id' => $id, 'pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId])
                ->get()->getRowArray();
            if (!$lama) {
                throw new RuntimeException('Transaksi tidak ditemukan.');
            }
            if ($lama['sumber'] !== 'manual') {
                throw new RuntimeException('Transaksi berkala dikelola melalui menu transaksi berkala.');
            }
            if ($this->periodeDitutup($penggunaId, $workspaceId, $lama['tanggal_transaksi'])) {
                throw new RuntimeException('Periode transaksi lama sudah ditutup. Buka kembali periode sebelum mengubah transaksi.');
            }
        }

        if ($this->periodeDitutup($penggunaId, $workspaceId, $tanggal)) {
            throw new RuntimeException('Periode transaksi sudah ditutup. Buka kembali periode sebelum menyimpan transaksi.');
        }

        $rincianBersih = [];
        $total = 0.0;
        foreach ($rincian as $baris) {
            if (!is_array($baris)) {
                throw new InvalidArgumentException('Format rincian transaksi tidak valid.');
            }

            $namaItem = trim((string) ($baris['nama_item'] ?? $baris['item_name'] ?? ''));
            $kategoriId = (int) ($baris['kategori_id'] ?? $baris['category_id'] ?? 0);
            $subkategoriId = (int) ($baris['subkategori_id'] ?? $baris['subcategory_id'] ?? 0);
            $jumlahRaw = (string) ($baris['jumlah'] ?? $baris['amount'] ?? '');
            if ($namaItem === '' || mb_strlen($namaItem) > 180 || !is_numeric($jumlahRaw) || (float) $jumlahRaw <= 0) {
                throw new InvalidArgumentException('Setiap rincian wajib memiliki nama item dan nominal positif.');
            }

            $kategori = $this->db->table('home_keuangan_kategori')
                ->where(['id' => $kategoriId, 'pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId, 'jenis' => $jenis, 'status_aktif' => 1])
                ->get()->getRowArray();
            if (!$kategori) {
                throw new InvalidArgumentException('Kategori tidak aktif atau tidak sesuai dengan jenis transaksi.');
            }

            $subkategori = null;
            if ($subkategoriId > 0) {
                $subkategori = $this->db->table('home_keuangan_subkategori')
                    ->where(['id' => $subkategoriId, 'kategori_id' => $kategoriId, 'pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId, 'status_aktif' => 1])
                    ->get()->getRowArray();
                if (!$subkategori) {
                    throw new InvalidArgumentException('Subkategori tidak sesuai dengan kategori yang dipilih.');
                }
            }

            $nominal = round((float) $jumlahRaw, 0);
            $total += $nominal;
            $rincianBersih[] = [
                'pengguna_id' => $penggunaId,
                'workspace_id' => $workspaceId,
                'kategori_id' => $kategoriId,
                'subkategori_id' => $subkategoriId > 0 ? $subkategoriId : null,
                'snapshot_nama_kategori' => $kategori['nama'],
                'snapshot_nama_subkategori' => $subkategori['nama'] ?? null,
                'nama_item' => $namaItem,
                'jumlah' => number_format($nominal, 2, '.', ''),
                'catatan' => trim((string) ($baris['catatan'] ?? $baris['notes'] ?? '')) ?: null,
            ];
        }

        if ($total <= 0) {
            throw new InvalidArgumentException('Total transaksi harus lebih dari nol.');
        }
        if ($deskripsi === '') {
            $deskripsi = count($rincianBersih) === 1
                ? $rincianBersih[0]['nama_item']
                : ($jenis === 'pemasukan' ? 'Pemasukan' : 'Belanja');
        }
        if (mb_strlen($deskripsi) > 255) {
            throw new InvalidArgumentException('Deskripsi maksimal 255 karakter.');
        }

        $sekarang = date('Y-m-d H:i:s');
        $this->db->transBegin();

        try {
            $dataTransaksi = [
                'pengguna_id' => $penggunaId,
                'workspace_id' => $workspaceId,
                'jenis' => $jenis,
                'tanggal_transaksi' => $tanggal,
                'deskripsi' => $deskripsi,
                'total_jumlah' => number_format($total, 2, '.', ''),
                'catatan' => $catatan ?: null,
                'diperbarui_pada' => $sekarang,
            ] + $bukti;

            if ($id !== null) {
                $this->db->table('home_keuangan_transaksi')
                    ->where(['id' => $id, 'pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId])
                    ->update($dataTransaksi);
                $this->db->table('home_keuangan_rincian_transaksi')
                    ->where(['transaksi_id' => $id, 'pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId])
                    ->delete();
                $transaksiId = $id;
            } else {
                $dataTransaksi['sumber'] = 'manual';
                $dataTransaksi['dibuat_oleh'] = $dibuatOleh > 0 ? $dibuatOleh : null;
                $dataTransaksi['dibuat_pada'] = $sekarang;
                $this->db->table('home_keuangan_transaksi')->insert($dataTransaksi);
                $transaksiId = (int) $this->db->insertID();
            }

            foreach ($rincianBersih as $item) {
                $item['transaksi_id'] = $transaksiId;
                $item['dibuat_pada'] = $sekarang;
                $this->db->table('home_keuangan_rincian_transaksi')->insert($item);
            }

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Transaksi gagal disimpan ke basis data.');
            }
            $this->db->transCommit();
            return $transaksiId;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function hapus(int $penggunaId, int $workspaceId, int $id): void
    {
        $transaksi = $this->db->table('home_keuangan_transaksi')
            ->where(['id' => $id, 'pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId])
            ->get()->getRowArray();

        if (!$transaksi) {
            throw new RuntimeException('Transaksi tidak ditemukan.');
        }
        if ($transaksi['sumber'] !== 'manual') {
            throw new RuntimeException('Transaksi berkala tidak dapat dihapus dari daftar transaksi.');
        }
        if ($this->periodeDitutup($penggunaId, $workspaceId, $transaksi['tanggal_transaksi'])) {
            throw new RuntimeException('Periode sudah ditutup. Buka kembali sebelum menghapus transaksi.');
        }

        $this->db->transBegin();
        $this->db->table('home_keuangan_transaksi')
            ->where(['id' => $id, 'pengguna_id' => $penggunaId, 'workspace_id' => $workspaceId])
            ->delete();

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            throw new RuntimeException('Transaksi tidak dapat dihapus karena masih memiliki relasi data.');
        }
        $this->db->transCommit();
    }
}
