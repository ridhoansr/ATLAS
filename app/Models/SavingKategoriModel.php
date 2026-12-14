<?php

namespace App\Models;

use CodeIgniter\Model;

class SavingKategoriModel extends Model
{
    protected $table = 'saving_kategori';
    protected $primaryKey = 'id';
    protected $allowedFields = ['periode_id', 'nama_kategori', 'saldo_awal', 'tanggal_saldo_awal', 'saldo_akhir', 'status_aktif', 'urutan', 'dibuat_oleh', 'dibuat_pada', 'diperbarui_pada'];
    protected $useTimestamps = false;
}
