<?php

namespace App\Models;

use CodeIgniter\Model;

class PenggunaModel extends Model
{
    protected $table = 'pengguna';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useAutoIncrement = true;
    protected $allowedFields = [
        'nama_lengkap', 'nama_pengguna', 'email', 'kata_sandi', 'pin_home_hash', 'pin_home_gagal', 'pin_home_diblokir_sampai',
        'status_aktif', 'login_terakhir', 'dibuat_pada', 'diperbarui_pada',
    ];
    protected $useTimestamps = false;
}
