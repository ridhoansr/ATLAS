<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BuatHierarkiItemTugas extends Migration
{
    public function up()
    {
        // Tabel baru bersifat aditif; tabel tugas dan rincian lama tidak dihapus.
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'tugas_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'parent_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'petugas_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'legacy_rincian_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'nama_item' => ['type' => 'VARCHAR', 'constraint' => 200],
            'tanggal_mulai' => ['type' => 'DATE', 'null' => true],
            'tenggat_waktu' => ['type' => 'DATE', 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 25, 'default' => 'BELUM_DIKERJAKAN'],
            'persentase_progres' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '0.00'],
            'urutan' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'catatan_internal' => ['type' => 'TEXT', 'null' => true],
            'dibuat_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'diubah_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
            'diubah_pada' => ['type' => 'DATETIME', 'null' => true],
            'dihapus_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('legacy_rincian_id');
        $this->forge->addKey(['tugas_id', 'parent_id', 'urutan']);
        $this->forge->addKey(['petugas_id', 'status']);
        $this->forge->addForeignKey('tugas_id', 'tugas', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('parent_id', 'item_tugas', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('petugas_id', 'petugas', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('dibuat_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('diubah_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('item_tugas', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'item_tugas_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'status_sebelumnya' => ['type' => 'VARCHAR', 'constraint' => 25, 'null' => true],
            'status_baru' => ['type' => 'VARCHAR', 'constraint' => 25],
            'progres_sebelumnya' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'progres_baru' => ['type' => 'DECIMAL', 'constraint' => '5,2'],
            'catatan_perubahan' => ['type' => 'TEXT', 'null' => true],
            'diubah_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['item_tugas_id', 'dibuat_pada']);
        $this->forge->addForeignKey('item_tugas_id', 'item_tugas', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('diubah_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('riwayat_item_tugas', true, ['ENGINE' => 'InnoDB']);

        // Migrasi data rincian lama sebagai item tingkat pertama; ID dan progres dipertahankan.
        $this->db->query("INSERT INTO item_tugas
            (id, tugas_id, petugas_id, legacy_rincian_id, nama_item, tanggal_mulai, tenggat_waktu,
             status, persentase_progres, urutan, catatan_internal, dibuat_pada, diubah_pada, dihapus_pada)
            SELECT id, tugas_id, petugas_id, id, nama_pekerjaan, tanggal_mulai, tenggat_waktu,
                   status, persentase_progres, id, catatan_internal, dibuat_pada, diubah_pada, dihapus_pada
            FROM rincian_tugas");

        // Salin histori lama agar jejak progres tetap tersedia setelah struktur baru digunakan.
        $this->db->query("INSERT INTO riwayat_item_tugas
            (item_tugas_id, status_sebelumnya, status_baru, progres_sebelumnya, progres_baru,
             catatan_perubahan, diubah_oleh, dibuat_pada)
            SELECT rincian_tugas_id, status_sebelumnya, status_baru, progres_sebelumnya, progres_baru,
                   catatan_perubahan, diubah_oleh, dibuat_pada
            FROM riwayat_progres_tugas");
    }

    public function down()
    {
        // Tidak mengubah atau menghapus tabel lama.
        $this->forge->dropTable('riwayat_item_tugas', true);
        $this->forge->dropTable('item_tugas', true);
    }
}
