<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BuatTabelModulTugas extends Migration
{
    public function up()
    {
        // Master petugas khusus workspace OFFICE. Petugas tidak memerlukan akun ATLAS.
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'workspace_id' => ['type' => 'INT', 'unsigned' => true],
            'nama_petugas' => ['type' => 'VARCHAR', 'constraint' => 150],
            'jabatan' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'unit_kerja' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'keterangan' => ['type' => 'TEXT', 'null' => true],
            'status_aktif' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'dibuat_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'diubah_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
            'diubah_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['workspace_id', 'status_aktif']);
        $this->forge->addKey(['workspace_id', 'nama_petugas']);
        $this->forge->addForeignKey('workspace_id', 'workspace', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('dibuat_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('diubah_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('petugas', true, ['ENGINE' => 'InnoDB']);

        // Tugas utama. Status dan progres keseluruhan dihitung dari rincian aktif.
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'workspace_id' => ['type' => 'INT', 'unsigned' => true],
            'judul_tugas' => ['type' => 'VARCHAR', 'constraint' => 200],
            'deskripsi_publik' => ['type' => 'TEXT', 'null' => true],
            'catatan_internal' => ['type' => 'TEXT', 'null' => true],
            'tanggal_mulai' => ['type' => 'DATE', 'null' => true],
            'tenggat_waktu' => ['type' => 'DATE', 'null' => true],
            'prioritas' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'SEDANG'],
            'visibilitas' => ['type' => 'VARCHAR', 'constraint' => 15, 'default' => 'PUBLIK'],
            'dibuat_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'diubah_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
            'diubah_pada' => ['type' => 'DATETIME', 'null' => true],
            'dihapus_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['workspace_id', 'visibilitas', 'dihapus_pada'], false, false, 'idx_tugas_publik');
        $this->forge->addKey(['workspace_id', 'prioritas', 'dihapus_pada'], false, false, 'idx_tugas_prioritas');
        $this->forge->addKey(['workspace_id', 'tenggat_waktu']);
        $this->forge->addForeignKey('workspace_id', 'workspace', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('dibuat_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('diubah_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('tugas', true, ['ENGINE' => 'InnoDB']);

        // Rincian pekerjaan memiliki satu petugas penanggung jawab.
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'tugas_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'petugas_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'nama_pekerjaan' => ['type' => 'VARCHAR', 'constraint' => 200],
            'tanggal_mulai' => ['type' => 'DATE', 'null' => true],
            'tenggat_waktu' => ['type' => 'DATE', 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 25, 'default' => 'BELUM_DIKERJAKAN'],
            'persentase_progres' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '0.00'],
            'catatan_internal' => ['type' => 'TEXT', 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
            'diubah_pada' => ['type' => 'DATETIME', 'null' => true],
            'dihapus_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tugas_id', 'dihapus_pada']);
        $this->forge->addKey(['petugas_id', 'status']);
        $this->forge->addKey('tenggat_waktu');
        $this->forge->addForeignKey('tugas_id', 'tugas', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('petugas_id', 'petugas', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('rincian_tugas', true, ['ENGINE' => 'InnoDB']);

        // Riwayat perubahan status dan progres sebagai jejak audit.
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'rincian_tugas_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'status_sebelumnya' => ['type' => 'VARCHAR', 'constraint' => 25, 'null' => true],
            'status_baru' => ['type' => 'VARCHAR', 'constraint' => 25],
            'progres_sebelumnya' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'progres_baru' => ['type' => 'DECIMAL', 'constraint' => '5,2'],
            'catatan_perubahan' => ['type' => 'TEXT', 'null' => true],
            'diubah_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['rincian_tugas_id', 'dibuat_pada']);
        $this->forge->addForeignKey('rincian_tugas_id', 'rincian_tugas', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('diubah_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('riwayat_progres_tugas', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        // Penghapusan berurutan dari tabel anak ke tabel induk.
        $this->forge->dropTable('riwayat_progres_tugas', true);
        $this->forge->dropTable('rincian_tugas', true);
        $this->forge->dropTable('tugas', true);
        $this->forge->dropTable('petugas', true);
    }
}
