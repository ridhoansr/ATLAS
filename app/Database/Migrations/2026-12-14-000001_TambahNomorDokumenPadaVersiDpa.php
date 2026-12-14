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

        // Isi nomor dokumen DPA Murni historis dari identitas induk yang sudah tersimpan.
        $this->db->query("UPDATE dpa_versi v INNER JOIN dpa d ON d.id = v.dpa_id SET v.nomor_dokumen = d.nomor_dpa WHERE v.jenis_versi = 'MURNI' AND (v.nomor_dokumen IS NULL OR v.nomor_dokumen = '')");
    }

    public function down()
    {
        $this->db->query('ALTER TABLE dpa_versi DROP INDEX idx_dpa_versi_nomor_dokumen');
        $this->forge->dropColumn('dpa_versi', 'nomor_dokumen');
    }
}
