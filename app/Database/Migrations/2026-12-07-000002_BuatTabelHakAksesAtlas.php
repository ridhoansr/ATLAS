<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BuatTabelHakAksesAtlas extends Migration
{
    public function up()
    {
        // Katalog izin ditautkan ke workspace agar hak HOME dan OFFICE terpisah.
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'workspace_id' => ['type' => 'INT', 'unsigned' => true],
            'kode_hak_akses' => ['type' => 'VARCHAR', 'constraint' => 100],
            'nama_hak_akses' => ['type' => 'VARCHAR', 'constraint' => 150],
            'modul' => ['type' => 'VARCHAR', 'constraint' => 100],
            'deskripsi' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'urutan' => ['type' => 'INT', 'default' => 0],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['workspace_id', 'kode_hak_akses']);
        $this->forge->addKey('workspace_id');
        $this->forge->addForeignKey('workspace_id', 'workspace', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('hak_akses', true, ['ENGINE' => 'InnoDB']);

        // Relasi many-to-many antara peran dan izin.
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'peran_id' => ['type' => 'INT', 'unsigned' => true],
            'hak_akses_id' => ['type' => 'INT', 'unsigned' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['peran_id', 'hak_akses_id']);
        $this->forge->addKey('hak_akses_id');
        $this->forge->addForeignKey('peran_id', 'peran', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('hak_akses_id', 'hak_akses', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('peran_hak_akses', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('peran_hak_akses', true);
        $this->forge->dropTable('hak_akses', true);
    }
}
