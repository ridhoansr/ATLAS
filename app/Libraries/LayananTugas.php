<?php

namespace App\Libraries;

use App\Models\PetugasModel;
use App\Models\RincianTugasModel;
use App\Models\RiwayatProgresTugasModel;
use App\Models\TugasModel;
use RuntimeException;
use Throwable;

class LayananTugas
{
    private const STATUS = [
        'BELUM_DIKERJAKAN',
        'DALAM_PROSES',
        'DITUNDA',
        'SELESAI',
        'DIBATALKAN',
    ];

    /**
     * Memastikan tugas dan petugas berasal dari workspace OFFICE yang sama.
     */
    public function validasiPenugasan(int $tugasId, int $petugasId, int $workspaceId): bool
    {
        $db = db_connect();

        $tugas = $db->table('tugas')
            ->where('id', $tugasId)
            ->where('workspace_id', $workspaceId)
            ->where('dihapus_pada', null)
            ->countAllResults();

        $petugas = (new PetugasModel())
            ->where('id', $petugasId)
            ->where('workspace_id', $workspaceId)
            ->where('status_aktif', 1)
            ->countAllResults();

        return $tugas === 1 && $petugas === 1;
    }

    /**
     * Membuat rincian pekerjaan setelah validasi workspace dan petugas aktif.
     */
    public function buatRincian(array $data, int $workspaceId): int
    {
        $tugasId = (int) ($data['tugas_id'] ?? 0);
        $petugasId = (int) ($data['petugas_id'] ?? 0);
        $nama = trim((string) ($data['nama_pekerjaan'] ?? ''));

        if ($nama === '' || preg_match_all('/./us', $nama) > 200) {
            throw new RuntimeException('Nama pekerjaan wajib diisi maksimal 200 karakter.');
        }

        if (!$this->validasiPenugasan($tugasId, $petugasId, $workspaceId)) {
            throw new RuntimeException('Tugas atau petugas tidak valid untuk workspace aktif.');
        }

        $model = new RincianTugasModel();
        $id = $model->insert([
            'tugas_id' => $tugasId,
            'petugas_id' => $petugasId,
            'nama_pekerjaan' => $nama,
            'tanggal_mulai' => $data['tanggal_mulai'] ?? null,
            'tenggat_waktu' => $data['tenggat_waktu'] ?? null,
            'status' => 'BELUM_DIKERJAKAN',
            'persentase_progres' => '0.00',
            'catatan_internal' => $data['catatan_internal'] ?? null,
            'dibuat_pada' => date('Y-m-d H:i:s'),
            'diubah_pada' => date('Y-m-d H:i:s'),
        ], true);

        if (!$id) {
            throw new RuntimeException('Rincian pekerjaan gagal disimpan.');
        }

        return (int) $id;
    }

    /**
     * Mengubah progres dan mencatat histori dalam satu transaksi database.
     * Status DITUNDA dan DIBATALKAN mempertahankan persentase terakhir.
     */
    public function ubahProgres(
        int $rincianId,
        string $statusBaru,
        ?float $progresDiminta,
        ?string $catatan,
        int $penggunaId,
        int $workspaceId
    ): bool {
        $statusBaru = strtoupper(trim($statusBaru));

        if (!in_array($statusBaru, self::STATUS, true)) {
            throw new RuntimeException('Status pekerjaan tidak dikenal.');
        }

        $db = db_connect();
        $detail = $db->table('rincian_tugas rt')
            ->select('rt.*')
            ->join('tugas t', 't.id = rt.tugas_id')
            ->where('rt.id', $rincianId)
            ->where('rt.dihapus_pada', null)
            ->where('t.workspace_id', $workspaceId)
            ->where('t.dihapus_pada', null)
            ->get()->getRowArray();

        if (!$detail) {
            throw new RuntimeException('Rincian pekerjaan tidak ditemukan pada workspace aktif.');
        }

        $lama = (float) $detail['persentase_progres'];
        $statusLama = $detail['status'];

        if (in_array($statusBaru, ['DITUNDA', 'DIBATALKAN'], true)) {
            $progresBaru = $lama;
        } elseif ($statusBaru === 'BELUM_DIKERJAKAN') {
            $progresBaru = 0.0;
        } elseif ($statusBaru === 'SELESAI') {
            $progresBaru = 100.0;
        } else {
            if ($progresDiminta === null || $progresDiminta <= 0 || $progresDiminta >= 100) {
                throw new RuntimeException('Progres Dalam Proses harus lebih dari 0 dan kurang dari 100 persen.');
            }
            $progresBaru = round($progresDiminta, 2);
        }

        if ($progresBaru < 0 || $progresBaru > 100) {
            throw new RuntimeException('Progres harus berada di antara 0 sampai 100 persen.');
        }

        $db->transBegin();

        try {
            $berhasil = (new RincianTugasModel())->update($rincianId, [
                'status' => $statusBaru,
                'persentase_progres' => number_format($progresBaru, 2, '.', ''),
                'diubah_pada' => date('Y-m-d H:i:s'),
            ]);

            if (!$berhasil) {
                throw new RuntimeException('Perubahan progres gagal disimpan.');
            }

            $riwayatId = (new RiwayatProgresTugasModel())->insert([
                'rincian_tugas_id' => $rincianId,
                'status_sebelumnya' => $statusLama,
                'status_baru' => $statusBaru,
                'progres_sebelumnya' => number_format($lama, 2, '.', ''),
                'progres_baru' => number_format($progresBaru, 2, '.', ''),
                'catatan_perubahan' => $catatan,
                'diubah_oleh' => $penggunaId > 0 ? $penggunaId : null,
                'dibuat_pada' => date('Y-m-d H:i:s'),
            ], true);

            if (!$riwayatId) {
                throw new RuntimeException('Riwayat progres gagal dicatat.');
            }

            if ($db->transStatus() === false) {
                throw new RuntimeException('Transaksi perubahan progres gagal.');
            }

            $db->transCommit();
            return true;
        } catch (Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Menghitung progres tugas utama dengan rata-rata sederhana.
     * Rincian yang dibatalkan atau dihapus tidak masuk perhitungan.
     */
    public function hitungRingkasan(int $tugasId, int $workspaceId): array
    {
        $db = db_connect();

        $tugas = (new TugasModel())
            ->where('id', $tugasId)
            ->where('workspace_id', $workspaceId)
            ->where('dihapus_pada', null)
            ->first();

        if (!$tugas) {
            throw new RuntimeException('Tugas tidak ditemukan pada workspace aktif.');
        }

        $rincian = (new RincianTugasModel())
            ->where('tugas_id', $tugasId)
            ->where('dihapus_pada', null)
            ->findAll();

        $aktif = array_values(array_filter($rincian, static function (array $item): bool {
            return $item['status'] !== 'DIBATALKAN';
        }));

        if (count($rincian) > 0 && count($aktif) === 0) {
            return [
                'jumlah_rincian' => count($rincian),
                'jumlah_aktif' => 0,
                'jumlah_selesai' => 0,
                'jumlah_ditunda' => 0,
                'status' => 'DIBATALKAN',
                'progres' => 0.00,
            ];
        }

        if (count($aktif) === 0) {
            return [
                'jumlah_rincian' => 0,
                'jumlah_aktif' => 0,
                'jumlah_selesai' => 0,
                'jumlah_ditunda' => 0,
                'status' => 'BELUM_DIKERJAKAN',
                'progres' => 0.00,
            ];
        }

        $total = array_sum(array_map(
            static fn (array $item): float => (float) $item['persentase_progres'],
            $aktif
        ));

        $progres = round($total / count($aktif), 2);
        $jumlahSelesai = count(array_filter($aktif, static fn (array $item): bool => $item['status'] === 'SELESAI'));
        $jumlahDitunda = count(array_filter($aktif, static fn (array $item): bool => $item['status'] === 'DITUNDA'));

        if ($jumlahSelesai === count($aktif)) {
            $status = 'SELESAI';
        } elseif ($jumlahDitunda === count($aktif)) {
            $status = 'DITUNDA';
        } elseif ($progres > 0 || $jumlahSelesai > 0 || $jumlahDitunda > 0) {
            $status = 'DALAM_PROSES';
        } else {
            $status = 'BELUM_DIKERJAKAN';
        }

        return [
            'jumlah_rincian' => count($rincian),
            'jumlah_aktif' => count($aktif),
            'jumlah_selesai' => $jumlahSelesai,
            'jumlah_ditunda' => $jumlahDitunda,
            'status' => $status,
            'progres' => $progres,
        ];
    }
}
