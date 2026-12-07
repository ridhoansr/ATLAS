<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BuatTabelIntiAtlas extends Migration
{
    public function up()
    {
        // Tabel akun pengguna ATLAS.
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'nama_lengkap' => ['type' => 'VARCHAR', 'constraint' => 150],
            'nama_pengguna' => ['type' => 'VARCHAR', 'constraint' => 50],
            'email' => ['type' => 'VARCHAR', 'constraint' => 150],
            'kata_sandi' => ['type' => 'VARCHAR', 'constraint' => 255],
            'status_aktif' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'login_terakhir' => ['type' => 'DATETIME', 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
            'diperbarui_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('nama_pengguna');
        $this->forge->addUniqueKey('email');
        $this->forge->createTable('pengguna', true, ['ENGINE' => 'InnoDB']);

        // Master workspace HOME dan OFFICE.
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'kode_workspace' => ['type' => 'VARCHAR', 'constraint' => 20],
            'nama_workspace' => ['type' => 'VARCHAR', 'constraint' => 100],
            'keterangan' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status_aktif' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
            'diperbarui_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('kode_workspace');
        $this->forge->createTable('workspace', true, ['ENGINE' => 'InnoDB']);

        // Master peran yang dapat diberikan pada setiap workspace.
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'kode_peran' => ['type' => 'VARCHAR', 'constraint' => 30],
            'nama_peran' => ['type' => 'VARCHAR', 'constraint' => 100],
            'keterangan' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
            'diperbarui_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('kode_peran');
        $this->forge->createTable('peran', true, ['ENGINE' => 'InnoDB']);

        // Relasi akses pengguna terhadap workspace dan perannya.
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'pengguna_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'workspace_id' => ['type' => 'INT', 'unsigned' => true],
            'peran_id' => ['type' => 'INT', 'unsigned' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
            'diperbarui_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['pengguna_id', 'workspace_id']);
        $this->forge->addKey('workspace_id');
        $this->forge->addKey('peran_id');
        $this->forge->addForeignKey('pengguna_id', 'pengguna', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('workspace_id', 'workspace', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('peran_id', 'peran', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('pengguna_workspace', true, ['ENGINE' => 'InnoDB']);

        // Pengaturan global aplikasi dalam format kunci dan nilai.
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'kunci_pengaturan' => ['type' => 'VARCHAR', 'constraint' => 100],
            'nilai_pengaturan' => ['type' => 'TEXT', 'null' => true],
            'kelompok_pengaturan' => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'umum'],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
            'diperbarui_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('kunci_pengaturan');
        $this->forge->createTable('pengaturan_aplikasi', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        // Hapus tabel dari relasi anak ke induk.
        $this->forge->dropTable('pengguna_workspace', true);
        $this->forge->dropTable('pengaturan_aplikasi', true);
        $this->forge->dropTable('peran', true);
        $this->forge->dropTable('workspace', true);
        $this->forge->dropTable('pengguna', true);
    }
}
