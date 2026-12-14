<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

class LayananKategoriKeuanganHome
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    public function daftar(int $penggunaId, int $workspaceId): array
    {
        $kategori = $this->db->table('home_keuangan_kategori')
            ->where('pengguna_id', $penggunaId)
            ->where('workspace_id', $workspaceId)
            ->orderBy('jenis', 'ASC')->orderBy('urutan', 'ASC')->orderBy('nama', 'ASC')
            ->get()->getResultArray();

        foreach ($kategori as &$item) {
            $item['subkategori'] = $this->db->table('home_keuangan_subkategori')
                ->where('pengguna_id', $penggunaId)
                ->where('workspace_id', $workspaceId)
                ->where('kategori_id', $item['id'])
                ->orderBy('urutan', 'ASC')->orderBy('nama', 'ASC')
                ->get()->getResultArray();
        }
        unset($item);

        return $kategori;
    }

    public function simpanKategori(array $data, int $penggunaId, int $workspaceId): int
    {
        $id = (int) ($data['id'] ?? 0);
        $nama = trim((string) ($data['nama'] ?? ''));
        $jenis = (string) ($data['jenis'] ?? '');
        if ($nama === '' || mb_strlen($nama) > 120) {
            throw new RuntimeException('Nama kategori wajib diisi dan maksimal 120 karakter.');
        }
        if (!in_array($jenis, ['pemasukan', 'pengeluaran'], true)) {
            throw new RuntimeException('Jenis kategori tidak valid.');
        }

        $baris = [
            'nama' => $nama,
            'jenis' => $jenis,
            'keterangan' => trim((string) ($data['keterangan'] ?? '')) ?: null,
            'diperbarui_pada' => date('Y-m-d H:i:s'),
        ];

        if ($id > 0) {
            $ada = $this->db->table('home_keuangan_kategori')
                ->where('id', $id)->where('pengguna_id', $penggunaId)->where('workspace_id', $workspaceId)
                ->get()->getRowArray();
            if (!$ada) throw new RuntimeException('Kategori tidak ditemukan.');

            if ($ada['jenis'] !== $jenis) {
                $terpakai = $this->db->table('home_keuangan_subkategori')
                    ->where('kategori_id', $id)->where('pengguna_id', $penggunaId)
                    ->where('workspace_id', $workspaceId)->countAllResults();
                if ($terpakai > 0) {
                    throw new RuntimeException('Jenis kategori tidak dapat diubah karena sudah memiliki subkategori. Buat kategori baru jika jenisnya berbeda.');
                }
            }

            $this->db->table('home_keuangan_kategori')->where('id', $id)->update($baris);
            return $id;
        }

        $baris += [
            'pengguna_id' => $penggunaId,
            'workspace_id' => $workspaceId,
            'status_aktif' => 1,
            'urutan' => (int) ($data['urutan'] ?? 0),
            'dibuat_pada' => date('Y-m-d H:i:s'),
        ];
        $this->db->table('home_keuangan_kategori')->insert($baris);
        return (int) $this->db->insertID();
    }

    public function simpanSubkategori(array $data, int $penggunaId, int $workspaceId): int
    {
        $id = (int) ($data['id'] ?? 0);
        $kategoriId = (int) ($data['kategori_id'] ?? 0);
        $nama = trim((string) ($data['nama'] ?? ''));
        if ($kategoriId < 1 || $nama === '' || mb_strlen($nama) > 120) {
            throw new RuntimeException('Kategori induk dan nama subkategori wajib diisi (maksimal 120 karakter).');
        }

        $induk = $this->db->table('home_keuangan_kategori')
            ->where('id', $kategoriId)->where('pengguna_id', $penggunaId)->where('workspace_id', $workspaceId)
            ->get()->getRowArray();
        if (!$induk) throw new RuntimeException('Kategori induk tidak ditemukan.');

        $baris = [
            'kategori_id' => $kategoriId,
            'nama' => $nama,
            'keterangan' => trim((string) ($data['keterangan'] ?? '')) ?: null,
            'diperbarui_pada' => date('Y-m-d H:i:s'),
        ];

        if ($id > 0) {
            $ada = $this->db->table('home_keuangan_subkategori')
                ->where('id', $id)->where('pengguna_id', $penggunaId)->where('workspace_id', $workspaceId)
                ->get()->getRowArray();
            if (!$ada) throw new RuntimeException('Subkategori tidak ditemukan.');
            $this->db->table('home_keuangan_subkategori')->where('id', $id)->update($baris);
            return $id;
        }

        $baris += [
            'pengguna_id' => $penggunaId,
            'workspace_id' => $workspaceId,
            'urutan' => (int) ($data['urutan'] ?? 0),
            'status_aktif' => 1,
            'dibuat_pada' => date('Y-m-d H:i:s'),
        ];
        $this->db->table('home_keuangan_subkategori')->insert($baris);
        return (int) $this->db->insertID();
    }

    public function ubahStatus(string $jenis, int $id, int $penggunaId, int $workspaceId, int $status): void
    {
        if (!in_array($jenis, ['kategori', 'subkategori'], true) || !in_array($status, [0, 1], true)) {
            throw new RuntimeException('Permintaan perubahan status tidak valid.');
        }
        $tabel = $jenis === 'kategori' ? 'home_keuangan_kategori' : 'home_keuangan_subkategori';
        $ada = $this->db->table($tabel)->where('id', $id)
            ->where('pengguna_id', $penggunaId)->where('workspace_id', $workspaceId)
            ->get()->getRowArray();
        if (!$ada) throw new RuntimeException(ucfirst($jenis) . ' tidak ditemukan.');

        if ($jenis === 'kategori' && $status === 0) {
            $aktif = $this->db->table('home_keuangan_subkategori')->where('kategori_id', $id)
                ->where('pengguna_id', $penggunaId)->where('workspace_id', $workspaceId)
                ->where('status_aktif', 1)->countAllResults();
            if ($aktif > 0) throw new RuntimeException('Nonaktifkan subkategori aktif terlebih dahulu.');
        }

        $this->db->table($tabel)->where('id', $id)->update([
            'status_aktif' => $status,
            'diperbarui_pada' => date('Y-m-d H:i:s'),
        ]);
    }
}
