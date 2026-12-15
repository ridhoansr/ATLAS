<?php
namespace App\Controllers;

class AnggaranKeuanganController extends SakuBaimanController
{
    public function index()
    {
        $db = $this->db();
        $period = $this->validPeriod((string) ($this->request->getGet('periode') ?: date('Y-m')));
        [$year, $month] = array_map('intval', explode('-', $period));
        $periodKey = ($year * 100) + $month;
        $start = $period . '-01';
        $end = date('Y-m-d', strtotime($start . ' +1 month'));

        // Ambil pagu terakhir pada atau sebelum periode terpilih.
        // Dengan cara ini, pagu bulan sebelumnya otomatis diteruskan tanpa menyalin data historis.
        $rows = $db->query(
            "SELECT
                s.id AS subcategory_id,
                COALESCE(b.category_name_snapshot, c.name) AS category_name,
                COALESCE(b.subcategory_name_snapshot, s.name) AS subcategory_name,
                b.id AS budget_id,
                b.amount AS budget,
                b.budget_year AS source_year,
                b.budget_month AS source_month,
                COALESCE(x.realization, 0) AS realization
             FROM subcategories s
             JOIN categories c ON c.id = s.category_id
             LEFT JOIN budgets b ON b.id = (
                SELECT b2.id
                FROM budgets b2
                WHERE b2.subcategory_id = s.id
                  AND (b2.budget_year * 100 + b2.budget_month) <= ?
                ORDER BY b2.budget_year DESC, b2.budget_month DESC, b2.id DESC
                LIMIT 1
             )
             LEFT JOIN (
                SELECT ti.subcategory_id, SUM(ti.amount) AS realization
                FROM transaction_items ti
                JOIN transactions t ON t.id = ti.transaction_id
                WHERE t.type = 'expense'
                  AND t.transaction_date >= ? AND t.transaction_date < ?
                GROUP BY ti.subcategory_id
             ) x ON x.subcategory_id = s.id
             WHERE s.is_active = 1 AND c.is_active = 1 AND c.type = 'expense'
             ORDER BY c.sort_order, s.sort_order",
            [$periodKey, $start, $end]
        )->getResultArray();

        return view('atlas/keuangan-home/budgets/index', [
            'title' => 'Anggaran',
            'activeMenu' => 'anggaran',
            'rows' => $rows,
            'period' => $period,
            'periodClosed' => $this->isPeriodClosed($start),
        ]);
    }

    public function store()
    {
        $period = $this->validPeriod((string) $this->request->getPost('period'));
        $subcategoryId = (int) $this->request->getPost('subcategory_id');
        $rawAmount = $this->request->getPost('amount');
        $amount = is_numeric($rawAmount) ? (float) $rawAmount : -1;

        if ($subcategoryId < 1 || $amount < 0 || !is_finite($amount)) {
            return redirect()->back()->with('error', 'Subkategori dan pagu harus valid.');
        }

        $periodDate = $period . '-01';
        if ($this->isPeriodClosed($periodDate)) {
            return redirect()->to(site_url('home/saku-baiman/anggaran?periode=' . $period))
                ->with('error', 'Periode anggaran sudah ditutup dan tidak dapat diubah.');
        }

        $db = $this->db();
        $subcategory = $db->table('subcategories s')
            ->select('s.id, s.name AS subcategory_name, c.name AS category_name')
            ->join('categories c', 'c.id = s.category_id')
            ->where('s.id', $subcategoryId)
            ->where('s.is_active', 1)
            ->where('c.is_active', 1)
            ->where('c.type', 'expense')
            ->get()->getRowArray();

        if (!$subcategory) {
            return redirect()->to(site_url('home/saku-baiman/anggaran?periode=' . $period))
                ->with('error', 'Subkategori pengeluaran tidak ditemukan atau tidak aktif.');
        }

        [$year, $month] = array_map('intval', explode('-', $period));
        $now = date('Y-m-d H:i:s');
        $db->transBegin();

        try {
            $existing = $db->table('budgets')
                ->where('subcategory_id', $subcategoryId)
                ->where('budget_year', $year)
                ->where('budget_month', $month)
                ->get()->getRowArray();

            $data = [
                'amount' => $amount,
                'category_name_snapshot' => $subcategory['category_name'],
                'subcategory_name_snapshot' => $subcategory['subcategory_name'],
                'updated_at' => $now,
            ];

            if ($existing) {
                $db->table('budgets')->where('id', $existing['id'])->update($data);
                $budgetId = (int) $existing['id'];
                $action = 'update';
            } else {
                $data += [
                    'subcategory_id' => $subcategoryId,
                    'budget_year' => $year,
                    'budget_month' => $month,
                    'created_at' => $now,
                ];
                $db->table('budgets')->insert($data);
                $budgetId = (int) $db->insertID();
                $action = 'create';
            }

            // Perubahan berlaku mulai periode yang dipilih dan diteruskan ke periode berikutnya.
            // Periode sebelumnya tidak disentuh. Periode yang sudah ditutup juga dilindungi.
            $futureRows = $db->table('budgets')
                ->where('subcategory_id', $subcategoryId)
                ->groupStart()
                    ->where('budget_year >', $year)
                    ->orGroupStart()
                        ->where('budget_year', $year)
                        ->where('budget_month >', $month)
                    ->groupEnd()
                ->groupEnd()
                ->get()->getResultArray();

            $futureUpdated = 0;
            foreach ($futureRows as $future) {
                $futurePeriod = sprintf('%04d-%02d-01', $future['budget_year'], $future['budget_month']);
                if ($this->isPeriodClosed($futurePeriod)) {
                    continue;
                }
                $db->table('budgets')->where('id', $future['id'])->update($data);
                $futureUpdated++;
            }

            $this->audit($action, 'budget', $budgetId, [
                'period' => $period,
                'subcategory' => $subcategory['subcategory_name'],
                'amount' => $amount,
                'future_periods_updated' => $futureUpdated,
            ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyimpan perubahan anggaran.');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Gagal menyimpan anggaran: ' . $e->getMessage());
            return redirect()->to(site_url('home/saku-baiman/anggaran?periode=' . $period))
                ->with('error', 'Anggaran gagal disimpan. Periksa log aplikasi jika masalah berlanjut.');
        }

        return redirect()->to(site_url('home/saku-baiman/anggaran?periode=' . $period))
            ->with('success', 'Pagu tersimpan. Periode sebelumnya tetap tidak berubah; perubahan diteruskan ke periode berikutnya yang belum ditutup.');
    }
}
