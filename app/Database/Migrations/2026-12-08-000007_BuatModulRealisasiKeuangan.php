<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BuatModulRealisasiKeuangan extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'workspace_id' => ['type' => 'INT', 'unsigned' => true],
            'nomor_dpa' => ['type' => 'VARCHAR', 'constraint' => 100],
            'tahun_anggaran' => ['type' => 'YEAR'],
            'nama_dokumen' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status_aktif' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'dibuat_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
            'diubah_pada' => ['type' => 'DATETIME', 'null' => true],
            'dihapus_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['workspace_id', 'nomor_dpa', 'tahun_anggaran']);
        $this->forge->addForeignKey('workspace_id', 'workspace', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('dibuat_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('dpa', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'dpa_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'nomor_versi' => ['type' => 'INT', 'unsigned' => true],
            'jenis_versi' => ['type' => 'VARCHAR', 'constraint' => 20],
            'status_versi' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'DRAFT'],
            'dokumen_pdf' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'catatan' => ['type' => 'TEXT', 'null' => true],
            'disetujui_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'disetujui_pada' => ['type' => 'DATETIME', 'null' => true],
            'dibuat_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['dpa_id', 'nomor_versi']);
        $this->forge->addKey(['dpa_id', 'status_versi']);
        $this->forge->addForeignKey('dpa_id', 'dpa', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('disetujui_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('dibuat_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('dpa_versi', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'dpa_versi_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'kode_kegiatan' => ['type' => 'VARCHAR', 'constraint' => 100],
            'uraian_kegiatan' => ['type' => 'TEXT'],
            'pagu_kegiatan' => ['type' => 'DECIMAL', 'constraint' => '20,2', 'default' => 0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('dpa_versi_id');
        $this->forge->addForeignKey('dpa_versi_id', 'dpa_versi', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('dpa_kegiatan', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'dpa_kegiatan_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'kode_subkegiatan' => ['type' => 'VARCHAR', 'constraint' => 100],
            'uraian_subkegiatan' => ['type' => 'TEXT'],
            'urutan' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['dpa_kegiatan_id', 'urutan']);
        $this->forge->addForeignKey('dpa_kegiatan_id', 'dpa_kegiatan', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('dpa_subkegiatan', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'dpa_subkegiatan_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'rekening_induk_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'kode_rekening' => ['type' => 'VARCHAR', 'constraint' => 100],
            'uraian_rekening' => ['type' => 'TEXT'],
            'jumlah_anggaran' => ['type' => 'DECIMAL', 'constraint' => '20,2', 'default' => 0],
            'tingkat' => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 1],
            'urutan' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['dpa_subkegiatan_id', 'rekening_induk_id']);
        $this->forge->addKey(['dpa_subkegiatan_id', 'kode_rekening']);
        $this->forge->addForeignKey('dpa_subkegiatan_id', 'dpa_subkegiatan', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('rekening_induk_id', 'dpa_rekening', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('dpa_rekening', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'dpa_rekening_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'tanggal_transaksi' => ['type' => 'DATE'],
            'uraian' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'nominal' => ['type' => 'DECIMAL', 'constraint' => '20,2'],
            'status_transaksi' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'AKTIF'],
            'dibuat_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'diubah_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
            'diubah_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['dpa_rekening_id', 'status_transaksi']);
        $this->forge->addForeignKey('dpa_rekening_id', 'dpa_rekening', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('dibuat_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('diubah_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('realisasi_keuangan', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'realisasi_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'aksi' => ['type' => 'VARCHAR', 'constraint' => 20],
            'data_sebelumnya' => ['type' => 'LONGTEXT', 'null' => true],
            'data_baru' => ['type' => 'LONGTEXT', 'null' => true],
            'alasan' => ['type' => 'TEXT', 'null' => true],
            'dilakukan_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['realisasi_id', 'dibuat_pada']);
        $this->forge->addForeignKey('realisasi_id', 'realisasi_keuangan', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('dilakukan_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('realisasi_riwayat', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('realisasi_riwayat', true);
        $this->forge->dropTable('realisasi_keuangan', true);
        $this->forge->dropTable('dpa_rekening', true);
        $this->forge->dropTable('dpa_subkegiatan', true);
        $this->forge->dropTable('dpa_kegiatan', true);
        $this->forge->dropTable('dpa_versi', true);
        $this->forge->dropTable('dpa', true);
    }
}