<?php

namespace App\Models;

use CodeIgniter\Model;

class SavingPeriodeModel extends Model
{
    protected $table = 'saving_periode';
    protected $primaryKey = 'id';
    protected $allowedFields = ['workspace_id', 'tahun', 'status', 'ditutup_oleh', 'ditutup_pada', 'saldo_gabungan_akhir', 'periode_sebelumnya_id', 'dibuat_oleh', 'dibuat_pada', 'diperbarui_pada'];
    protected $useTimestamps = false;
}
