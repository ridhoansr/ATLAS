<?php

namespace App\Models;

use CodeIgniter\Model;

class SavingTransaksiModel extends Model
{
    protected $table = 'saving_transaksi';
    protected $primaryKey = 'id';
    protected $allowedFields = ['kategori_id', 'tanggal', 'urutan', 'item', 'masuk', 'keluar', 'dibuat_oleh', 'diperbarui_oleh', 'dibuat_pada', 'diperbarui_pada'];
    protected $useTimestamps = false;
}
