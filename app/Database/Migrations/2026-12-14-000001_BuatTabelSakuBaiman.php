<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Membuat struktur tabel modul Saku Baiman di database ATLAS.
 * Migration ini hanya membuat struktur, tidak mengimpor atau mengubah data.
 */
class BuatTabelSakuBaiman extends Migration
{
    private array $opsi = ['ENGINE' => 'InnoDB', 'CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'];

    public function up()
    {
        $id = ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true];
        $dt = ['type' => 'DATETIME', 'null' => true];

        $this->buat('categories', [
            'id'=>$id, 'name'=>['type'=>'VARCHAR','constraint'=>120],
            'type'=>['type'=>'ENUM','constraint'=>['income','expense']],
            'description'=>['type'=>'VARCHAR','constraint'=>255,'null'=>true],
            'is_active'=>['type'=>'TINYINT','constraint'=>1,'default'=>1],
            'sort_order'=>['type'=>'INT','default'=>0], 'created_at'=>$dt, 'updated_at'=>$dt,
        ], [['type','is_active']]);

        $this->buat('subcategories', [
            'id'=>$id, 'category_id'=>['type'=>'BIGINT','unsigned'=>true],
            'name'=>['type'=>'VARCHAR','constraint'=>120],
            'description'=>['type'=>'VARCHAR','constraint'=>255,'null'=>true],
            'is_active'=>['type'=>'TINYINT','constraint'=>1,'default'=>1],
            'sort_order'=>['type'=>'INT','default'=>0], 'created_at'=>$dt, 'updated_at'=>$dt,
        ], [['category_id','is_active']], [], [
            ['category_id','categories','id','RESTRICT','RESTRICT'],
        ]);

        $this->buat('transactions', [
            'id'=>$id, 'type'=>['type'=>'ENUM','constraint'=>['income','expense']],
            'transaction_date'=>['type'=>'DATE'], 'description'=>['type'=>'VARCHAR','constraint'=>255],
            'total_amount'=>['type'=>'DECIMAL','constraint'=>'16,2','default'=>0.00],
            'notes'=>['type'=>'TEXT','null'=>true],
            'receipt_path'=>['type'=>'VARCHAR','constraint'=>255,'null'=>true],
            'receipt_original_name'=>['type'=>'VARCHAR','constraint'=>255,'null'=>true],
            'source'=>['type'=>'ENUM','constraint'=>['manual','recurring'],'default'=>'manual'],
            'recurring_occurrence_id'=>['type'=>'BIGINT','unsigned'=>true,'null'=>true],
            'created_by'=>['type'=>'BIGINT','unsigned'=>true,'null'=>true],
            'created_at'=>$dt, 'updated_at'=>$dt,
        ], [['transaction_date','type'], 'source']);

        $this->buat('transaction_items', [
            'id'=>$id, 'transaction_id'=>['type'=>'BIGINT','unsigned'=>true],
            'category_id'=>['type'=>'BIGINT','unsigned'=>true],
            'subcategory_id'=>['type'=>'BIGINT','unsigned'=>true,'null'=>true],
            'category_name_snapshot'=>['type'=>'VARCHAR','constraint'=>120,'null'=>true],
            'subcategory_name_snapshot'=>['type'=>'VARCHAR','constraint'=>120,'null'=>true],
            'item_name'=>['type'=>'VARCHAR','constraint'=>180],
            'amount'=>['type'=>'DECIMAL','constraint'=>'16,2'],
            'notes'=>['type'=>'VARCHAR','constraint'=>255,'null'=>true], 'created_at'=>$dt,
        ], ['transaction_id','category_id','subcategory_id'], [], [
            ['transaction_id','transactions','id','CASCADE','RESTRICT'],
            ['category_id','categories','id','RESTRICT','RESTRICT'],
            ['subcategory_id','subcategories','id','RESTRICT','RESTRICT'],
        ]);

        $this->buat('budgets', [
            'id'=>$id, 'subcategory_id'=>['type'=>'BIGINT','unsigned'=>true],
            'budget_year'=>['type'=>'SMALLINT','unsigned'=>true],
            'budget_month'=>['type'=>'TINYINT','unsigned'=>true],
            'amount'=>['type'=>'DECIMAL','constraint'=>'16,2','default'=>0.00],
            'category_name_snapshot'=>['type'=>'VARCHAR','constraint'=>120,'null'=>true],
            'subcategory_name_snapshot'=>['type'=>'VARCHAR','constraint'=>120,'null'=>true],
            'created_at'=>$dt, 'updated_at'=>$dt,
        ], [], [['subcategory_id','budget_year','budget_month']], [
            ['subcategory_id','subcategories','id','RESTRICT','RESTRICT'],
        ]);

        $this->buat('savings_movements', [
            'id'=>$id, 'movement_date'=>['type'=>'DATE'],
            'direction'=>['type'=>'ENUM','constraint'=>['in','out']],
            'amount'=>['type'=>'DECIMAL','constraint'=>'16,2'],
            'description'=>['type'=>'VARCHAR','constraint'=>180],
            'created_by'=>['type'=>'BIGINT','unsigned'=>true,'null'=>true],
            'created_at'=>$dt, 'updated_at'=>$dt,
        ], [['movement_date','direction']]);

        $kolomRutin = [
            'id'=>$id, 'title'=>['type'=>'VARCHAR','constraint'=>180],
            'category_id'=>['type'=>'BIGINT','unsigned'=>true],
            'subcategory_id'=>['type'=>'BIGINT','unsigned'=>true],
            'default_amount'=>['type'=>'DECIMAL','constraint'=>'16,2'],
            'frequency'=>['type'=>'ENUM','constraint'=>['monthly'],'default'=>'monthly'],
            'due_day'=>['type'=>'TINYINT','unsigned'=>true,'default'=>1],
            'start_date'=>['type'=>'DATE'], 'end_date'=>['type'=>'DATE','null'=>true],
            'is_active'=>['type'=>'TINYINT','constraint'=>1,'default'=>1],
            'notes'=>['type'=>'TEXT','null'=>true], 'created_at'=>$dt, 'updated_at'=>$dt,
        ];
        $this->buat('recurring_incomes', $kolomRutin, [['is_active','start_date','end_date'], ['category_id','subcategory_id']], [], [\n            ['category_id','categories','id','RESTRICT','RESTRICT'],\n            ['subcategory_id','subcategories','id','RESTRICT','RESTRICT'],\n        ]);
        $this->buat('recurring_expenses', $kolomRutin, [['is_active','start_date','end_date'], 'category_id', 'subcategory_id'], [], [\n            ['category_id','categories','id','RESTRICT','RESTRICT'],\n            ['subcategory_id','subcategories','id','RESTRICT','RESTRICT'],\n        ]);

        $this->buat('recurring_income_occurrences', [
            'id'=>$id, 'recurring_income_id'=>['type'=>'BIGINT','unsigned'=>true],
            'period'=>['type'=>'CHAR','constraint'=>7], 'due_date'=>['type'=>'DATE'],
            'amount'=>['type'=>'DECIMAL','constraint'=>'16,2'],
            'actual_amount'=>['type'=>'DECIMAL','constraint'=>'16,2','null'=>true],
            'status'=>['type'=>'ENUM','constraint'=>['pending','received','skipped'],'default'=>'pending'],
            'transaction_id'=>['type'=>'BIGINT','unsigned'=>true,'null'=>true],
            'received_at'=>$dt, 'created_at'=>$dt,
        ], [['period','status'],'transaction_id'], [['recurring_income_id','period']], [
            ['recurring_income_id','recurring_incomes','id','RESTRICT','RESTRICT'],
            ['transaction_id','transactions','id','RESTRICT','RESTRICT'],
        ]);

        $this->buat('recurring_occurrences', [
            'id'=>$id, 'recurring_expense_id'=>['type'=>'BIGINT','unsigned'=>true],
            'period'=>['type'=>'CHAR','constraint'=>7], 'due_date'=>['type'=>'DATE'],
            'amount'=>['type'=>'DECIMAL','constraint'=>'16,2'],
            'actual_amount'=>['type'=>'DECIMAL','constraint'=>'16,2','null'=>true],
            'status'=>['type'=>'ENUM','constraint'=>['unpaid','paid','skipped'],'default'=>'unpaid'],
            'transaction_id'=>['type'=>'BIGINT','unsigned'=>true,'null'=>true],
            'paid_at'=>$dt, 'created_at'=>$dt,
        ], [['period','status'],'transaction_id'], [['recurring_expense_id','period']], [
            ['recurring_expense_id','recurring_expenses','id','RESTRICT','RESTRICT'],
            ['transaction_id','transactions','id','RESTRICT','RESTRICT'],
        ]);

        // Dua tabel rekening memakai nama tabel yang memang dipanggil Controller.
        $this->buat('ft_accounts', [
            'id'=>$id, 'name'=>['type'=>'VARCHAR','constraint'=>40],
            'balance'=>['type'=>'DECIMAL','constraint'=>'18,2','default'=>0.00],
            'sort_order'=>['type'=>'INT','default'=>0], 'created_at'=>$dt, 'updated_at'=>$dt,
        ], ['sort_order'], [['name']]);

        $this->buat('ft_real_storage_locations', [
            'id'=>['type'=>'INT','unsigned'=>true,'auto_increment'=>true],
            'name'=>['type'=>'VARCHAR','constraint'=>40],
            'balance'=>['type'=>'DECIMAL','constraint'=>'18,2','default'=>0.00],
            'sort_order'=>['type'=>'INT','default'=>0], 'created_at'=>$dt, 'updated_at'=>$dt,
        ], [['sort_order','id']]);

        $this->buat('reconciliations', [
            'id'=>$id, 'checked_at'=>['type'=>'DATETIME'],
            'application_period'=>['type'=>'CHAR','constraint'=>7],
            'application_cash_balance'=>['type'=>'DECIMAL','constraint'=>'18,2','default'=>0.00],
            'application_account_balance'=>['type'=>'DECIMAL','constraint'=>'18,2','default'=>0.00],
            'total_app_balance'=>['type'=>'DECIMAL','constraint'=>'18,2','default'=>0.00],
            'total_real_balance'=>['type'=>'DECIMAL','constraint'=>'18,2','default'=>0.00],
            'total_difference'=>['type'=>'DECIMAL','constraint'=>'18,2','default'=>0.00],
            'status'=>['type'=>'VARCHAR','constraint'=>20],
            'created_by'=>['type'=>'BIGINT','null'=>true], 'created_at'=>['type'=>'DATETIME'],
        ]);

        $this->buat('reconciliation_details', [
            'id'=>$id, 'reconciliation_id'=>['type'=>'BIGINT','unsigned'=>true],
            'source_name'=>['type'=>'VARCHAR','constraint'=>60],
            'real_balance'=>['type'=>'DECIMAL','constraint'=>'18,2','default'=>0.00],
            'created_at'=>['type'=>'DATETIME'],
        ], ['reconciliation_id']);

        $this->buat('book_closings', [
            'id'=>$id, 'period'=>['type'=>'CHAR','constraint'=>7],
            'note'=>['type'=>'VARCHAR','constraint'=>255,'null'=>true],
            'closed_by'=>['type'=>'BIGINT','unsigned'=>true,'null'=>true],
            'closed_at'=>['type'=>'DATETIME'],
            'reopened_by'=>['type'=>'BIGINT','unsigned'=>true,'null'=>true],
            'reopened_at'=>$dt,
        ], [], [['period']]);

        // Tidak memakai FK ke tabel pengguna Saku Baiman; ATLAS mengelola autentikasi sendiri.
        $this->buat('audit_logs', [
            'id'=>$id, 'user_id'=>['type'=>'BIGINT','unsigned'=>true,'null'=>true],
            'username_snapshot'=>['type'=>'VARCHAR','constraint'=>40],
            'action'=>['type'=>'VARCHAR','constraint'=>80],
            'entity_type'=>['type'=>'VARCHAR','constraint'=>80],
            'entity_id'=>['type'=>'BIGINT','unsigned'=>true,'null'=>true],
            'details'=>['type'=>'LONGTEXT','null'=>true],
            'ip_address'=>['type'=>'VARCHAR','constraint'=>45,'null'=>true],
            'user_agent'=>['type'=>'VARCHAR','constraint'=>255,'null'=>true],
            'created_at'=>['type'=>'DATETIME'],
        ], ['created_at', ['entity_type','entity_id'], 'username_snapshot']);
    }

    public function down()
    {
        $tabel = [
            'audit_logs','book_closings','reconciliation_details','reconciliations',
            'ft_real_storage_locations','ft_accounts','recurring_occurrences',
            'recurring_income_occurrences','recurring_expenses','recurring_incomes',
            'savings_movements','budgets','transaction_items','transactions',
            'subcategories','categories',
        ];
        foreach ($tabel as $nama) {
            $this->forge->dropTable($nama, true);
        }
    }

    private function buat(string $nama, array $kolom, array $indeks = [], array $unik = [], array $relasi = []): void
    {
        $this->forge->addField($kolom);
        $this->forge->addKey('id', true);
        foreach ($indeks as $key) {
            $this->forge->addKey($key);
        }
        foreach ($unik as $key) {
            $this->forge->addUniqueKey($key);
        }
        foreach ($relasi as [$kolomAsal,$tabelTujuan,$kolomTujuan,$hapus,$ubah]) {
            $this->forge->addForeignKey($kolomAsal,$tabelTujuan,$kolomTujuan,$hapus,$ubah);
        }
        // Gagal jika tabel sudah ada agar struktur yang bentrok tidak terlewati diam-diam.
        $this->forge->createTable($nama, false, $this->opsi);
    }
}
