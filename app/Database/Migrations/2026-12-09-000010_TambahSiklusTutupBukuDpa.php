<?php

namespace App\\Database\\Migrations;

use CodeIgniter\\Database\\Migration;

class TambahSiklusTutupBukuDpa extends Migration
{
    public function up()
    {
        $this->forge->addColumn('dpa', [
            'status_siklus' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'BERJALAN', 'after' => 'status_aktif'],
            'ditutup_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'ditutup_pada' => ['type' => 'DATETIME', 'null' => true],
            'alasan_tutup_buku' => ['type' => 'TEXT', 'null' => true],
        ]);
        $this->db->query('ALTER TABLE dpa ADD INDEX idx_dpa_siklus_tahun (workspace_id, status_siklus, tahun_anggaran)');
        $this->db->query('ALTER TABLE dpa ADD CONSTRAINT fk_dpa_ditutup_oleh FOREIGN KEY (ditutup_oleh) REFERENCES pengguna(id) ON UPDATE CASCADE ON DELETE SET NULL');
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'dpa_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'status_sebelumnya' => ['type' => 'VARCHAR', 'constraint' => 20],
            'status_baru' => ['type' => 'VARCHAR', 'constraint' => 20],
            'alasan' => ['type' => 'TEXT'],
            'dilakukan_oleh' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['dpa_id', 'dibuat_pada']);
        $this->forge->addForeignKey('dpa_id', 'dpa', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('dilakukan_oleh', 'pengguna', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('dpa_siklus_riwayat', true, ['ENGINE' => 'InnoDB']);
        $this->db->query("UPDATE dpa SET status_siklus = 'BELUM_TUTUP_BUKU' WHERE tahun_anggaran < YEAR(CURDATE()) AND status_siklus = 'BERJALAN'");
        $workspace = $this->db->table('workspace')->select('id')->where('kode_workspace', 'OFFICE')->get()->getRowArray();
        if ($workspace) {
            $ada = $this->db->table('hak_akses')->where('workspace_id', $workspace['id'])->where('kode_hak_akses', 'realisasi.tutup_buku')->countAllResults();
            if (!$ada) $this->db->table('hak_akses')->insert([
                'workspace_id' => $workspace['id'], 'kode_hak_akses' => 'realisasi.tutup_buku',
                'nama_hak_akses' => 'Menutup Buku DPA', 'modul' => 'Realisasi Keuangan',
                'deskripsi' => 'Menutup siklus DPA dan memindahkannya ke arsip baca-saja.',
                'urutan' => 85, 'dibuat_pada' => date('Y-m-d H:i:s'),
            ]);
            $this->db->query("INSERT INTO peran_hak_akses (peran_id, hak_akses_id, dibuat_pada) SELECT p.peran_id, h_baru.id, NOW() FROM peran_hak_akses p JOIN hak_akses h_lama ON h_lama.id = p.hak_akses_id JOIN hak_akses h_baru ON h_baru.workspace_id = h_lama.workspace_id AND h_baru.kode_hak_akses = 'realisasi.tutup_buku' WHERE h_lama.workspace_id = " . (int) $workspace['id'] . " AND h_lama.kode_hak_akses = 'realisasi.ubah' AND NOT EXISTS (SELECT 1 FROM peran_hak_akses x WHERE x.peran_id = p.peran_id AND x.hak_akses_id = h_baru.id)");
        }
    }

    public function down()
    {
        $workspace = $this->db->table('workspace')->select('id')->where('kode_workspace', 'OFFICE')->get()->getRowArray();
        if ($workspace) $this->db->table('hak_akses')->where('workspace_id', $workspace['id'])->where('kode_hak_akses', 'realisasi.tutup_buku')->delete();
        $this->db->query("UPDATE dpa SET status_siklus = 'BERJALAN' WHERE status_siklus = 'BELUM_TUTUP_BUKU'");
        $this->forge->dropTable('dpa_siklus_riwayat', true);
        $this->db->query('ALTER TABLE dpa DROP FOREIGN KEY fk_dpa_ditutup_oleh');
        $this->db->query('ALTER TABLE dpa DROP INDEX idx_dpa_siklus_tahun');
        $this->forge->dropColumn('dpa', ['status_siklus', 'ditutup_oleh', 'ditutup_pada', 'alasan_tutup_buku']);
    }
}
