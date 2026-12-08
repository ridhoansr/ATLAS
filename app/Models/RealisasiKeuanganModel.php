<?php

namespace App\Models;

use CodeIgniter\Model;

class RealisasiKeuanganModel extends Model
{
    protected $table = 'realisasi_keuangan';
    protected $primaryKey = 'id';
    protected $allowedFields = ['dpa_rekening_id','tanggal_transaksi','uraian','nominal','status_transaksi','dibuat_oleh','diubah_oleh','dibuat_pada','diubah_pada'];
    protected $useTimestamps = false;
}