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

        return $builder->orderBy('tenggat_waktu', 'ASC')->orderBy('id', 'DESC')->findAll();
    }

    /**
     * Data publik dibatasi pada kolom yang aman dan difilter berdasarkan tanggal mulai tugas.
     */
    public function daftarPublik(int $workspaceId, array $filter = []): array
    {
        $builder = $this->select(
            'id, judul_tugas, deskripsi_publik, tanggal_mulai, tenggat_waktu, prioritas, dibuat_pada'
        )
            ->where('workspace_id', $workspaceId)
            ->where('visibilitas', 'PUBLIK')
            ->where('dihapus_pada', null);

        if (!empty($filter['tanggal_dari'])) {
            $builder->where('tanggal_mulai >=', $filter['tanggal_dari']);
        }
        if (!empty($filter['tanggal_sampai'])) {
            $builder->where('tanggal_mulai <=', $filter['tanggal_sampai']);
        }

        return $builder->orderBy('tanggal_mulai', 'ASC')
            ->orderBy('id', 'DESC')
            ->findAll();
    }
}
