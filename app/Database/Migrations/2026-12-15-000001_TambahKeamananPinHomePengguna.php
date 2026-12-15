<?php

namespace App\\Database\\Migrations;

use CodeIgniter\\Database\\Migration;

class TambahKeamananPinHomePengguna extends Migration
{
    public function up()
    {
        $this->forge->addColumn('pengguna', [
            'pin_home_hash' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'kata_sandi'],
            'pin_home_gagal' => ['type' => 'TINYINT', 'constraint' => 2, 'unsigned' => true, 'default' => 0, 'after' => 'pin_home_hash'],
            'pin_home_diblokir_sampai' => ['type' => 'DATETIME', 'null' => true, 'after' => 'pin_home_gagal'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('pengguna', ['pin_home_hash', 'pin_home_gagal', 'pin_home_diblokir_sampai']);
    }
}
