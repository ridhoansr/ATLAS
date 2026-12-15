<?php

namespace App\Controllers;

class RekeningKeuanganController extends SakuBaimanController
{
    private const TABLE = 'ft_accounts';
    private const REAL_TABLE = 'ft_real_storage_locations';

    /** Pastikan rekening aplikasi awal tersedia dan migrasikan JSON lama sekali saja. */
    private function ensureAccounts(): void
    {
        $db = $this->db();
        if (! $db->tableExists(self::TABLE)) {
            throw new \RuntimeException('Tabel ft_accounts belum tersedia. Jalankan SQL instalasi rekening terlebih dahulu.');
        }

        if ($db->table(self::TABLE)->countAllResults() > 0) {
            return;
        }

        $defaults = [
            ['name' => 'Cash', 'balance' => 0, 'sort_order' => 1],
            ['name' => 'Mandiri', 'balance' => 0, 'sort_order' => 2],
            ['name' => 'BSI', 'balance' => 0, 'sort_order' => 3],
            ['name' => 'BCA', 'balance' => 0, 'sort_order' => 4],
            ['name' => 'BPD', 'balance' => 0, 'sort_order' => 5],
        ];

        $legacyFile = WRITEPATH . 'rekening_saldo.json';
        if (is_file($legacyFile)) {
            $decoded = json_decode((string) file_get_contents($legacyFile), true);
            if (is_array($decoded) && count($decoded) > 0) {
                $defaults = [];
                foreach ($decoded as $i => $row) {
                    if (! is_array($row) || trim((string) ($row['name'] ?? '')) === '') {
                        continue;
                    }
                    $defaults[] = [
                        'name' => mb_substr(trim(strip_tags((string) $row['name'])), 0, 40),
                        'balance' => is_numeric($row['value'] ?? null) ? (float) $row['value'] : 0,
                        'sort_order' => $i + 1,
                    ];
                }
            }
        }

        if ($defaults) {
            $now = date('Y-m-d H:i:s');
            foreach ($defaults as &$row) {
                $row['created_at'] = $now;
                $row['updated_at'] = $now;
            }
            unset($row);
            $db->table(self::TABLE)->insertBatch($defaults);
        }
    }

    private function currentDashboardBalance(): array
    {
        $db = $this->db();
        $period = date('Y-m');
        $start = $period . '-01';
        $end = date('Y-m-d', strtotime($start . ' +1 month'));

        $income = (float) $db->table('transactions')->selectSum('total_amount', 'total')
            ->where('type', 'income')->where('transaction_date >=', $start)
            ->where('transaction_date <', $end)->get()->getRow('total');
        $expense = (float) $db->table('transactions')->selectSum('total_amount', 'total')
            ->where('type', 'expense')->where('transaction_date >=', $start)
            ->where('transaction_date <', $end)->get()->getRow('total');
        $savingIn = (float) $db->table('savings_movements')->selectSum('amount', 'total')
            ->where('direction', 'in')->where('movement_date >=', $start)
            ->where('movement_date <', $end)->get()->getRow('total');
        $savingOut = (float) $db->table('savings_movements')->selectSum('amount', 'total')
            ->where('direction', 'out')->where('movement_date >=', $start)
            ->where('movement_date <', $end)->get()->getRow('total');

        return [
            'period' => $period,
            'income' => $income,
            'expense' => $expense,
            'balance' => $income - $expense - $savingIn + $savingOut,
        ];
    }

    public function index()
    {
        try {
            $this->ensureAccounts();
        } catch (\Throwable $e) {
            return redirect()->to(site_url('dashboard'))->with('error', $e->getMessage());
        }

        $db = $this->db();
        if (! $db->tableExists(self::REAL_TABLE)) {
            return redirect()->to(site_url('dashboard'))->with('error', 'Tabel saldo riil belum tersedia. Jalankan sql/instalasi_saldo_riil.sql terlebih dahulu.');
        }

        $summary = $this->currentDashboardBalance();
        $accounts = $db->table(self::TABLE)->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
        $realAccounts = $db->table(self::REAL_TABLE)->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
        $totalApp = $summary['balance'] + array_sum(array_column($accounts, 'balance'));
        $totalReal = array_sum(array_column($realAccounts, 'balance'));

        return view('atlas/keuangan-home/rekening/index', [
            'title' => 'Rekening & Rekonsiliasi Saldo',
            'activeMenu' => 'rekening',
            'summary' => $summary,
            'accounts' => $accounts,
            'realAccounts' => $realAccounts,
            'totalApp' => $totalApp,
            'totalReal' => $totalReal,
            'totalDifference' => $totalReal - $totalApp,
        ]);
    }

    /** Simpan kedua kelompok saldo dalam satu transaksi database. */
    public function saveReconciliation()
    {
        try {
            $this->ensureAccounts();
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON(['berhasil' => false, 'pesan' => $e->getMessage(), 'csrf_hash' => csrf_hash()]);
        }

        $db = $this->db();
        if (! $db->tableExists(self::REAL_TABLE)) {
            return $this->response->setStatusCode(500)->setJSON(['berhasil' => false, 'pesan' => 'Tabel saldo riil belum tersedia. Jalankan SQL instalasi terlebih dahulu.', 'csrf_hash' => csrf_hash()]);
        }

        $appNames = $this->request->getPost('app_name');
        $appValues = $this->request->getPost('app_value');
        $realNames = $this->request->getPost('real_name');
        $realValues = $this->request->getPost('real_value');

        $appNames = is_array($appNames) ? $appNames : [];
        $appValues = is_array($appValues) ? $appValues : [];
        $realNames = is_array($realNames) ? $realNames : [];
        $realValues = is_array($realValues) ? $realValues : [];

        $appRows = $this->validateRows($appNames, $appValues, 'Saldo Aplikasi');
        if (isset($appRows['error'])) {
            return $this->response->setStatusCode(422)->setJSON(['berhasil' => false, 'pesan' => $appRows['error'], 'csrf_hash' => csrf_hash()]);
        }
        // Daftar saldo riil bersifat opsional; array kosong berarti belum ada saldo riil yang dicatat.
        $realRows = $this->validateRows($realNames, $realValues, 'Saldo Riil', true);
        if (isset($realRows['error'])) {
            return $this->response->setStatusCode(422)->setJSON(['berhasil' => false, 'pesan' => $realRows['error'], 'csrf_hash' => csrf_hash()]);
        }

        $now = date('Y-m-d H:i:s');
        $db->transBegin();
        try {
            // Perbarui daftar saldo aplikasi dengan struktur dan tabel yang sudah digunakan aplikasi.
            $db->table(self::TABLE)->where('id >', 0)->delete();
            foreach ($appRows as &$row) {
                $row['created_at'] = $now;
                $row['updated_at'] = $now;
            }
            unset($row);
            if ($appRows) {
                $db->table(self::TABLE)->insertBatch($appRows);
            }

            // Saldo riil disimpan terpisah agar tidak bercampur dengan saldo aplikasi.
            $db->table(self::REAL_TABLE)->where('id >', 0)->delete();
            foreach ($realRows as &$row) {
                $row['created_at'] = $now;
                $row['updated_at'] = $now;
            }
            unset($row);
            if ($realRows) {
                $db->table(self::REAL_TABLE)->insertBatch($realRows);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak penyimpanan saldo.');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            return $this->response->setStatusCode(500)->setJSON(['berhasil' => false, 'pesan' => 'Saldo gagal disimpan: ' . $e->getMessage(), 'csrf_hash' => csrf_hash()]);
        }

        try {
            $this->audit('update', 'rekonsiliasi_saldo', null, [
                'jumlah_rekening_aplikasi' => count($appRows),
                'jumlah_tempat_riil' => count($realRows),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Audit rekonsiliasi saldo gagal: ' . $e->getMessage());
        }

        return $this->response->setJSON(['berhasil' => true, 'pesan' => 'Saldo berhasil disimpan otomatis.', 'csrf_hash' => csrf_hash()]);
    }

    /** Validasi baris rekening untuk kedua section. */
    private function validateRows(array $names, array $values, string $label, bool $allowEmpty = false): array
    {
        if (count($names) > 30) {
            return ['error' => $label . ': maksimal 30 field dapat disimpan.'];
        }
        if (count($names) !== count($values)) {
            return ['error' => $label . ': data nama dan nominal tidak cocok.'];
        }

        $rows = [];
        $seen = [];
        foreach ($names as $i => $rawName) {
            $name = trim(strip_tags((string) $rawName));
            $rawValue = trim((string) ($values[$i] ?? ''));
            if ($name === '' || $rawValue === '' || ! is_numeric($rawValue)) {
                return ['error' => $label . ': nama dan nominal setiap field wajib diisi dengan benar.'];
            }
            $key = mb_strtolower($name);
            if (isset($seen[$key])) {
                return ['error' => $label . ': nama tidak boleh duplikat.'];
            }
            $seen[$key] = true;
            $rows[] = [
                'name' => mb_substr($name, 0, 40),
                'balance' => round((float) $rawValue, 2),
                'sort_order' => count($rows) + 1,
            ];
        }

        if (count($rows) < 1 && ! $allowEmpty) {
            return ['error' => $label . ': minimal satu field harus tersedia.'];
        }
        return $rows;
    }

    /** Penyimpanan lama tetap dipertahankan untuk kompatibilitas endpoint sebelumnya. */
    public function save()
    {
        try {
            $this->ensureAccounts();
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $names = $this->request->getPost('account_name');
        $values = $this->request->getPost('account_value');
        $names = is_array($names) ? $names : [];
        $values = is_array($values) ? $values : [];
        $accounts = $this->validateRows($names, $values, 'Saldo Aplikasi');
        if (isset($accounts['error'])) {
            return redirect()->back()->withInput()->with('error', $accounts['error']);
        }

        $db = $this->db();
        $now = date('Y-m-d H:i:s');
        $db->transBegin();
        try {
            $db->table(self::TABLE)->where('id >', 0)->delete();
            foreach ($accounts as &$account) {
                $account['created_at'] = $now;
                $account['updated_at'] = $now;
            }
            unset($account);
            if ($accounts) {
                $db->table(self::TABLE)->insertBatch($accounts);
            }
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak penyimpanan saldo rekening.');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Saldo rekening gagal disimpan: ' . $e->getMessage());
        }

        try {
            $this->audit('update', 'rekening_saldo', null, ['account_count' => count($accounts)]);
        } catch (\Throwable $e) {
            log_message('error', 'Audit rekening gagal: ' . $e->getMessage());
        }
        return redirect()->to(site_url('rekening'))->with('success', 'Saldo rekening berhasil disimpan ke database.');
    }
}
