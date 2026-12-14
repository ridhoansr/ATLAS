<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class TambahArsipDpa extends Migration
{
    public function up()
    {
        $this->forge->addColumn('dpa', [
            'diarsipkan_pada' => ['type' => 'DATETIME', 'null' => true, 'after' => 'diubah_pada'],
            'diarsipkan_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true, 'after' => 'diarsipkan_pada'],
        ]);
        $this->db->query('ALTER TABLE dpa ADD CONSTRAINT fk_dpa_diarsipkan_oleh FOREIGN KEY (diarsipkan_oleh) REFERENCES pengguna(id) ON DELETE SET NULL ON UPDATE CASCADE');

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'dpa_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'aksi' => ['type' => 'VARCHAR', 'constraint' => 20],
            'keterangan' => ['type' => 'TEXT', 'null' => true],
            'dilakukan_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['dpa_id', 'dibuat_pada']);
        $this->forge->addForeignKey('dpa_id', 'dpa', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('dilakukan_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('dpa_arsip_riwayat', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('dpa_arsip_riwayat', true);
        $this->db->query('ALTER TABLE dpa DROP FOREIGN KEY fk_dpa_diarsipkan_oleh');
        $this->forge->dropColumn('dpa', ['diarsipkan_pada', 'diarsipkan_oleh']);
    }
}
