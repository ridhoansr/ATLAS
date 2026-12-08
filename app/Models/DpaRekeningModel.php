<?php

namespace App\Models;

use CodeIgniter\Model;

class DpaRekeningModel extends Model
{
    protected $table = 'dpa_rekening';
    protected $primaryKey = 'id';
    protected $allowedFields = ['dpa_subkegiatan_id','rekening_induk_id','kode_rekening','uraian_rekening','jumlah_anggaran','tingkat','urutan','dibuat_pada'];
    protected $useTimestamps = false;
}