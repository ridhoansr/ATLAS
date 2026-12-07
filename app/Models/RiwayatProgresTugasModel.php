<?php

namespace App\Models;

use CodeIgniter\Model;

class RiwayatProgresTugasModel extends Model
{
    protected $table = 'riwayat_progres_tugas';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useAutoIncrement = true;
    protected $allowedFields = [
        'rincian_tugas_id', 'status_sebelumnya', 'status_baru',
        'progres_sebelumnya', 'progres_baru', 'catatan_perubahan',
        'diubah_oleh', 'dibuat_pada',
    ];
    protected $useTimestamps = false;

    public function daftarRincian(int $rincianTugasId): array
    {
        return $this->where('rincian_tugas_id', $rincianTugasId)
            ->orderBy('dibuat_pada', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll();
    }
}
