<?php

namespace App\Models;

use CodeIgniter\Model;

class TugasModel extends Model
{
    protected $table = 'tugas';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useAutoIncrement = true;
    protected $allowedFields = [
        'workspace_id', 'judul_tugas', 'deskripsi_publik', 'catatan_internal',
        'tanggal_mulai', 'tenggat_waktu', 'prioritas', 'visibilitas',
        'dibuat_oleh', 'diubah_oleh', 'dibuat_pada', 'diubah_pada', 'dihapus_pada',
    ];
    protected $useTimestamps = false;

    /**
     * Daftar tugas aktif pada satu workspace.
     */
    public function daftarWorkspace(int $workspaceId, array $filter = []): array
    {
        $builder = $this->where('workspace_id', $workspaceId)
            ->where('dihapus_pada', null);

        if (!empty($filter['visibilitas'])) {
            $builder->where('visibilitas', strtoupper($filter['visibilitas']));
        }

        if (!empty($filter['prioritas'])) {
            $builder->where('prioritas', strtoupper($filter['prioritas']));
        }

        if (!empty($filter['kata_kunci'])) {
            $builder->groupStart()
                ->like('judul_tugas', $filter['kata_kunci'])
                ->orLike('deskripsi_publik', $filter['kata_kunci'])
                ->groupEnd();
        }

        return $builder->orderBy('tenggat_waktu', 'ASC')
            ->orderBy('id', 'DESC')
            ->findAll();
    }

    /**
     * Data yang boleh tampil pada halaman publik.
     * Catatan internal dan rincian penugasan tidak diambil.
     */
    public function daftarPublik(int $workspaceId): array
    {
        return $this->select(
            'id, judul_tugas, deskripsi_publik, tanggal_mulai, tenggat_waktu, prioritas, dibuat_pada'
        )
            ->where('workspace_id', $workspaceId)
            ->where('visibilitas', 'PUBLIK')
            ->where('dihapus_pada', null)
            ->orderBy('tenggat_waktu', 'ASC')
            ->orderBy('id', 'DESC')
            ->findAll();
    }
}
