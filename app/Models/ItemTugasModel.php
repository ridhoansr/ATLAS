<?php

namespace App\Models;

use CodeIgniter\Model;

class ItemTugasModel extends Model
{
    protected $table = 'item_tugas';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useAutoIncrement = true;
    protected $allowedFields = [
        'tugas_id', 'parent_id', 'petugas_id', 'legacy_rincian_id', 'nama_item',
        'tanggal_mulai', 'tenggat_waktu', 'status', 'persentase_progres',
        'urutan', 'catatan_internal', 'dibuat_oleh', 'diubah_oleh',
        'dibuat_pada', 'diubah_pada', 'dihapus_pada',
    ];
    protected $useTimestamps = false;

    public function daftarPohon(int $tugasId): array
    {
        return $this->select('item_tugas.*, petugas.nama_petugas, petugas.jabatan')
            ->join('petugas', 'petugas.id = item_tugas.petugas_id', 'left')
            ->where('item_tugas.tugas_id', $tugasId)
            ->where('item_tugas.dihapus_pada', null)
            ->orderBy('item_tugas.parent_id', 'ASC')
            ->orderBy('item_tugas.urutan', 'ASC')
            ->orderBy('item_tugas.id', 'ASC')
            ->findAll();
    }
}
