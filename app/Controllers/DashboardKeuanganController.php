<?php
namespace App\Controllers;

class DashboardKeuanganController extends BaseController
{
    /**
     * Mengambil koneksi database untuk modul Saku Baiman.
     * BaseController ATLAS tidak menyediakan helper db() milik aplikasi lama.
     */
    protected function db()
    {
        return db_connect();
    }

    /**
     * Memastikan periode laporan menggunakan format YYYY-MM yang valid.
     */
    protected function validPeriod(string $periode): string
    {
        return preg_match('/^\\d{4}-(0[1-9]|1[0-2])$/', $periode) === 1
            ? $periode
            : date('Y-m');
    }

    public function index()
    {
        $period = $this->validPeriod((string) ($this->request->getGet('periode') ?: date('Y-m')));
        $selected = (int) ($this->request->getGet('kategori') ?? 0);
        $data = $this->dashboardData($period, $selected);
        $data['title'] = 'Dashboard';
        $data['activeMenu'] = 'dashboard';

        return view('dashboard/index', $data);
    }

    /**
     * Build all data used by the administrator dashboard and protected Rekap.
     * Keep the public view read-only; data calculations are shared to ensure
     * both dashboards always show the same figures.
     */
    protected function dashboardData(string $period, int $selected): array
    {
        $db = $this->db();
        $start = $period . '-01';
        $end = date('Y-m-d', strtotime($start . ' +1 month'));

        $income = (float) $db->table('transactions')
            ->selectSum('total_amount', 'total')->where('type', 'income')
            ->where('transaction_date >=', $start)->where('transaction_date <', $end)
            ->get()->getRow('total');
        $expense = (float) $db->table('transactions')
            ->selectSum('total_amount', 'total')->where('type', 'expense')
            ->where('transaction_date >=', $start)->where('transaction_date <', $end)
            ->get()->getRow('total');
        $sin = (float) $db->table('savings_movements')
            ->selectSum('amount', 'total')->where('direction', 'in')
            ->where('movement_date >=', $start)->where('movement_date <', $end)
            ->get()->getRow('total');
        $sout = (float) $db->table('savings_movements')
            ->selectSum('amount', 'total')->where('direction', 'out')
            ->where('movement_date >=', $start)->where('movement_date <', $end)
            ->get()->getRow('total');
        // Tabungan pada Dashboard hanya menampilkan penambahan bersih periode terpilih,
        // bukan saldo akumulatif dari bulan-bulan sebelumnya.
        $savingBalance = $sin - $sout;

        // Pembelian emas dicatat sebagai aset terpisah dan tidak mengubah Kas Utama pada versi ini.
        $runningBalance = $income - $expense - $sin + $sout;

        $incomeByCategory = $db->table('transaction_items ti')
            ->select('COALESCE(ti.category_name_snapshot,c.name) AS name,SUM(ti.amount) AS total', false)
            ->join('transactions t', 't.id=ti.transaction_id')
            ->join('categories c', 'c.id=ti.category_id', 'left')
            ->where('t.type', 'income')->where('t.transaction_date >=', $start)
            ->where('t.transaction_date <', $end)
            ->groupBy('COALESCE(ti.category_name_snapshot,c.name)', false)
            ->orderBy('total', 'DESC')->get()->getResultArray();

        $expenseByCategory = $db->table('transaction_items ti')
            ->select('COALESCE(ti.category_name_snapshot,c.name) AS name,SUM(ti.amount) AS total', false)
            ->join('transactions t', 't.id=ti.transaction_id')
            ->join('categories c', 'c.id=ti.category_id', 'left')
            ->where('t.type', 'expense')->where('t.transaction_date >=', $start)
            ->where('t.transaction_date <', $end)
            ->groupBy('COALESCE(ti.category_name_snapshot,c.name)', false)
            ->orderBy('total', 'DESC')->get()->getResultArray();

        $sub = $db->table('transaction_items ti')
            ->select('COALESCE(ti.subcategory_name_snapshot,s.name) AS name,SUM(ti.amount) AS total', false)
            ->join('transactions t', 't.id=ti.transaction_id')
            ->join('subcategories s', 's.id=ti.subcategory_id', 'left')
            ->where('t.type', 'expense')->where('t.transaction_date >=', $start)
            ->where('t.transaction_date <', $end);
        if ($selected > 0) {
            $sub->where('ti.category_id', $selected);
        }
        $expenseBySubcategory = $sub
            ->groupBy('COALESCE(ti.subcategory_name_snapshot,s.name)', false)
            ->orderBy('total', 'DESC')->get()->getResultArray();

        $trend = $db->query(
            "SELECT DATE_FORMAT(transaction_date,'%Y-%m') AS period,type,SUM(total_amount) AS total
             FROM ft_transactions
             WHERE transaction_date >= DATE_SUB(?, INTERVAL 5 MONTH) AND transaction_date < ?
             GROUP BY DATE_FORMAT(transaction_date,'%Y-%m'),type ORDER BY period",
            [$start, $end]
        )->getResultArray();
        $map = [];
        foreach ($trend as $row) {
            $map[$row['period']][$row['type']] = (float) $row['total'];
        }
        $labels = $incomes = $expenses = [];
        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        for ($i = 5; $i >= 0; $i--) {
            $month = date('Y-m', strtotime($start . " -{$i} month"));
            $labels[] = $monthNames[(int) substr($month, 5, 2) - 1] . ' ' . substr($month, 0, 4);
            $incomes[] = $map[$month]['income'] ?? 0;
            $expenses[] = $map[$month]['expense'] ?? 0;
        }

        $budgets = $db->query(
            "SELECT b.id,b.amount AS budget,
                    COALESCE(b.category_name_snapshot,c.name) AS category_name,
                    COALESCE(b.subcategory_name_snapshot,s.name) AS subcategory_name,
                    COALESCE(x.realization,0) AS realization
             FROM ft_budgets b
             JOIN ft_subcategories s ON s.id=b.subcategory_id
             JOIN ft_categories c ON c.id=s.category_id
             LEFT JOIN (
                 SELECT ti.subcategory_id,SUM(ti.amount) AS realization
                 FROM ft_transaction_items ti
                 JOIN ft_transactions t ON t.id=ti.transaction_id
                 WHERE t.type='expense' AND t.transaction_date>=? AND t.transaction_date<?
                 GROUP BY ti.subcategory_id
             ) x ON x.subcategory_id=s.id
             WHERE b.budget_year=? AND b.budget_month=?
             ORDER BY c.sort_order,s.sort_order",
            [$start, $end, (int) substr($period, 0, 4), (int) substr($period, 5, 2)]
        )->getResultArray();

        $categories = $db->table('categories')->where(['type' => 'expense', 'is_active' => 1])
            ->orderBy('sort_order')->get()->getResultArray();
        $recent = $db->table('transactions')->orderBy('transaction_date', 'DESC')
            ->orderBy('id', 'DESC')->limit(8)->get()->getResultArray();

        return [
            'period' => $period,
            'income' => $income,
            'expense' => $expense,
            'runningBalance' => $runningBalance,
            'savingBalance' => $savingBalance,
            'incomeByCategory' => $incomeByCategory,
            'expenseByCategory' => $expenseByCategory,
            'expenseBySubcategory' => $expenseBySubcategory,
            'selectedCategory' => $selected,
            'categories' => $categories,
            'trendLabels' => $labels,
            'trendIncome' => $incomes,
            'trendExpense' => $expenses,
            'budgets' => $budgets,
            'recent' => $recent,
        ];
    }
}
