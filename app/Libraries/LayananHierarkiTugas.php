<?php

namespace App\Libraries;

use App\Models\ItemTugasModel;
use App\Models\PetugasModel;
use App\Models\TugasModel;
use RuntimeException;
use Throwable;

class LayananHierarkiTugas
{
    private const STATUS = ['BELUM_DIKERJAKAN', 'DALAM_PROSES', 'DITUNDA', 'SELESAI', 'DIBATALKAN'];

    public function pohon(int $tugasId, int $workspaceId): array
    {
        $this->pastikanTugas($tugasId, $workspaceId);
        $items = (new ItemTugasModel())->daftarPohon($tugasId);
        $indeks = [];
        foreach ($items as $item) {
            $item['anak'] = [];
            $indeks[(int) $item['id']] = $item;
        }
        $akar = [];
        foreach (array_keys($indeks) as $id) {
            $parent = (int) ($indeks[$id]['parent_id'] ?? 0);
            if ($parent > 0 && isset($indeks[$parent])) {
                $indeks[$parent]['anak'][] = &$indeks[$id];
            } else {
                $akar[] = &$indeks[$id];
            }
        }
        $hitung = function (array &$node) use (&$hitung): array {
            $daun = [];
            if (!empty($node['anak'])) {
                foreach ($node['anak'] as &$child) {
                    $hasil = $hitung($child);
                    $daun = array_merge($daun, $hasil);
                }
                unset($child);
                $aktif = array_values(array_filter($daun, static fn($x) => $x['status'] !== 'DIBATALKAN'));
                $node['persentase_progres'] = $aktif
                    ? number_format(array_sum(array_column($aktif, 'persentase_progres')) / count($aktif), 2, '.', '')
                    : '0.00';
                $node['status'] = !$aktif ? 'DIBATALKAN'
                    : (count(array_filter($aktif, static fn($x) => $x['status'] === 'SELESAI')) === count($aktif)
                        ? 'SELESAI' : ((float) $node['persentase_progres'] > 0 ? 'DALAM_PROSES' : 'BELUM_DIKERJAKAN'));
                return $daun;
            }
            return [['status' => $node['status'], 'persentase_progres' => (float) $node['persentase_progres']]];
        };
        foreach ($akar as &$node) $hitung($node);
        unset($node);
        return $akar;
    }

    public function tambah(array $data, int $workspaceId, int $penggunaId): int
    {
        $tugasId = (int) ($data['tugas_id'] ?? 0);
        $parentId = (int) ($data['parent_id'] ?? 0);
        $petugasId = (int) ($data['petugas_id'] ?? 0);
        $nama = trim((string) ($data['nama_item'] ?? ''));
        $this->pastikanTugas($tugasId, $workspaceId);
        if ($nama === '' || preg_match_all('/./us', $nama) > 200) {
            throw new RuntimeException('Nama item wajib diisi maksimal 200 karakter.');
        }
        if ($parentId > 0) {
            $parent = (new ItemTugasModel())->where('id', $parentId)->where('tugas_id', $tugasId)
                ->where('dihapus_pada', null)->first();
            if (!$parent) throw new RuntimeException('Item induk tidak ditemukan.');
        }
        if ($petugasId > 0) {
            $petugas = (new PetugasModel())->where('id', $petugasId)
                ->where('workspace_id', $workspaceId)->where('status_aktif', 1)->first();
            if (!$petugas) throw new RuntimeException('Petugas tidak aktif atau bukan bagian workspace ini.');
        }
        $db = db_connect();
        $urutan = (int) $db->table('item_tugas')->selectMax('urutan')
            ->where('tugas_id', $tugasId)->where('parent_id', $parentId ?: null)->get()->getRow('urutan');
        $id = (new ItemTugasModel())->insert([
            'tugas_id' => $tugasId, 'parent_id' => $parentId ?: null, 'petugas_id' => $petugasId ?: null,
            'nama_item' => $nama, 'tanggal_mulai' => $data['tanggal_mulai'] ?: null,
            'tenggat_waktu' => $data['tenggat_waktu'] ?: null, 'status' => 'BELUM_DIKERJAKAN',
            'persentase_progres' => '0.00', 'urutan' => $urutan + 1,
            'catatan_internal' => trim((string) ($data['catatan_internal'] ?? '')) ?: null,
            'dibuat_oleh' => $penggunaId, 'diubah_oleh' => $penggunaId,
            'dibuat_pada' => date('Y-m-d H:i:s'), 'diubah_pada' => date('Y-m-d H:i:s'),
        ], true);
        if (!$id) throw new RuntimeException('Item tugas gagal disimpan.');
        return (int) $id;
    }


    /**
     * Menandai item daun selesai. Item induk hanya selesai secara otomatis
     * setelah seluruh item daun turunannya selesai.
     */
    public function tandaiSelesai(int $id, int $workspaceId, int $penggunaId): void
    {
        $item = $this->ambilItem($id, $workspaceId);
        $anakAktif = (new ItemTugasModel())->where('parent_id', $id)
            ->where('dihapus_pada', null)->findAll();

        if ($anakAktif) {
            $pohon = $this->pohon((int) $item['tugas_id'], $workspaceId);
            $cari = function (array $nodes) use (&$cari, $id) {
                foreach ($nodes as $node) {
                    if ((int) $node['id'] === $id) return $node;
                    $hasil = $cari($node['anak'] ?? []);
                    if ($hasil !== null) return $hasil;
                }
                return null;
            };
            $node = $cari($pohon);
            $belum = [];
            $kumpulkan = function (array $nodes) use (&$kumpulkan, &$belum): void {
                foreach ($nodes as $child) {
                    if (!empty($child['anak'])) $kumpulkan($child['anak']);
                    elseif ($child['status'] !== 'SELESAI') $belum[] = $child['nama_item'];
                }
            };
            $kumpulkan($node['anak'] ?? []);
            if ($belum) {
                throw new RuntimeException('Belum dapat diselesaikan. Selesaikan seluruh rincian terlebih dahulu: ' . implode(', ', array_slice($belum, 0, 5)) . '.');
            }
            return;
        }

        if ($item['status'] === 'SELESAI' && (float) $item['persentase_progres'] === 100.0) return;

        $this->simpanPerubahanStatus($item, 'SELESAI', 100.0, 'Item ditandai selesai.', $penggunaId);
    }

    /**
     * Membuka kembali item daun. Item induk dihitung dari turunannya.
     */
    public function bukaKembali(int $id, int $workspaceId, int $penggunaId): void
    {
        $item = $this->ambilItem($id, $workspaceId);
        $adaAnak = (new ItemTugasModel())->where('parent_id', $id)
            ->where('dihapus_pada', null)->countAllResults() > 0;
        if ($adaAnak) {
            throw new RuntimeException('Item induk mengikuti progres turunannya. Buka kembali salah satu rincian yang sudah selesai.');
        }
        if ($item['status'] !== 'SELESAI') return;
        $this->simpanPerubahanStatus($item, 'BELUM_DIKERJAKAN', 0.0, 'Item dibuka kembali.', $penggunaId);
    }

    private function simpanPerubahanStatus(array $item, string $status, float $progres, string $catatan, int $penggunaId): void
    {
        $db = db_connect();
        $db->transBegin();
        try {
            (new ItemTugasModel())->update((int) $item['id'], [
                'status' => $status,
                'persentase_progres' => number_format($progres, 2, '.', ''),
                'diubah_oleh' => $penggunaId,
                'diubah_pada' => date('Y-m-d H:i:s'),
            ]);
            $db->table('riwayat_item_tugas')->insert([
                'item_tugas_id' => (int) $item['id'],
                'status_sebelumnya' => $item['status'],
                'status_baru' => $status,
                'progres_sebelumnya' => number_format((float) $item['persentase_progres'], 2, '.', ''),
                'progres_baru' => number_format($progres, 2, '.', ''),
                'catatan_perubahan' => $catatan,
                'diubah_oleh' => $penggunaId,
                'dibuat_pada' => date('Y-m-d H:i:s'),
            ]);
            if ($db->transStatus() === false) throw new RuntimeException('Perubahan status gagal disimpan.');
            $db->transCommit();
        } catch (Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    public function ubahProgres(int $id, string $status, ?float $persen, ?string $catatan, int $workspaceId, int $penggunaId): void
    {
        $status = strtoupper(trim($status));
        if (!in_array($status, self::STATUS, true)) throw new RuntimeException('Status tidak dikenal.');
        $item = $this->ambilItem($id, $workspaceId);
        $adaAnak = (new ItemTugasModel())->where('parent_id', $id)->where('dihapus_pada', null)->countAllResults() > 0;
        if ($adaAnak) throw new RuntimeException('Progres item induk dihitung otomatis dari rincian di bawahnya.');
        $lama = (float) $item['persentase_progres'];
        if (in_array($status, ['DITUNDA', 'DIBATALKAN'], true)) $baru = $lama;
        elseif ($status === 'BELUM_DIKERJAKAN') $baru = 0.0;
        elseif ($status === 'SELESAI') $baru = 100.0;
        else {
            if ($persen === null || $persen <= 0 || $persen >= 100) throw new RuntimeException('Progres Dalam Proses harus lebih dari 0 dan kurang dari 100 persen.');
            $baru = round($persen, 2);
        }
        $db = db_connect();
        $db->transBegin();
        try {
            (new ItemTugasModel())->update($id, [
                'status' => $status, 'persentase_progres' => number_format($baru, 2, '.', ''),
                'diubah_oleh' => $penggunaId, 'diubah_pada' => date('Y-m-d H:i:s'),
            ]);
            $db->table('riwayat_item_tugas')->insert([
                'item_tugas_id' => $id, 'status_sebelumnya' => $item['status'], 'status_baru' => $status,
                'progres_sebelumnya' => number_format($lama, 2, '.', ''), 'progres_baru' => number_format($baru, 2, '.', ''),
                'catatan_perubahan' => $catatan, 'diubah_oleh' => $penggunaId, 'dibuat_pada' => date('Y-m-d H:i:s'),
            ]);
            if ($db->transStatus() === false) throw new RuntimeException('Penyimpanan progres gagal.');
            $db->transCommit();
        } catch (Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }


    public function ubahItem(int $id, array $data, int $workspaceId, int $penggunaId): void
    {
        $item = $this->ambilItem($id, $workspaceId);
        $nama = trim((string) ($data['nama_item'] ?? ''));
        if ($nama === '' || preg_match_all('/./us', $nama) > 200) {
            throw new RuntimeException('Nama item wajib diisi maksimal 200 karakter.');
        }
        $petugasId = (int) ($data['petugas_id'] ?? 0);
        if ($petugasId > 0 && !(new PetugasModel())->where('id', $petugasId)
            ->where('workspace_id', $workspaceId)->where('status_aktif', 1)->first()) {
            throw new RuntimeException('Petugas tidak aktif atau bukan bagian workspace ini.');
        }
        $mulai = $data['tanggal_mulai'] ?: null;
        $tenggat = $data['tenggat_waktu'] ?: null;
        if ($mulai && $tenggat && $tenggat < $mulai) {
            throw new RuntimeException('Tenggat waktu tidak boleh sebelum tanggal mulai.');
        }
        if (!(new ItemTugasModel())->update($id, [
            'nama_item' => $nama, 'petugas_id' => $petugasId ?: null,
            'tanggal_mulai' => $mulai, 'tenggat_waktu' => $tenggat,
            'catatan_internal' => trim((string) ($data['catatan_internal'] ?? '')) ?: null,
            'diubah_oleh' => $penggunaId, 'diubah_pada' => date('Y-m-d H:i:s'),
        ])) throw new RuntimeException('Perubahan item gagal disimpan.');
    }

    public function hapusItem(int $id, int $workspaceId, int $penggunaId): void
    {
        $this->ambilItem($id, $workspaceId);
        $model = new ItemTugasModel();
        $semua = $model->where('dihapus_pada', null)->findAll();
        $anak = [];
        foreach ($semua as $baris) $anak[(int) ($baris['parent_id'] ?? 0)][] = (int) $baris['id'];
        $daftar = [];
        $kunjungi = function (int $itemId) use (&$kunjungi, &$daftar, $anak): void {
            if (isset($daftar[$itemId])) return;
            $daftar[$itemId] = true;
            foreach ($anak[$itemId] ?? [] as $child) $kunjungi($child);
        };
        $kunjungi($id);
        $db = db_connect();
        $db->transBegin();
        try {
            foreach (array_keys($daftar) as $itemId) {
                $model->update($itemId, [
                    'dihapus_pada' => date('Y-m-d H:i:s'),
                    'diubah_oleh' => $penggunaId, 'diubah_pada' => date('Y-m-d H:i:s'),
                ]);
            }
            if ($db->transStatus() === false) throw new RuntimeException('Penghapusan item gagal.');
            $db->transCommit();
        } catch (Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    public function urutkan(int $tugasId, int $parentId, array $ids, int $workspaceId): void
    {
        $this->pastikanTugas($tugasId, $workspaceId);
        $db = db_connect();
        $builder = $db->table('item_tugas')->select('id')->where('tugas_id', $tugasId)
            ->where('dihapus_pada', null);
        $parentId > 0 ? $builder->where('parent_id', $parentId) : $builder->where('parent_id', null);
        $siblingIds = array_map('intval', array_column($builder->get()->getResultArray(), 'id'));
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($siblingIds); $uji = $ids; sort($uji);
        if ($siblingIds !== $uji) throw new RuntimeException('Urutan tidak valid. Muat ulang daftar tugas.');
        $db->transBegin();
        try {
            foreach ($ids as $posisi => $id) $db->table('item_tugas')->where('id', $id)->update(['urutan' => $posisi + 1]);
            if ($db->transStatus() === false) throw new RuntimeException('Urutan tugas gagal disimpan.');
            $db->transCommit();
        } catch (Throwable $e) {
            $db->transRollback(); throw $e;
        }
    }

    public function ringkasan(int $tugasId, int $workspaceId): array
    {
        $this->pastikanTugas($tugasId, $workspaceId);
        $items = (new ItemTugasModel())->where('tugas_id', $tugasId)->where('dihapus_pada', null)->findAll();
        $parentIds = [];
        foreach ($items as $item) if ($item['parent_id'] !== null) $parentIds[(int) $item['parent_id']] = true;
        $daun = array_values(array_filter($items, static fn($x) => !isset($parentIds[(int) $x['id']]) && $x['status'] !== 'DIBATALKAN'));
        if (!$daun) return ['jumlah_item' => count($items), 'status' => $items ? 'DIBATALKAN' : 'BELUM_DIKERJAKAN', 'progres' => 0.0];
        $progres = round(array_sum(array_map(static fn($x) => (float)$x['persentase_progres'], $daun)) / count($daun), 2);
        $status = count(array_filter($daun, static fn($x) => $x['status'] === 'SELESAI')) === count($daun)
            ? 'SELESAI' : ($progres > 0 ? 'DALAM_PROSES' : 'BELUM_DIKERJAKAN');
        return ['jumlah_item' => count($items), 'jumlah_daun' => count($daun), 'status' => $status, 'progres' => $progres];
    }

    private function pastikanTugas(int $id, int $workspaceId): void
    {
        if (!(new TugasModel())->where('id', $id)->where('workspace_id', $workspaceId)->where('dihapus_pada', null)->first()) {
            throw new RuntimeException('Tugas tidak ditemukan pada workspace aktif.');
        }
    }

    private function ambilItem(int $id, int $workspaceId): array
    {
        $item = db_connect()->table('item_tugas i')->select('i.*')
            ->join('tugas t', 't.id = i.tugas_id')->where('i.id', $id)
            ->where('i.dihapus_pada', null)->where('t.workspace_id', $workspaceId)
            ->where('t.dihapus_pada', null)->get()->getRowArray();
        if (!$item) throw new RuntimeException('Item tugas tidak ditemukan.');
        return $item;
    }
}
