<?php

namespace App\Models;

use CodeIgniter\Model;

class RincianTugasModel extends Model
{
    protected $table = 'rincian_tugas';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useAutoIncrement = true;
    protected $allowedFields = [
        'tugas_id', 'petugas_id', 'nama_pekerjaan', 'tanggal_mulai',
        'tenggat_waktu', 'status', 'persentase_progres', 'catatan_internal',
        'dibuat_pada', 'diubah_pada', 'dihapus_pada',
    ];
    protected $useTimestamps = false;

    /**
     * Rincian aktif untuk tugas tertentu.
     */
    public function daftarAktif(int $tugasId): array
    {
        return $this->select(
            'rincian_tugas.*, petugas.nama_petugas, petugas.jabatan, petugas.unit_kerja'
        )
            ->join('petugas', 'petugas.id = rincian_tugas.petugas_id')
            ->where('rincian_tugas.tugas_id', $tugasId)
            ->where('rincian_tugas.dihapus_pada', null)
            ->orderBy('rincian_tugas.id', 'ASC')
            ->findAll();
    }
}
