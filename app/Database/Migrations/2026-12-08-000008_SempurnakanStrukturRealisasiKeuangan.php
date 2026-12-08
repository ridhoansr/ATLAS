<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class SempurnakanStrukturRealisasiKeuangan extends Migration
{
    public function up()
    {
        // Identitas rekening bersifat tetap meskipun kode atau pagu berubah antarversi.
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'workspace_id' => ['type' => 'INT', 'unsigned' => true],
            'kode_identitas' => ['type' => 'VARCHAR', 'constraint' => 100],
            'kode_rekening_pertama' => ['type' => 'VARCHAR', 'constraint' => 100],
            'uraian_pertama' => ['type' => 'TEXT'],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['workspace_id', 'kode_identitas']);
        $this->forge->addKey(['workspace_id', 'kode_rekening_pertama']);
        $this->forge->addForeignKey('workspace_id', 'workspace', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('dpa_rekening_identitas', true, ['ENGINE' => 'InnoDB']);

        // Hubungan rekening versi lama dan baru. Satu rekening dapat dipetakan
        // ke beberapa rekening tujuan saat terjadi pemecahan atau penggabungan.
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'rekening_asal_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'rekening_tujuan_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'jenis_pemetaan' => ['type' => 'VARCHAR', 'constraint' => 30],
            'status_validasi' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'MENUNGGU'],
            'catatan' => ['type' => 'TEXT', 'null' => true],
            'divalidasi_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'divalidasi_pada' => ['type' => 'DATETIME', 'null' => true],
            'dibuat_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['rekening_asal_id', 'rekening_tujuan_id']);
        $this->forge->addKey(['rekening_asal_id', 'status_validasi']);
        $this->forge->addKey(['rekening_tujuan_id', 'status_validasi']);
        $this->forge->addForeignKey('rekening_asal_id', 'dpa_rekening', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('rekening_tujuan_id', 'dpa_rekening', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('divalidasi_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('dibuat_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('dpa_rekening_pemetaan', true, ['ENGINE' => 'InnoDB']);

        // Catatan setiap proses unggah, ekstraksi PDF/OCR, validasi, dan persetujuan.
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'dpa_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'dpa_versi_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'nama_file_asli' => ['type' => 'VARCHAR', 'constraint' => 255],
            'lokasi_file' => ['type' => 'VARCHAR', 'constraint' => 500],
            'mime_type' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'hash_file' => ['type' => 'CHAR', 'constraint' => 64, 'null' => true],
            'metode_ekstraksi' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'status_impor' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'DIUNGGAH'],
            'hasil_ekstraksi' => ['type' => 'LONGTEXT', 'null' => true],
            'hasil_validasi' => ['type' => 'LONGTEXT', 'null' => true],
            'catatan_kesalahan' => ['type' => 'LONGTEXT', 'null' => true],
            'diunggah_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'diperiksa_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'diperiksa_pada' => ['type' => 'DATETIME', 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
            'diubah_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['dpa_id', 'status_impor']);
        $this->forge->addKey('hash_file');
        $this->forge->addForeignKey('dpa_id', 'dpa', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('dpa_versi_id', 'dpa_versi', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('diunggah_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('diperiksa_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('dpa_impor', true, ['ENGINE' => 'InnoDB']);

        // Tambahkan identitas stabil pada snapshot rekening yang sudah ada.
        $this->forge->addColumn('dpa_rekening', [
            'rekening_identitas_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true, 'after' => 'dpa_subkegiatan_id'],
            'pagu_sebelum' => ['type' => 'DECIMAL', 'constraint' => '20,2', 'null' => true],
            'pagu_sesudah' => ['type' => 'DECIMAL', 'constraint' => '20,2', 'null' => true],
            'selisih_anggaran' => ['type' => 'DECIMAL', 'constraint' => '20,2', 'null' => true],
            'status_perubahan' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
        ]);
        $this->forge->addKey('rekening_identitas_id', false, false, 'idx_dpa_rekening_identitas');
        $this->forge->addForeignKey('rekening_identitas_id', 'dpa_rekening_identitas', 'id', 'SET NULL', 'CASCADE');

        // Metadata tanggal dan versi dasar untuk audit perubahan dokumen.
        $this->forge->addColumn('dpa_versi', [
            'tanggal_dokumen' => ['type' => 'DATE', 'null' => true],
            'tanggal_berlaku' => ['type' => 'DATE', 'null' => true],
            'versi_dasar_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
        ]);
        $this->forge->addKey('versi_dasar_id', false, false, 'idx_dpa_versi_dasar');
        $this->forge->addForeignKey('versi_dasar_id', 'dpa_versi', 'id', 'SET NULL', 'CASCADE');
    }

    public function down()
    {
        // Lepas relasi tambahan sebelum menghapus kolom pada tabel lama.
        $this->db->query('ALTER TABLE dpa_versi DROP FOREIGN KEY dpa_versi_versi_dasar_id_foreign');
        $this->db->query('ALTER TABLE dpa_rekening DROP FOREIGN KEY dpa_rekening_rekening_identitas_id_foreign');

        $this->forge->dropColumn('dpa_versi', ['tanggal_dokumen', 'tanggal_berlaku', 'versi_dasar_id']);
        $this->forge->dropColumn('dpa_rekening', [
            'rekening_identitas_id', 'pagu_sebelum', 'pagu_sesudah',
            'selisih_anggaran', 'status_perubahan',
        ]);

        $this->forge->dropTable('dpa_impor', true);
        $this->forge->dropTable('dpa_rekening_pemetaan', true);
        $this->forge->dropTable('dpa_rekening_identitas', true);
    }
}
