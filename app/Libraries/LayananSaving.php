<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;
use Throwable;

class LayananSaving
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    public function ringkasan(int $workspaceId, int $tahun, bool $sertakanTransaksi = true): array
    {
        if ($workspaceId < 1 || $tahun < 2000 || $tahun > 2200) {
            throw new RuntimeException('Workspace atau tahun tidak valid.');
        }

        $periode = $this->db->table('saving_periode')
            ->where('workspace_id', $workspaceId)->where('tahun', $tahun)->get()->getRowArray();

        if (!$periode) {
            $this->db->transStart();
            $sekarang = date('Y-m-d H:i:s');
            $sebelumnya = $this->db->table('saving_periode')
                ->where('workspace_id', $workspaceId)->where('tahun', $tahun - 1)->where('status', 'DITUTUP')
                ->get()->getRowArray();
            if ($tahun !== (int) date('Y') && !$sebelumnya) {
                throw new RuntimeException('Periode tahun baru hanya dapat dibuka setelah tahun sebelumnya ditutup. Arsip yang belum tersedia tidak dapat dibuat otomatis.');
            }
            $periodeId = $this->db->table('saving_periode')->insert([
                'workspace_id' => $workspaceId, 'tahun' => $tahun, 'status' => 'TERBUKA',
                'periode_sebelumnya_id' => $sebelumnya['id'] ?? null,
                'dibuat_oleh' => (int) session()->get('pengguna_id'), 'dibuat_pada' => $sekarang,
            ], true);
            if ($sebelumnya) {
                $kategoriLama = $this->db->table('saving_kategori')->where('periode_id', $sebelumnya['id'])->orderBy('urutan')->get()->getResultArray();
                foreach ($kategoriLama as $kategori) {
                    $this->db->table('saving_kategori')->insert([
                        'periode_id' => $periodeId, 'nama_kategori' => $kategori['nama_kategori'],
                        'saldo_awal' => 0, 'tanggal_saldo_awal' => $tahun . '-01-01',
                        'status_aktif' => $kategori['status_aktif'], 'urutan' => $kategori['urutan'],
                        'dibuat_oleh' => (int) session()->get('pengguna_id'), 'dibuat_pada' => $sekarang,
                    ]);
                }
            }
            $this->db->transComplete();
            if (!$this->db->transStatus()) throw new RuntimeException('Periode Saving gagal dibuat.');
            $periode = $this->db->table('saving_periode')->where('id', $periodeId)->get()->getRowArray();
        }

        $kategori = $this->db->table('saving_kategori')->where('periode_id', $periode['id'])->orderBy('urutan')->orderBy('id')->get()->getResultArray();
        foreach ($kategori as &$item) {
            $item['transaksi'] = $sertakanTransaksi ? $this->transaksiKategori((int) $item['id']) : [];
            $item['saldo_akhir_hitung'] = (float) $item['saldo_awal'] + $this->totalBersihKategori((int) $item['id']);
            $item['saldo_sebelumnya'] = $this->saldoKategoriSebelumnya($periode, $item['nama_kategori']);
        }
        unset($item);

        return ['periode' => $periode, 'kategori' => $kategori, 'saldo_gabungan' => array_sum(array_column($kategori, 'saldo_akhir_hitung'))];
    }

    private function transaksiKategori(int $kategoriId): array
    {
        $kategori = $this->db->table('saving_kategori')->where('id', $kategoriId)->get()->getRowArray();
        if (!$kategori) return [];
        $rows = $this->db->table('saving_transaksi')->where('kategori_id', $kategoriId)
            ->orderBy('tanggal')->orderBy('urutan')->orderBy('id')->get()->getResultArray();
        $saldo = (float) $kategori['saldo_awal'];
        foreach ($rows as &$row) {
            $saldo += (float) $row['masuk'] - (float) $row['keluar'];
            $row['saldo'] = $saldo;
        }
        unset($row);
        return $rows;
    }

    private function totalBersihKategori(int $kategoriId): float
    {
        $row = $this->db->table('saving_transaksi')->select('COALESCE(SUM(masuk - keluar), 0) AS total', false)
            ->where('kategori_id', $kategoriId)->get()->getRowArray();
        return (float) ($row['total'] ?? 0);
    }

    public function halamanTransaksi(int $kategoriId, int $halaman = 1, int $perHalaman = 25, string $cari = '', string $dari = '', string $sampai = '', ?int $workspaceId = null): array
    {
        $queryKategori = $this->db->table('saving_kategori k')->select('k.*')
            ->join('saving_periode p', 'p.id = k.periode_id')->where('k.id', $kategoriId);
        if ($workspaceId !== null) $queryKategori->where('p.workspace_id', $workspaceId);
        $kategori = $queryKategori->get()->getRowArray();
        if (!$kategori) throw new RuntimeException('Kategori Saving tidak ditemukan.');
        $halaman = max(1, $halaman);
        $perHalaman = in_array($perHalaman, [25, 50, 100], true) ? $perHalaman : 25;
        $cari = trim($cari);
        $buatQuery = function () use ($kategoriId, $cari, $dari, $sampai) {
            $q = $this->db->table('saving_transaksi')->where('kategori_id', $kategoriId);
            if ($cari !== '') $q->like('item', $cari);
            if ($dari !== '') $q->where('tanggal >=', $dari);
            if ($sampai !== '') $q->where('tanggal <=', $sampai);
            return $q;
        };
        $total = (int) $buatQuery()->countAllResults();
        $maksHalaman = max(1, (int) ceil($total / $perHalaman));
        $halaman = min($halaman, $maksHalaman);
        $baris = $buatQuery()->orderBy('tanggal', 'ASC')->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')
            ->limit($perHalaman, ($halaman - 1) * $perHalaman)->get()->getResultArray();
        foreach ($baris as &$item) {
            $saldoRow = $this->db->table('saving_transaksi')->select('COALESCE(SUM(masuk - keluar), 0) AS total', false)
                ->where('kategori_id', $kategoriId)
                ->groupStart()->where('tanggal <', $item['tanggal'])
                ->orGroupStart()->where('tanggal', $item['tanggal'])
                ->groupStart()->where('urutan <', $item['urutan'])
                ->orGroupStart()->where('urutan', $item['urutan'])->where('id <=', $item['id'])->groupEnd()
                ->groupEnd()->groupEnd()->groupEnd()->get()->getRowArray();
            $item['saldo'] = (float) $kategori['saldo_awal'] + (float) ($saldoRow['total'] ?? 0);
        }
        unset($item);
        return ['transaksi'=>$baris,'halaman'=>$halaman,'per_halaman'=>$perHalaman,'total_data'=>$total,
            'total_halaman'=>$maksHalaman,'saldo_awal'=>(float)$kategori['saldo_awal'],
            'saldo_akhir'=>(float)$kategori['saldo_awal']+$this->totalBersihKategori($kategoriId)];
    }

    private function saldoKategoriSebelumnya(array $periode, string $nama): float
    {
        if (empty($periode['periode_sebelumnya_id'])) return 0;
        $kategori = $this->db->table('saving_kategori')->where('periode_id', $periode['periode_sebelumnya_id'])
            ->where('nama_kategori', $nama)->get()->getRowArray();
        if (!$kategori) return 0;
        return (float) ($kategori['saldo_akhir'] ?? $kategori['saldo_awal']);
    }

    private function kategoriAktif(int $kategoriId, int $workspaceId): array
    {
        $row = $this->db->table('saving_kategori k')->select('k.*, p.status AS status_periode, p.workspace_id, p.tahun')
            ->join('saving_periode p', 'p.id = k.periode_id')
            ->where('k.id', $kategoriId)->where('p.workspace_id', $workspaceId)->get()->getRowArray();
        if (!$row) throw new RuntimeException('Kategori Saving tidak ditemukan.');
        if ($row['status_periode'] !== 'TERBUKA') throw new RuntimeException('Periode sudah ditutup dan hanya dapat dilihat melalui arsip.');
        return $row;
    }

    public function simpanKategori(array $data, int $workspaceId, int $penggunaId): int
    {
        $periode = $this->db->table('saving_periode')->where('workspace_id', $workspaceId)
            ->where('tahun', (int) ($data['tahun'] ?? date('Y')))->where('status', 'TERBUKA')->get()->getRowArray();
        if (!$periode) throw new RuntimeException('Periode aktif tidak ditemukan.');
        $nama = trim((string) ($data['nama_kategori'] ?? ''));
        $saldo = (float) ($data['saldo_awal'] ?? 0);
        $tanggal = (string) ($data['tanggal_saldo_awal'] ?? '');
        if ($nama === '' || mb_strlen($nama) > 100) throw new RuntimeException('Nama kategori wajib diisi maksimal 100 karakter.');
        if ($saldo < 0 || !is_finite($saldo)) throw new RuntimeException('Saldo awal tidak valid.');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || substr($tanggal, 0, 4) !== (string) $periode['tahun']) throw new RuntimeException('Tanggal saldo awal harus berada pada tahun periode.');
        $this->db->table('saving_kategori')->insert([
            'periode_id' => $periode['id'], 'nama_kategori' => $nama, 'saldo_awal' => $saldo,
            'tanggal_saldo_awal' => $tanggal, 'dibuat_oleh' => $penggunaId,
            'dibuat_pada' => date('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insertID();
    }

    public function ubahSaldoAwal(int $kategoriId, array $data, int $workspaceId): void
    {
        $kategori = $this->kategoriAktif($kategoriId, $workspaceId);
        $saldo = filter_var($data['saldo_awal'] ?? null, FILTER_VALIDATE_FLOAT);
        $tanggal = (string) ($data['tanggal_saldo_awal'] ?? '');
        if ($saldo === false || $saldo < 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || substr($tanggal, 0, 4) !== (string) $kategori['tahun']) {
            throw new RuntimeException('Saldo awal atau tanggal tidak valid.');
        }
        $this->db->table('saving_kategori')->where('id', $kategoriId)->update([
            'saldo_awal' => $saldo, 'tanggal_saldo_awal' => $tanggal, 'diperbarui_pada' => date('Y-m-d H:i:s'),
        ]);
    }

    public function simpanTransaksi(array $data, int $workspaceId, int $penggunaId): int
    {
        $kategoriId = (int) ($data['kategori_id'] ?? 0);
        $kategori = $this->kategoriAktif($kategoriId, $workspaceId);
        $id = (int) ($data['id'] ?? 0);
        $tanggal = (string) ($data['tanggal'] ?? '');
        $item = trim((string) ($data['item'] ?? ''));
        $masuk = (float) ($data['masuk'] ?? 0);
        $keluar = (float) ($data['keluar'] ?? 0);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || substr($tanggal, 0, 4) !== (string) $kategori['tahun']) throw new RuntimeException('Tanggal transaksi harus berada pada tahun periode.');
        if ($tanggal < $kategori['tanggal_saldo_awal']) throw new RuntimeException('Tanggal transaksi tidak boleh sebelum tanggal saldo awal.');
        if ($item === '' || mb_strlen($item) > 255) throw new RuntimeException('Item wajib diisi maksimal 255 karakter.');
        if ($masuk < 0 || $keluar < 0 || ($masuk == 0 && $keluar == 0) || !is_finite($masuk) || !is_finite($keluar)) throw new RuntimeException('Isi minimal salah satu nominal Masuk atau Keluar dengan nilai lebih dari nol. Nominal keduanya boleh diisi bersamaan.');
        $waktu = date('Y-m-d H:i:s');
        $this->db->transStart();
        if ($id) {
            $lama = $this->db->table('saving_transaksi')->where('id', $id)->where('kategori_id', $kategoriId)->get()->getRowArray();
            if (!$lama) throw new RuntimeException('Transaksi tidak ditemukan pada kategori ini.');
            $this->db->table('saving_transaksi')->where('id', $id)->update([
                'tanggal' => $tanggal, 'item' => $item, 'masuk' => $masuk, 'keluar' => $keluar,
                'diperbarui_oleh' => $penggunaId, 'diperbarui_pada' => $waktu,
            ]);
        } else {
            $maks = $this->db->table('saving_transaksi')->selectMax('urutan')->where('kategori_id', $kategoriId)->get()->getRowArray();
            $this->db->table('saving_transaksi')->insert([
                'kategori_id' => $kategoriId, 'tanggal' => $tanggal, 'urutan' => ((int) ($maks['urutan'] ?? 0)) + 1,
                'item' => $item, 'masuk' => $masuk, 'keluar' => $keluar, 'dibuat_oleh' => $penggunaId, 'dibuat_pada' => $waktu,
            ]);
            $id = (int) $this->db->insertID();
        }
        $this->db->transComplete();
        if (!$this->db->transStatus()) throw new RuntimeException('Transaksi Saving gagal disimpan.');
        return $id;
    }

    /**
     * Menghapus kategori hanya jika belum memiliki transaksi.
     */
    public function hapusKategori(int $kategoriId, int $workspaceId): void
    {
        $kategori = $this->kategoriAktif($kategoriId, $workspaceId);
        $jumlah = $this->db->table('saving_transaksi')->where('kategori_id', $kategoriId)->countAllResults();
        if ($jumlah > 0) {
            throw new RuntimeException('Kategori tidak dapat dihapus karena sudah memiliki transaksi. Hapus atau selesaikan transaksi terlebih dahulu.');
        }
        $this->db->transStart();
        $this->db->table('saving_kategori')->where('id', $kategoriId)->delete();
        $this->db->transComplete();
        if (!$this->db->transStatus()) {
            throw new RuntimeException('Kategori gagal dihapus.');
        }
    }

    public function hapusTransaksi(int $id, int $kategoriId, int $workspaceId): void
    {
        $this->kategoriAktif($kategoriId, $workspaceId);
        $this->db->table('saving_transaksi')->where('id', $id)->where('kategori_id', $kategoriId)->delete();
        if ($this->db->affectedRows() < 1) throw new RuntimeException('Transaksi tidak ditemukan.');
    }

    /** Membuka kembali periode yang ditutup dengan pemeriksaan periode lanjutan. */
    public function bukaBuku(int $periodeId, int $workspaceId): void
    {
        $periode = $this->db->table('saving_periode')->where('id', $periodeId)
            ->where('workspace_id', $workspaceId)->get()->getRowArray();
        if (!$periode || $periode['status'] !== 'DITUTUP') throw new RuntimeException('Periode tidak ditemukan atau masih berstatus terbuka.');
        $lanjutan = $this->db->table('saving_periode')->where('workspace_id', $workspaceId)
            ->where('tahun >', (int) $periode['tahun'])->orderBy('tahun', 'ASC')->get()->getRowArray();
        if ($lanjutan) {
            $jumlah = $this->db->table('saving_transaksi t')->join('saving_kategori k', 'k.id = t.kategori_id')
                ->where('k.periode_id', $lanjutan['id'])->countAllResults();
            if ($jumlah > 0) throw new RuntimeException('Periode tidak dapat dibuka kembali karena periode ' . $lanjutan['tahun'] . ' sudah memiliki transaksi.');
            throw new RuntimeException('Periode tidak dapat dibuka kembali karena periode lanjutan ' . $lanjutan['tahun'] . ' sudah dibuat. Hubungi administrator untuk pemeriksaan periode lanjutan.');
        }
        $this->db->transStart();
        $this->db->table('saving_tutup_buku_detail')->where('periode_id', $periodeId)->delete();
        $this->db->table('saving_periode')->where('id', $periodeId)->update([
            'status' => 'TERBUKA', 'ditutup_oleh' => null, 'ditutup_pada' => null,
            'diperbarui_pada' => date('Y-m-d H:i:s'),
        ]);
        $this->db->transComplete();
        if (!$this->db->transStatus()) throw new RuntimeException('Buka buku gagal. Tidak ada perubahan yang disimpan.');
    }

    public function tutupBuku(int $periodeId, int $workspaceId, int $penggunaId): void
    {
        if ($periodeId < 1 || $workspaceId < 1 || $penggunaId < 1) {
            throw new RuntimeException('Data periode atau pengguna tidak valid.');
        }

        // Kunci baris periode agar dua permintaan tutup buku tidak berjalan bersamaan.
        $this->db->transBegin();

        try {
            $periode = $this->db->query(
                'SELECT * FROM saving_periode WHERE id = ? AND workspace_id = ? FOR UPDATE',
                [$periodeId, $workspaceId]
            )->getRowArray();

            if (!$periode || $periode['status'] !== 'TERBUKA') {
                throw new RuntimeException('Periode tidak ditemukan atau sudah ditutup.');
            }

            $kategori = $this->db->table('saving_kategori')
                ->where('periode_id', $periodeId)
                ->orderBy('id', 'ASC')
                ->get()->getResultArray();

            if (!$kategori) {
                throw new RuntimeException('Tambahkan minimal satu kategori sebelum tutup buku.');
            }

            $total = 0.0;
            $waktu = date('Y-m-d H:i:s');

            foreach ($kategori as $item) {
                $rows = $this->transaksiKategori((int) $item['id']);
                $saldo = $rows
                    ? (float) $rows[count($rows) - 1]['saldo']
                    : (float) $item['saldo_awal'];

                $total += $saldo;

                $this->db->table('saving_kategori')
                    ->where('id', $item['id'])
                    ->update(['saldo_akhir' => $saldo, 'diperbarui_pada' => $waktu]);

                $this->db->table('saving_tutup_buku_detail')->insert([
                    'periode_id' => $periodeId,
                    'kategori_id' => $item['id'],
                    'saldo_akhir' => $saldo,
                    'jumlah_transaksi' => count($rows),
                ]);

                if ($this->db->affectedRows() < 0) {
                    throw new RuntimeException('Rincian tutup buku gagal disimpan.');
                }
            }

            $this->db->table('saving_periode')->where('id', $periodeId)->update([
                'status' => 'DITUTUP',
                'ditutup_oleh' => $penggunaId,
                'ditutup_pada' => $waktu,
                'saldo_gabungan_akhir' => $total,
                'diperbarui_pada' => $waktu,
            ]);

            if (!$this->db->transStatus()) {
                throw new RuntimeException('Tutup buku gagal disimpan.');
            }

            $this->db->transCommit();

            if (!$this->db->transStatus()) {
                throw new RuntimeException('Tutup buku gagal diselesaikan.');
            }
        } catch (Throwable $e) {
            $this->db->transRollback();

            if ($e instanceof RuntimeException) {
                throw $e;
            }

            throw new RuntimeException('Tutup buku gagal diproses. Tidak ada perubahan yang disimpan.', 0, $e);
        }
    }
}
