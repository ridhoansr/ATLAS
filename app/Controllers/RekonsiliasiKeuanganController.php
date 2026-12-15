<?php

namespace App\Controllers;

/**
 * Rekonsiliasi total saldo aplikasi dengan total saldo riil dari beberapa sumber.
 * Controller tambahan; tidak mengubah controller Rekening maupun transaksi.
 */
class RekonsiliasiKeuanganController extends SakuBaimanController
{
    private function currentApplicationTotal(): array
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

        $runningCash = $income - $expense - $savingIn + $savingOut;
        $accounts = $db->table('ft_accounts')->selectSum('balance', 'total')->get()->getRow('total');
        return [
            'period' => $period,
            'cash_balance' => $runningCash,
            'account_balance' => (float) ($accounts ?? 0),
            'total' => $runningCash + (float) ($accounts ?? 0),
        ];
    }

    private function tablesReady(): bool
    {
        return $this->db()->tableExists('reconciliations')
            && $this->db()->tableExists('reconciliation_details');
    }

    public function index()
    {
        if (! $this->tablesReady()) {
            return view('atlas/keuangan-home/rekening/reconciliation', [
                'title' => 'Rekonsiliasi Saldo', 'activeMenu' => 'rekening',
                'tableError' => true, 'application' => $this->currentApplicationTotal(),
                'latest' => null, 'details' => [],
            ]);
        }

        $db = $this->db();
        $latest = $db->table('reconciliations')->orderBy('id', 'DESC')->get()->getRowArray();
        $details = [];
        if ($latest) {
            $details = $db->table('reconciliation_details')
                ->where('reconciliation_id', $latest['id'])->orderBy('id', 'ASC')->get()->getResultArray();
        }

        return view('atlas/keuangan-home/rekening/reconciliation', [
            'title' => 'Rekonsiliasi Saldo', 'activeMenu' => 'rekening',
            'tableError' => false, 'application' => $this->currentApplicationTotal(),
            'latest' => $latest, 'details' => $details,
        ]);
    }

    public function store()
    {
        if (! $this->tablesReady()) {
            return redirect()->to(site_url('rekening/rekonsiliasi'))->with('error', 'Tabel rekonsiliasi belum dibuat. Jalankan SQL instalasi yang disertakan.');
        }

        $names = $this->request->getPost('source_name');
        $values = $this->request->getPost('real_balance');
        $names = is_array($names) ? $names : [];
        $values = is_array($values) ? $values : [];

        if (count($names) < 1 || count($names) > 30 || count($names) !== count($values)) {
            return redirect()->back()->withInput()->with('error', 'Isi minimal satu sumber saldo riil dan maksimal 30 sumber.');
        }

        $details = [];
        $seen = [];
        $totalReal = 0.0;
        foreach ($names as $i => $rawName) {
            $name = mb_substr(trim(strip_tags((string) $rawName)), 0, 60);
            $rawValue = trim((string) ($values[$i] ?? ''));
            if ($name === '' || $rawValue === '' || ! is_numeric($rawValue)) {
                return redirect()->back()->withInput()->with('error', 'Semua nama sumber dan saldo riil wajib diisi dengan benar.');
            }
            $key = mb_strtolower($name);
            if (isset($seen[$key])) {
                return redirect()->back()->withInput()->with('error', 'Nama sumber saldo tidak boleh duplikat.');
            }
            $seen[$key] = true;
            $amount = round((float) $rawValue, 2);
            $totalReal += $amount;
            $details[] = ['source_name' => $name, 'real_balance' => $amount];
        }

        // Ambil ulang total aplikasi saat penyimpanan, bukan mempercayai nilai dari browser.
        $application = $this->currentApplicationTotal();
        $totalReal = round($totalReal, 2);
        $totalApp = round((float) $application['total'], 2);
        $difference = round($totalReal - $totalApp, 2);
        $status = abs($difference) < 0.005 ? 'cocok' : 'selisih';

        $db = $this->db();
        $db->transBegin();
        try {
            // Kebijakan replace: hanya satu pemeriksaan terakhir yang disimpan.
            $db->table('reconciliation_details')->where('id >', 0)->delete();
            $db->table('reconciliations')->where('id >', 0)->delete();
            $db->table('reconciliations')->insert([
                'checked_at' => date('Y-m-d H:i:s'),
                'application_period' => $application['period'],
                'application_cash_balance' => round($application['cash_balance'], 2),
                'application_account_balance' => round($application['account_balance'], 2),
                'total_app_balance' => $totalApp,
                'total_real_balance' => $totalReal,
                'total_difference' => $difference,
                'status' => $status,
                'created_by' => session()->get('user_id'),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $reconciliationId = (int) $db->insertID();
            foreach ($details as &$detail) {
                $detail['reconciliation_id'] = $reconciliationId;
                $detail['created_at'] = date('Y-m-d H:i:s');
            }
            unset($detail);
            $db->table('reconciliation_details')->insertBatch($details);
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak penyimpanan rekonsiliasi.');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Rekonsiliasi saldo gagal: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Rekonsiliasi gagal disimpan. Periksa tabel database dan coba kembali.');
        }

        try {
            $this->audit('replace', 'reconciliation', $reconciliationId, [
                'total_app_balance' => $totalApp,
                'total_real_balance' => $totalReal,
                'total_difference' => $difference,
                'source_count' => count($details),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Audit rekonsiliasi gagal: ' . $e->getMessage());
        }

        return redirect()->to(site_url('rekening/rekonsiliasi'))->with('success', 'Hasil rekonsiliasi terbaru berhasil disimpan. Pemeriksaan sebelumnya telah digantikan.');
    }
}
