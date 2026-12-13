<?php

namespace App\Models;

use CodeIgniter\Model;

class DpaRekeningPemetaanModel extends Model
{
    protected $table = 'dpa_rekening_pemetaan';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'rekening_asal_id', 'rekening_tujuan_id', 'jenis_pemetaan',
        'status_validasi', 'catatan', 'divalidasi_oleh', 'divalidasi_pada',
        'dibuat_oleh', 'dibuat_pada',
    ];
    protected $useTimestamps = false;
}
