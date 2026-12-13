<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Membuat struktur modul Keuangan dan Belanja HOME hasil adaptasi Saku Baiman.
 *
 * Catatan:
 * - Seluruh data historis akan dimiliki akun pemilik pada workspace HOME.
 * - Tabel Saving OFFICE tidak disentuh oleh migration ini.
 * - Migration hanya membuat struktur; tidak mengimpor atau mengubah data sumber.
 */
class BuatModulKeuanganHome extends Migration
{
    public function up()
    {
        $sql = [
            "CREATE TABLE home_keuangan_kategori (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                nama VARCHAR(120) NOT NULL,
                jenis ENUM('pemasukan','pengeluaran') NOT NULL,
                keterangan VARCHAR(255) NULL,
                status_aktif TINYINT(1) NOT NULL DEFAULT 1,
                urutan INT NOT NULL DEFAULT 0,
                dibuat_pada DATETIME NULL,
                diperbarui_pada DATETIME NULL,
                PRIMARY KEY (id),
                KEY idx_home_kategori_pemilik (pengguna_id, workspace_id),
                CONSTRAINT fk_home_kategori_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_kategori_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE home_keuangan_subkategori (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                kategori_id BIGINT UNSIGNED NOT NULL,
                nama VARCHAR(120) NOT NULL,
                keterangan VARCHAR(255) NULL,
                status_aktif TINYINT(1) NOT NULL DEFAULT 1,
                urutan INT NOT NULL DEFAULT 0,
                dibuat_pada DATETIME NULL,
                diperbarui_pada DATETIME NULL,
                PRIMARY KEY (id),
                KEY idx_home_subkategori_pemilik (pengguna_id, workspace_id),
                KEY idx_home_subkategori_kategori (kategori_id),
                CONSTRAINT fk_home_subkategori_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_subkategori_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_subkategori_kategori FOREIGN KEY (kategori_id) REFERENCES home_keuangan_kategori(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE home_keuangan_transaksi (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                jenis ENUM('pemasukan','pengeluaran') NOT NULL,
                tanggal_transaksi DATE NOT NULL,
                deskripsi VARCHAR(255) NOT NULL,
                total_jumlah DECIMAL(16,2) NOT NULL DEFAULT 0.00,
                catatan TEXT NULL,
                bukti_path VARCHAR(255) NULL,
                bukti_nama_asli VARCHAR(255) NULL,
                sumber ENUM('manual','berkala') NOT NULL DEFAULT 'manual',
                jadwal_pengeluaran_id BIGINT UNSIGNED NULL,
                dibuat_oleh BIGINT UNSIGNED NULL,
                dibuat_pada DATETIME NULL,
                diperbarui_pada DATETIME NULL,
                PRIMARY KEY (id),
                KEY idx_home_transaksi_pemilik_tanggal (pengguna_id, workspace_id, tanggal_transaksi),
                KEY idx_home_transaksi_jenis (jenis),
                CONSTRAINT fk_home_transaksi_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_transaksi_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_transaksi_dibuat_oleh FOREIGN KEY (dibuat_oleh) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE home_keuangan_rincian_transaksi (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                transaksi_id BIGINT UNSIGNED NOT NULL,
                kategori_id BIGINT UNSIGNED NOT NULL,
                subkategori_id BIGINT UNSIGNED NULL,
                snapshot_nama_kategori VARCHAR(120) NULL,
                snapshot_nama_subkategori VARCHAR(120) NULL,
                nama_item VARCHAR(180) NOT NULL,
                jumlah DECIMAL(16,2) NOT NULL,
                catatan VARCHAR(255) NULL,
                dibuat_pada DATETIME NULL,
                PRIMARY KEY (id),
                KEY idx_home_rincian_pemilik (pengguna_id, workspace_id),
                KEY idx_home_rincian_transaksi (transaksi_id),
                KEY idx_home_rincian_kategori (kategori_id),
                KEY idx_home_rincian_subkategori (subkategori_id),
                CONSTRAINT fk_home_rincian_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_rincian_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_rincian_transaksi FOREIGN KEY (transaksi_id) REFERENCES home_keuangan_transaksi(id) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT fk_home_rincian_kategori FOREIGN KEY (kategori_id) REFERENCES home_keuangan_kategori(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_rincian_subkategori FOREIGN KEY (subkategori_id) REFERENCES home_keuangan_subkategori(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE home_keuangan_anggaran (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                subkategori_id BIGINT UNSIGNED NOT NULL,
                tahun_anggaran SMALLINT UNSIGNED NOT NULL,
                bulan_anggaran TINYINT UNSIGNED NOT NULL,
                jumlah DECIMAL(16,2) NOT NULL DEFAULT 0.00,
                snapshot_nama_kategori VARCHAR(120) NULL,
                snapshot_nama_subkategori VARCHAR(120) NULL,
                dibuat_pada DATETIME NULL,
                diperbarui_pada DATETIME NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_home_anggaran_periode (pengguna_id, workspace_id, subkategori_id, tahun_anggaran, bulan_anggaran),
                KEY idx_home_anggaran_periode (pengguna_id, workspace_id, tahun_anggaran, bulan_anggaran),
                CONSTRAINT fk_home_anggaran_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_anggaran_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_anggaran_subkategori FOREIGN KEY (subkategori_id) REFERENCES home_keuangan_subkategori(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE home_keuangan_rekening (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                nama VARCHAR(40) NOT NULL,
                saldo DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                urutan INT NOT NULL DEFAULT 0,
                dibuat_pada DATETIME NULL,
                diperbarui_pada DATETIME NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_home_rekening_nama (pengguna_id, workspace_id, nama),
                CONSTRAINT fk_home_rekening_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_rekening_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE home_keuangan_lokasi_saldo_riil (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                nama VARCHAR(40) NOT NULL,
                saldo DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                urutan INT NOT NULL DEFAULT 0,
                dibuat_pada DATETIME NULL,
                diperbarui_pada DATETIME NULL,
                PRIMARY KEY (id),
                CONSTRAINT fk_home_lokasi_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_lokasi_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE home_keuangan_mutasi_tabungan (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                tanggal_mutasi DATE NOT NULL,
                arah ENUM('masuk','keluar') NOT NULL,
                jumlah DECIMAL(16,2) NOT NULL,
                deskripsi VARCHAR(180) NOT NULL,
                dibuat_oleh BIGINT UNSIGNED NULL,
                dibuat_pada DATETIME NULL,
                diperbarui_pada DATETIME NULL,
                PRIMARY KEY (id),
                KEY idx_home_mutasi_tanggal (pengguna_id, workspace_id, tanggal_mutasi),
                CONSTRAINT fk_home_mutasi_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_mutasi_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_mutasi_dibuat_oleh FOREIGN KEY (dibuat_oleh) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE home_keuangan_emas (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                jenis ENUM('logam_mulia','perhiasan') NOT NULL,
                merek VARCHAR(120) NOT NULL,
                berat_gram DECIMAL(12,3) NOT NULL,
                tanggal_pembelian DATE NOT NULL,
                harga_pembelian DECIMAL(16,2) NOT NULL,
                catatan TEXT NULL,
                dibuat_oleh BIGINT UNSIGNED NULL,
                dibuat_pada DATETIME NULL,
                diperbarui_pada DATETIME NULL,
                PRIMARY KEY (id),
                KEY idx_home_emas_tanggal (pengguna_id, workspace_id, tanggal_pembelian),
                CONSTRAINT fk_home_emas_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_emas_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_emas_dibuat_oleh FOREIGN KEY (dibuat_oleh) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE home_keuangan_pengeluaran_berkala (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                judul VARCHAR(180) NOT NULL,
                kategori_id BIGINT UNSIGNED NOT NULL,
                subkategori_id BIGINT UNSIGNED NOT NULL,
                nominal_default DECIMAL(16,2) NOT NULL,
                frekuensi ENUM('bulanan') NOT NULL DEFAULT 'bulanan',
                tanggal_jatuh_tempo TINYINT UNSIGNED NOT NULL DEFAULT 1,
                tanggal_mulai DATE NOT NULL,
                tanggal_akhir DATE NULL,
                status_aktif TINYINT(1) NOT NULL DEFAULT 1,
                catatan TEXT NULL,
                dibuat_pada DATETIME NULL,
                diperbarui_pada DATETIME NULL,
                PRIMARY KEY (id),
                KEY idx_home_pengeluaran_berkala_pemilik (pengguna_id, workspace_id),
                CONSTRAINT fk_home_pengeluaran_berkala_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_pengeluaran_berkala_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_pengeluaran_berkala_kategori FOREIGN KEY (kategori_id) REFERENCES home_keuangan_kategori(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_pengeluaran_berkala_subkategori FOREIGN KEY (subkategori_id) REFERENCES home_keuangan_subkategori(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE home_keuangan_pemasukan_berkala (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                judul VARCHAR(180) NOT NULL,
                kategori_id BIGINT UNSIGNED NOT NULL,
                subkategori_id BIGINT UNSIGNED NOT NULL,
                nominal_default DECIMAL(16,2) NOT NULL,
                frekuensi ENUM('bulanan') NOT NULL DEFAULT 'bulanan',
                tanggal_jatuh_tempo TINYINT UNSIGNED NOT NULL DEFAULT 1,
                tanggal_mulai DATE NOT NULL,
                tanggal_akhir DATE NULL,
                status_aktif TINYINT(1) NOT NULL DEFAULT 1,
                catatan TEXT NULL,
                dibuat_pada DATETIME NULL,
                diperbarui_pada DATETIME NULL,
                PRIMARY KEY (id),
                KEY idx_home_pemasukan_berkala_pemilik (pengguna_id, workspace_id),
                CONSTRAINT fk_home_pemasukan_berkala_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_pemasukan_berkala_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_pemasukan_berkala_kategori FOREIGN KEY (kategori_id) REFERENCES home_keuangan_kategori(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_pemasukan_berkala_subkategori FOREIGN KEY (subkategori_id) REFERENCES home_keuangan_subkategori(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE home_keuangan_jadwal_pengeluaran (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                pengeluaran_berkala_id BIGINT UNSIGNED NOT NULL,
                periode CHAR(7) NOT NULL,
                tanggal_jatuh_tempo DATE NOT NULL,
                nominal DECIMAL(16,2) NOT NULL,
                nominal_aktual DECIMAL(16,2) NULL,
                status ENUM('belum_dibayar','dibayar','dilewati') NOT NULL DEFAULT 'belum_dibayar',
                transaksi_id BIGINT UNSIGNED NULL,
                dibayar_pada DATETIME NULL,
                dibuat_pada DATETIME NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_home_jadwal_pengeluaran (pengeluaran_berkala_id, periode),
                KEY idx_home_jadwal_pengeluaran_pemilik (pengguna_id, workspace_id, periode),
                CONSTRAINT fk_home_jadwal_pengeluaran_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_jadwal_pengeluaran_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_jadwal_pengeluaran_master FOREIGN KEY (pengeluaran_berkala_id) REFERENCES home_keuangan_pengeluaran_berkala(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_jadwal_pengeluaran_transaksi FOREIGN KEY (transaksi_id) REFERENCES home_keuangan_transaksi(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE home_keuangan_jadwal_pemasukan (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                pemasukan_berkala_id BIGINT UNSIGNED NOT NULL,
                periode CHAR(7) NOT NULL,
                tanggal_jatuh_tempo DATE NOT NULL,
                nominal DECIMAL(16,2) NOT NULL,
                nominal_aktual DECIMAL(16,2) NULL,
                status ENUM('menunggu','diterima','dilewati') NOT NULL DEFAULT 'menunggu',
                transaksi_id BIGINT UNSIGNED NULL,
                diterima_pada DATETIME NULL,
                dibuat_pada DATETIME NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_home_jadwal_pemasukan (pemasukan_berkala_id, periode),
                KEY idx_home_jadwal_pemasukan_pemilik (pengguna_id, workspace_id, periode),
                CONSTRAINT fk_home_jadwal_pemasukan_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_jadwal_pemasukan_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_jadwal_pemasukan_master FOREIGN KEY (pemasukan_berkala_id) REFERENCES home_keuangan_pemasukan_berkala(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_jadwal_pemasukan_transaksi FOREIGN KEY (transaksi_id) REFERENCES home_keuangan_transaksi(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE home_keuangan_penutupan_buku (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                periode CHAR(7) NOT NULL,
                catatan VARCHAR(255) NULL,
                ditutup_oleh BIGINT UNSIGNED NULL,
                ditutup_pada DATETIME NOT NULL,
                dibuka_oleh BIGINT UNSIGNED NULL,
                dibuka_pada DATETIME NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_home_penutupan_periode (pengguna_id, workspace_id, periode),
                CONSTRAINT fk_home_penutupan_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_penutupan_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_penutupan_ditutup_oleh FOREIGN KEY (ditutup_oleh) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_penutupan_dibuka_oleh FOREIGN KEY (dibuka_oleh) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE home_keuangan_rekonsiliasi (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                diperiksa_pada DATETIME NOT NULL,
                periode_aplikasi CHAR(7) NOT NULL,
                saldo_kas_aplikasi DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                saldo_rekening_aplikasi DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                total_saldo_aplikasi DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                total_saldo_riil DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                total_selisih DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                status VARCHAR(20) NOT NULL,
                dibuat_oleh BIGINT UNSIGNED NULL,
                dibuat_pada DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_home_rekonsiliasi_pemilik (pengguna_id, workspace_id, diperiksa_pada),
                CONSTRAINT fk_home_rekonsiliasi_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_rekonsiliasi_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE home_keuangan_rincian_rekonsiliasi (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                rekonsiliasi_id BIGINT UNSIGNED NOT NULL,
                nama_sumber VARCHAR(60) NOT NULL,
                saldo_riil DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                dibuat_pada DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_home_rincian_rekonsiliasi (rekonsiliasi_id),
                CONSTRAINT fk_home_rincian_rekonsiliasi_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_rincian_rekonsiliasi_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE home_belanja_produk (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                nama VARCHAR(100) NOT NULL,
                kuantitas_default DECIMAL(12,3) NOT NULL DEFAULT 0.000,
                satuan VARCHAR(30) NOT NULL,
                harga_default DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                status_aktif TINYINT(1) NOT NULL DEFAULT 1,
                urutan INT NOT NULL DEFAULT 0,
                dibuat_pada DATETIME NULL,
                diperbarui_pada DATETIME NULL,
                PRIMARY KEY (id),
                KEY idx_home_belanja_produk_pemilik (pengguna_id, workspace_id),
                CONSTRAINT fk_home_belanja_produk_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_belanja_produk_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE home_belanja_periode (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                periode CHAR(7) NOT NULL,
                dibuat_pada DATETIME NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_home_belanja_periode (pengguna_id, workspace_id, periode),
                CONSTRAINT fk_home_belanja_periode_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_belanja_periode_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE home_belanja_item (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                periode_id INT UNSIGNED NOT NULL,
                produk_id INT UNSIGNED NULL,
                nama_produk VARCHAR(100) NOT NULL,
                kuantitas_default DECIMAL(12,3) NOT NULL DEFAULT 0.000,
                kuantitas DECIMAL(12,3) NOT NULL DEFAULT 0.000,
                satuan VARCHAR(30) NOT NULL,
                harga_estimasi DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                sudah_dibeli TINYINT(1) NOT NULL DEFAULT 0,
                urutan INT NOT NULL DEFAULT 0,
                dibuat_pada DATETIME NULL,
                diperbarui_pada DATETIME NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_home_belanja_item_produk (periode_id, produk_id),
                KEY idx_home_belanja_item_pemilik (pengguna_id, workspace_id),
                CONSTRAINT fk_home_belanja_item_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_belanja_item_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_belanja_item_periode FOREIGN KEY (periode_id) REFERENCES home_belanja_periode(id) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT fk_home_belanja_item_produk FOREIGN KEY (produk_id) REFERENCES home_belanja_produk(id) ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE home_log_aktivitas_keuangan (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                pengguna_id BIGINT UNSIGNED NOT NULL,
                workspace_id INT UNSIGNED NOT NULL,
                nama_pengguna_snapshot VARCHAR(40) NOT NULL,
                tindakan VARCHAR(80) NOT NULL,
                jenis_entitas VARCHAR(80) NOT NULL,
                entitas_id BIGINT UNSIGNED NULL,
                rincian LONGTEXT NULL,
                alamat_ip VARCHAR(45) NULL,
                agen_pengguna VARCHAR(255) NULL,
                dibuat_pada DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_home_log_pemilik_waktu (pengguna_id, workspace_id, dibuat_pada),
                CONSTRAINT fk_home_log_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT fk_home_log_workspace FOREIGN KEY (workspace_id) REFERENCES workspace(id) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ];

        foreach ($sql as $perintah) {
            $this->db->query($perintah);
        }
    }

    public function down()
    {
        $tabel = [
            'home_log_aktivitas_keuangan',
            'home_belanja_item',
            'home_belanja_periode',
            'home_belanja_produk',
            'home_keuangan_rincian_rekonsiliasi',
            'home_keuangan_rekonsiliasi',
            'home_keuangan_penutupan_buku',
            'home_keuangan_jadwal_pemasukan',
            'home_keuangan_jadwal_pengeluaran',
            'home_keuangan_pemasukan_berkala',
            'home_keuangan_pengeluaran_berkala',
            'home_keuangan_emas',
            'home_keuangan_mutasi_tabungan',
            'home_keuangan_lokasi_saldo_riil',
            'home_keuangan_rekening',
            'home_keuangan_anggaran',
            'home_keuangan_rincian_transaksi',
            'home_keuangan_transaksi',
            'home_keuangan_subkategori',
            'home_keuangan_kategori',
        ];

        foreach ($tabel as $nama) {
            $this->forge->dropTable($nama, true);
        }
    }
}
