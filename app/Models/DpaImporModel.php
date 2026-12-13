<?php

namespace App\Models;

use CodeIgniter\Model;

class DpaImporModel extends Model
{
    protected $table = 'dpa_impor';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'dpa_id', 'dpa_versi_id', 'nama_file_asli', 'lokasi_file',
        'mime_type', 'hash_file', 'metode_ekstraksi', 'status_impor',
        'hasil_ekstraksi', 'hasil_validasi', 'catatan_kesalahan',
        'diunggah_oleh', 'diperiksa_oleh', 'diperiksa_pada',
        'dibuat_pada', 'diubah_pada',
    ];
    protected $useTimestamps = false;
}
