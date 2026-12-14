<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class TambahNomorDokumenPadaVersiDpa extends Migration
{
    public function up()
    {
        // Setiap dokumen versi memiliki nomor resminya sendiri.
        // Kolom nullable menjaga kompatibilitas dengan versi historis.
        $this->forge->addColumn('dpa_versi', [
            'nomor_dokumen' => [
                'type' => 'VARCHAR',
                'constraint' => 150,
                'null' => true,
                'after' => 'jenis_versi',
            ],
        ]);

        $this->db->query('ALTER TABLE dpa_versi ADD INDEX idx_dpa_versi_nomor_dokumen (nomor_dokumen)');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE dpa_versi DROP INDEX idx_dpa_versi_nomor_dokumen');
        $this->forge->dropColumn('dpa_versi', 'nomor_dokumen');
    }
}
