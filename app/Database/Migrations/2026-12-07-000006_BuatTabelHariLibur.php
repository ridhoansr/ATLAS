<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BuatTabelHariLibur extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'tanggal_libur' => ['type' => 'DATE'],
            'keterangan' => ['type' => 'VARCHAR', 'constraint' => 255],
            'jenis_libur' => ['type' => 'VARCHAR', 'constraint' => 30],
            'tahun' => ['type' => 'SMALLINT', 'unsigned' => true],
            'sidik_data' => ['type' => 'CHAR', 'constraint' => 64],
            'status_aktif' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'sumber_data' => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'API OPICA'],
            'disinkronkan_pada' => ['type' => 'DATETIME', 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
            'diubah_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('sidik_data');
        $this->forge->addKey(['tahun', 'status_aktif']);
        $this->forge->addKey('tanggal_libur');
        $this->forge->createTable('hari_libur_nasional', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'tahun' => ['type' => 'SMALLINT', 'unsigned' => true],
            'waktu_mulai' => ['type' => 'DATETIME'],
            'waktu_selesai' => ['type' => 'DATETIME', 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20],
            'jumlah_data_api' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'jumlah_baru' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'jumlah_diperbarui' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'jumlah_dinonaktifkan' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'pesan' => ['type' => 'TEXT', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tahun', 'waktu_mulai']);
        $this->forge->createTable('riwayat_sinkronisasi_libur', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('riwayat_sinkronisasi_libur', true);
        $this->forge->dropTable('hari_libur_nasional', true);
    }
}
