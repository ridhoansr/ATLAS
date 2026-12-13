<?php

namespace App\Models;

use CodeIgniter\Model;

class DpaRekeningIdentitasModel extends Model
{
    protected $table = 'dpa_rekening_identitas';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'workspace_id', 'kode_identitas', 'kode_rekening_pertama',
        'uraian_pertama', 'dibuat_pada',
    ];
    protected $useTimestamps = false;
}
