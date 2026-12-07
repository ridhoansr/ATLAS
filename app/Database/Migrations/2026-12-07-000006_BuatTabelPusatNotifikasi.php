<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BuatTabelPusatNotifikasi extends Migration
{
    public function up()
    {
        // Kotak masuk notifikasi individual milik pengguna.
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'pengguna_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'workspace_id' => ['type' => 'INT', 'unsigned' => true],
            'judul' => ['type' => 'VARCHAR', 'constraint' => 200],
            'pesan' => ['type' => 'TEXT'],
            'jenis_notifikasi' => ['type' => 'VARCHAR', 'constraint' => 60],
            'sumber_modul' => ['type' => 'VARCHAR', 'constraint' => 30],
            'sumber_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'url_tujuan' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'kode_unik' => ['type' => 'VARCHAR', 'constraint' => 190],
            'status_baca' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'dibuat_pada' => ['type' => 'DATETIME'],
            'dibaca_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('kode_unik');
        $this->forge->addKey(['pengguna_id', 'status_baca', 'dibuat_pada'], false, false, 'idx_notifikasi_pengguna_baca');
        $this->forge->addKey(['workspace_id', 'sumber_modul', 'sumber_id'], false, false, 'idx_notifikasi_sumber');
        $this->forge->addForeignKey('pengguna_id', 'pengguna', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('workspace_id', 'workspace', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('notifikasi', true, ['ENGINE' => 'InnoDB']);

        // Antrean menyimpan jadwal, status, dan identitas unik setiap pengiriman.
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'pengguna_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'workspace_id' => ['type' => 'INT', 'unsigned' => true],
            'sumber_modul' => ['type' => 'VARCHAR', 'constraint' => 30],
            'sumber_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'identitas_kejadian' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'kode_unik' => ['type' => 'VARCHAR', 'constraint' => 190],
            'judul' => ['type' => 'VARCHAR', 'constraint' => 200],
            'pesan' => ['type' => 'TEXT'],
            'url_tujuan' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'jadwal_kirim' => ['type' => 'DATETIME'],
            'status_antrean' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'MENUNGGU'],
            'jumlah_percobaan' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'terakhir_dicoba' => ['type' => 'DATETIME', 'null' => true],
            'dikirim_pada' => ['type' => 'DATETIME', 'null' => true],
            'pesan_kesalahan' => ['type' => 'TEXT', 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME'],
            'diubah_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('kode_unik');
        $this->forge->addKey(['status_antrean', 'jadwal_kirim'], false, false, 'idx_antrean_jadwal');
        $this->forge->addKey(['pengguna_id', 'workspace_id']);
        $this->forge->addForeignKey('pengguna_id', 'pengguna', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('workspace_id', 'workspace', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('antrean_notifikasi', true, ['ENGINE' => 'InnoDB']);

        // Log setiap percobaan pengiriman pada kanal yang berbeda.
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'antrean_notifikasi_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'kanal' => ['type' => 'VARCHAR', 'constraint' => 20],
            'nomor_percobaan' => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
            'status_hasil' => ['type' => 'VARCHAR', 'constraint' => 20],
            'pesan_kesalahan' => ['type' => 'TEXT', 'null' => true],
            'diproses_pada' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['antrean_notifikasi_id', 'diproses_pada'], false, false, 'idx_riwayat_antrean');
        $this->forge->addForeignKey('antrean_notifikasi_id', 'antrean_notifikasi', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('riwayat_notifikasi', true, ['ENGINE' => 'InnoDB']);

        // Langganan Push disimpan per pengguna dan perangkat.
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'pengguna_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'endpoint' => ['type' => 'TEXT'],
            'hash_endpoint' => ['type' => 'CHAR', 'constraint' => 64],
            'kunci_p256dh' => ['type' => 'VARCHAR', 'constraint' => 255],
            'kunci_auth' => ['type' => 'VARCHAR', 'constraint' => 255],
            'masa_berlaku' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'perangkat' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status_aktif' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'dibuat_pada' => ['type' => 'DATETIME'],
            'diubah_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('hash_endpoint');
        $this->forge->addKey(['pengguna_id', 'status_aktif']);
        $this->forge->addForeignKey('pengguna_id', 'pengguna', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('langganan_push', true, ['ENGINE' => 'InnoDB']);

        // Preferensi kanal notifikasi per pengguna, workspace, dan jenis peristiwa.
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'pengguna_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'workspace_id' => ['type' => 'INT', 'unsigned' => true],
            'kode_notifikasi' => ['type' => 'VARCHAR', 'constraint' => 60],
            'aktif_dalam_aplikasi' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'aktif_web_push' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'dibuat_pada' => ['type' => 'DATETIME'],
            'diubah_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['pengguna_id', 'workspace_id', 'kode_notifikasi'], 'uq_preferensi_pengguna_workspace_jenis');
        $this->forge->addForeignKey('pengguna_id', 'pengguna', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('workspace_id', 'workspace', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('preferensi_notifikasi', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        // Hapus tabel dari relasi anak ke induk.
        $this->forge->dropTable('preferensi_notifikasi', true);
        $this->forge->dropTable('langganan_push', true);
        $this->forge->dropTable('riwayat_notifikasi', true);
        $this->forge->dropTable('antrean_notifikasi', true);
        $this->forge->dropTable('notifikasi', true);
    }
}
