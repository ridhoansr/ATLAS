<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BuatTabelSaving extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'workspace_id' => ['type' => 'INT', 'unsigned' => true],
            'tahun' => ['type' => 'SMALLINT', 'unsigned' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'TERBUKA'],
            'ditutup_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'ditutup_pada' => ['type' => 'DATETIME', 'null' => true],
            'saldo_gabungan_akhir' => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'periode_sebelumnya_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'dibuat_oleh' => ['type' => 'BIGINT', 'unsigned' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
            'diperbarui_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['workspace_id', 'tahun']);
        $this->forge->addKey('periode_sebelumnya_id');
        $this->forge->createTable('saving_periode', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'periode_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'nama_kategori' => ['type' => 'VARCHAR', 'constraint' => 100],
            'saldo_awal' => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'tanggal_saldo_awal' => ['type' => 'DATE'],
            'saldo_akhir' => ['type' => 'DECIMAL', 'constraint' => '18,2', 'null' => true],
            'status_aktif' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'urutan' => ['type' => 'INT', 'default' => 0],
            'dibuat_oleh' => ['type' => 'BIGINT', 'unsigned' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
            'diperbarui_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('periode_id');
        $this->forge->addForeignKey('periode_id', 'saving_periode', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('saving_kategori', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'kategori_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'tanggal' => ['type' => 'DATE'],
            'urutan' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'item' => ['type' => 'VARCHAR', 'constraint' => 255],
            'masuk' => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'keluar' => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'dibuat_oleh' => ['type' => 'BIGINT', 'unsigned' => true],
            'diperbarui_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
            'diperbarui_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['kategori_id', 'tanggal', 'urutan']);
        $this->forge->addForeignKey('kategori_id', 'saving_kategori', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('saving_transaksi', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'periode_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'kategori_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'saldo_akhir' => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'jumlah_transaksi' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('periode_id');
        $this->forge->addForeignKey('periode_id', 'saving_periode', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('kategori_id', 'saving_kategori', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('saving_tutup_buku_detail', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('saving_tutup_buku_detail', true);
        $this->forge->dropTable('saving_transaksi', true);
        $this->forge->dropTable('saving_kategori', true);
        $this->forge->dropTable('saving_periode', true);
    }
}
