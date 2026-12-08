<?php

namespace App\Models;

use CodeIgniter\Model;

class PetugasModel extends Model
{
    protected $table = 'petugas';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useAutoIncrement = true;
    protected $allowedFields = [
        'workspace_id', 'nama_petugas', 'jabatan', 'unit_kerja', 'keterangan',
        'status_aktif', 'dibuat_oleh', 'diubah_oleh', 'dibuat_pada', 'diubah_pada',
    ];
    protected $useTimestamps = false;
}
