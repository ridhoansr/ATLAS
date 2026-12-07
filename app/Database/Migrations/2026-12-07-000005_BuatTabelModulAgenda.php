<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BuatTabelModulAgenda extends Migration
{
    public function up()
    {
        // Master jenis agenda per workspace.
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'workspace_id' => ['type' => 'INT', 'unsigned' => true],
            'nama_jenis' => ['type' => 'VARCHAR', 'constraint' => 100],
            'warna' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => '#2878C7'],
            'status_aktif' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'dibuat_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
            'diubah_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['workspace_id', 'nama_jenis']);
        $this->forge->addKey(['workspace_id', 'status_aktif']);
        $this->forge->addForeignKey('workspace_id', 'workspace', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('dibuat_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('jenis_agenda', true, ['ENGINE' => 'InnoDB']);

        // Data induk agenda dan aturan pengulangannya.
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'workspace_id' => ['type' => 'INT', 'unsigned' => true],
            'jenis_agenda_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'agenda_induk_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'judul_agenda' => ['type' => 'VARCHAR', 'constraint' => 200],
            'deskripsi' => ['type' => 'TEXT', 'null' => true],
            'tanggal_mulai' => ['type' => 'DATE'],
            'tanggal_selesai' => ['type' => 'DATE'],
            'waktu_mulai' => ['type' => 'TIME', 'null' => true],
            'waktu_selesai' => ['type' => 'TIME', 'null' => true],
            'sepanjang_hari' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'lokasi' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'penanggung_jawab_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'aturan_pengulangan' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'TIDAK'],
            'interval_pengulangan' => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
            'hari_pengulangan' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'tanggal_akhir_pengulangan' => ['type' => 'DATE', 'null' => true],
            'jumlah_pengulangan' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'status_agenda' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'TERJADWAL'],
            'catatan_internal' => ['type' => 'TEXT', 'null' => true],
            'dibuat_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'diubah_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
            'diubah_pada' => ['type' => 'DATETIME', 'null' => true],
            'dihapus_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['workspace_id', 'tanggal_mulai', 'tanggal_selesai']);
        $this->forge->addKey(['workspace_id', 'status_agenda', 'dihapus_pada']);
        $this->forge->addKey(['agenda_induk_id']);
        $this->forge->addForeignKey('workspace_id', 'workspace', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('jenis_agenda_id', 'jenis_agenda', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('agenda_induk_id', 'agenda', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('penanggung_jawab_id', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('dibuat_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('diubah_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('agenda', true, ['ENGINE' => 'InnoDB']);

        // Pengecualian kejadian hanya disimpan jika tanggal, waktu, atau status berubah.
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'agenda_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'tanggal_mulai_asli' => ['type' => 'DATE'],
            'tanggal_mulai' => ['type' => 'DATE', 'null' => true],
            'tanggal_selesai' => ['type' => 'DATE', 'null' => true],
            'waktu_mulai' => ['type' => 'TIME', 'null' => true],
            'waktu_selesai' => ['type' => 'TIME', 'null' => true],
            'status_kejadian' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'dibatalkan' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'alasan_perubahan' => ['type' => 'TEXT', 'null' => true],
            'diubah_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
            'diubah_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['agenda_id', 'tanggal_mulai_asli']);
        $this->forge->addKey(['tanggal_mulai', 'tanggal_selesai']);
        $this->forge->addForeignKey('agenda_id', 'agenda', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('diubah_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('kejadian_agenda', true, ['ENGINE' => 'InnoDB']);

        // Daftar peserta merupakan relasi banyak-ke-banyak dengan pengguna ATLAS.
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'agenda_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'pengguna_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'peran_peserta' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'PESERTA'],
            'ditambahkan_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['agenda_id', 'pengguna_id']);
        $this->forge->addKey('pengguna_id');
        $this->forge->addForeignKey('agenda_id', 'agenda', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('pengguna_id', 'pengguna', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('ditambahkan_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('peserta_agenda', true, ['ENGINE' => 'InnoDB']);

        // Pengaturan pengingat per agenda; pengiriman akan dihubungkan ke layanan notifikasi ATLAS.
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'agenda_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'menit_sebelum' => ['type' => 'INT', 'unsigned' => true],
            'penerima' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'PESERTA'],
            'status_aktif' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['agenda_id', 'status_aktif']);
        $this->forge->addForeignKey('agenda_id', 'agenda', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('pengingat_agenda', true, ['ENGINE' => 'InnoDB']);

        // Jejak audit perubahan data agenda.
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'agenda_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'kejadian_agenda_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'jenis_aktivitas' => ['type' => 'VARCHAR', 'constraint' => 50],
            'data_sebelumnya' => ['type' => 'LONGTEXT', 'null' => true],
            'data_baru' => ['type' => 'LONGTEXT', 'null' => true],
            'keterangan' => ['type' => 'TEXT', 'null' => true],
            'dilakukan_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['agenda_id', 'dibuat_pada']);
        $this->forge->addForeignKey('agenda_id', 'agenda', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('kejadian_agenda_id', 'kejadian_agenda', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('dilakukan_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('riwayat_agenda', true, ['ENGINE' => 'InnoDB']);

        // Relasi opsional antara agenda dan tugas OFFICE.
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'agenda_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'tugas_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['agenda_id', 'tugas_id']);
        $this->forge->addKey('tugas_id');
        $this->forge->addForeignKey('agenda_id', 'agenda', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('tugas_id', 'tugas', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('relasi_agenda_tugas', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        // Hapus tabel dari relasi anak ke induk.
        $this->forge->dropTable('relasi_agenda_tugas', true);
        $this->forge->dropTable('riwayat_agenda', true);
        $this->forge->dropTable('pengingat_agenda', true);
        $this->forge->dropTable('peserta_agenda', true);
        $this->forge->dropTable('kejadian_agenda', true);
        $this->forge->dropTable('agenda', true);
        $this->forge->dropTable('jenis_agenda', true);
    }
}
