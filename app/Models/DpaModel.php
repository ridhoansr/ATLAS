<?php

namespace App\Models;

use CodeIgniter\Model;

class DpaModel extends Model
{
    protected $table = 'dpa';
    protected $primaryKey = 'id';
    protected $allowedFields = ['workspace_id','nomor_dpa','tahun_anggaran','nama_dokumen','status_aktif','dibuat_oleh','dibuat_pada','diubah_pada','dihapus_pada'];
    protected $useTimestamps = false;
}