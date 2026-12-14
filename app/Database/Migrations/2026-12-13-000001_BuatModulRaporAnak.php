<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Struktur data Modul Rapor Anak pada workspace HOME.
 * Migration ini hanya menyiapkan tabel dan tidak mengubah data modul lain.
 */
class BuatModulRaporAnak extends Migration
{
    public function up()
    {
        $sql = [
            "CREATE TABLE home_rapor_anak (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                nama_anak VARCHAR(150) NOT NULL,
                jenis_kelamin ENUM('L','P') NULL,
                tanggal_lahir DATE NULL,
                catatan TEXT NULL,
                status_aktif TINYINT(1) NOT NULL DEFAULT 1,
                dibuat_pada DATETIME NULL,
                diperbarui_pada DATETIME NULL,
                PRIMARY KEY (id),
                KEY idx_rapor_anak_pemilik (pengguna_id, workspace_id),
                CONSTRAINT fk_rapor_anak_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_rapor_anak_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE home_rapor_sekolah (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                nama_sekolah VARCHAR(180) NOT NULL,
                jenjang ENUM('PAUD','TK','SD','MI','SMP','MTs','SMA','MA','SMK','LAINNYA') NOT NULL DEFAULT 'LAINNYA',
                alamat VARCHAR(255) NULL,
                status_aktif TINYINT(1) NOT NULL DEFAULT 1,
                dibuat_pada DATETIME NULL,
                diperbarui_pada DATETIME NULL,
                PRIMARY KEY (id),
                KEY idx_rapor_sekolah_pemilik (pengguna_id, workspace_id),
                CONSTRAINT fk_rapor_sekolah_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_rapor_sekolah_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE home_rapor_kelas (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                sekolah_id BIGINT UNSIGNED NOT NULL,
                nama_kelas VARCHAR(100) NOT NULL,
                tingkat VARCHAR(30) NULL,
                status_aktif TINYINT(1) NOT NULL DEFAULT 1,
                dibuat_pada DATETIME NULL,
                diperbarui_pada DATETIME NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_rapor_kelas_sekolah (sekolah_id, nama_kelas),
                KEY idx_rapor_kelas_pemilik (pengguna_id, workspace_id),
                CONSTRAINT fk_rapor_kelas_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_rapor_kelas_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_rapor_kelas_sekolah FOREIGN KEY (sekolah_id) REFERENCES home_rapor_sekolah(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE home_rapor_mata_pelajaran (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                sekolah_id BIGINT UNSIGNED NOT NULL,
                nama_mata_pelajaran VARCHAR(120) NOT NULL,
                kelompok VARCHAR(80) NULL,
                status_aktif TINYINT(1) NOT NULL DEFAULT 1,
                urutan INT NOT NULL DEFAULT 0,
                dibuat_pada DATETIME NULL,
                diperbarui_pada DATETIME NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_rapor_mapel_sekolah (sekolah_id, nama_mata_pelajaran),
                KEY idx_rapor_mapel_pemilik (pengguna_id, workspace_id),
                CONSTRAINT fk_rapor_mapel_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_rapor_mapel_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_rapor_mapel_sekolah FOREIGN KEY (sekolah_id) REFERENCES home_rapor_sekolah(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE home_rapor_tahun_ajaran (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                tahun_mulai SMALLINT UNSIGNED NOT NULL,
                tahun_selesai SMALLINT UNSIGNED NOT NULL,
                label VARCHAR(20) NOT NULL,
                status_aktif TINYINT(1) NOT NULL DEFAULT 1,
                dibuat_pada DATETIME NULL,
                diperbarui_pada DATETIME NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_rapor_tahun_ajaran (pengguna_id, workspace_id, tahun_mulai, tahun_selesai),
                CONSTRAINT fk_rapor_tahun_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_rapor_tahun_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE home_rapor_riwayat_pendidikan (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                anak_id BIGINT UNSIGNED NOT NULL,
                sekolah_id BIGINT UNSIGNED NOT NULL,
                kelas_id BIGINT UNSIGNED NOT NULL,
                tahun_ajaran_id BIGINT UNSIGNED NOT NULL,
                semester ENUM('Ganjil','Genap') NOT NULL,
                tanggal_mulai DATE NULL,
                tanggal_selesai DATE NULL,
                status_aktif TINYINT(1) NOT NULL DEFAULT 1,
                catatan VARCHAR(255) NULL,
                dibuat_pada DATETIME NULL,
                diperbarui_pada DATETIME NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_rapor_riwayat_semester (pengguna_id, workspace_id, anak_id, tahun_ajaran_id, semester),
                KEY idx_rapor_riwayat_anak (anak_id, tahun_ajaran_id, semester),
                KEY idx_rapor_riwayat_pemilik (pengguna_id, workspace_id),
                CONSTRAINT fk_rapor_riwayat_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_rapor_riwayat_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_rapor_riwayat_anak FOREIGN KEY (anak_id) REFERENCES home_rapor_anak(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_rapor_riwayat_sekolah FOREIGN KEY (sekolah_id) REFERENCES home_rapor_sekolah(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_rapor_riwayat_kelas FOREIGN KEY (kelas_id) REFERENCES home_rapor_kelas(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_rapor_riwayat_tahun FOREIGN KEY (tahun_ajaran_id) REFERENCES home_rapor_tahun_ajaran(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE home_rapor (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                riwayat_pendidikan_id BIGINT UNSIGNED NOT NULL,
                jenis_penilaian ENUM('ASAS') NOT NULL DEFAULT 'ASAS',
                tanggal_penilaian DATE NULL,
                catatan TEXT NULL,
                dibuat_pada DATETIME NULL,
                diperbarui_pada DATETIME NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_rapor_jenis_riwayat (riwayat_pendidikan_id, jenis_penilaian),
                KEY idx_rapor_pemilik (pengguna_id, workspace_id),
                CONSTRAINT fk_rapor_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_rapor_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_rapor_riwayat FOREIGN KEY (riwayat_pendidikan_id) REFERENCES home_rapor_riwayat_pendidikan(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE home_rapor_nilai (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                rapor_id BIGINT UNSIGNED NOT NULL,
                mata_pelajaran_id BIGINT UNSIGNED NOT NULL,
                nilai DECIMAL(5,2) NOT NULL,
                catatan VARCHAR(255) NULL,
                dibuat_pada DATETIME NULL,
                diperbarui_pada DATETIME NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_rapor_nilai_mapel (rapor_id, mata_pelajaran_id),
                KEY idx_rapor_nilai_pemilik (pengguna_id, workspace_id),
                CONSTRAINT fk_rapor_nilai_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_rapor_nilai_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_rapor_nilai_rapor FOREIGN KEY (rapor_id) REFERENCES home_rapor(id) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT fk_rapor_nilai_mapel FOREIGN KEY (mata_pelajaran_id) REFERENCES home_rapor_mata_pelajaran(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ];

        foreach ($sql as $perintah) {
            $this->db->query($perintah);
        }
    }

    public function down()
    {
        foreach ([
            'home_rapor_nilai',
            'home_rapor',
            'home_rapor_riwayat_pendidikan',
            'home_rapor_tahun_ajaran',
            'home_rapor_mata_pelajaran',
            'home_rapor_kelas',
            'home_rapor_sekolah',
            'home_rapor_anak',
        ] as $tabel) {
            $this->forge->dropTable($tabel, true);
        }
    }
}
