<?php

namespace App\Controllers;

class PengeluaranTetapController extends SakuBaimanController
{
    private function materialize(string $period): void
    {
        $db = $this->db();
        $start = $period . '-01';
        $end = date('Y-m-d', strtotime($start . ' +1 month'));

        $masters = $db->table('recurring_expenses')
            ->where('is_active', 1)
            ->where('start_date <', $end)
            ->groupStart()
                ->where('end_date', null)
                ->orWhere('end_date >=', $start)
            ->groupEnd()
            ->get()
            ->getResultArray();

        foreach ($masters as $master) {
            $lastDay = (int) date('t', strtotime($start));
            $day = min((int) $master['due_day'], $lastDay);
            $dueDate = $period . '-' . str_pad((string) $day, 2, '0', STR_PAD_LEFT);

            $exists = $db->table('recurring_occurrences')
                ->where([
                    'recurring_expense_id' => $master['id'],
                    'period' => $period,
                ])
                ->countAllResults();

            if (!$exists) {
                $db->table('recurring_occurrences')->insert([
                    'recurring_expense_id' => $master['id'],
                    'period' => $period,
                    'due_date' => $dueDate,
                    'amount' => $master['default_amount'],
                    'status' => 'unpaid',
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    public function index()
    {
        $period = $this->validPeriod((string) ($this->request->getGet('periode') ?: date('Y-m')));
        $this->materialize($period);
        $db = $this->db();

        // Master yang sudah dihapus secara logis disembunyikan dari daftar,
        // tetapi baris master tetap ada agar riwayat tagihan berbayar tetap terhubung.
        $masters = $db->table('recurring_expenses r')
            ->select('r.*, c.name AS category_name, s.name AS subcategory_name')
            ->join('categories c', 'c.id = r.category_id')
            ->join('subcategories s', 's.id = r.subcategory_id', 'left')
            ->groupStart()
                ->where('r.end_date', null)
                ->orWhere('r.end_date >=', date('Y-m-01'))
            ->groupEnd()
            ->orderBy('r.is_active', 'DESC')
            ->orderBy('r.title')
            ->get()
            ->getResultArray();

        $occurrences = $db->table('recurring_occurrences o')
            ->select('o.*, r.title, c.name AS category_name, s.name AS subcategory_name')
            ->join('recurring_expenses r', 'r.id = o.recurring_expense_id')
            ->join('categories c', 'c.id = r.category_id')
            ->join('subcategories s', 's.id = r.subcategory_id', 'left')
            ->where('o.period', $period)
            ->orderBy('o.due_date')
            ->get()
            ->getResultArray();

        $categories = $db->table('categories')
            ->where(['type' => 'expense', 'is_active' => 1])
            ->orderBy('name')
            ->get()
            ->getResultArray();

        $subcategories = $db->table('subcategories s')
            ->select('s.id, s.category_id, s.name')
            ->join('categories c', 'c.id = s.category_id')
            ->where('s.is_active', 1)
            ->where(['c.type' => 'expense', 'c.is_active' => 1])
            ->orderBy('s.name')
            ->get()
            ->getResultArray();

        return view('atlas/keuangan-home/recurring/index', [
            'title' => 'Pengeluaran Tetap',
            'activeMenu' => 'recurring',
            'masters' => $masters,
            'occurrences' => $occurrences,
            'categories' => $categories,
            'subs' => $subcategories,
            'period' => $period,
        ]);
    }

    public function store()
    {
        $title = trim((string) $this->request->getPost('title'));
        $categoryId = (int) $this->request->getPost('category_id');
        $subcategoryId = (int) $this->request->getPost('subcategory_id');
        $amount = (float) $this->request->getPost('default_amount');
        $dueDay = (int) $this->request->getPost('due_day');
        $startDate = (string) $this->request->getPost('start_date');

        $validSubcategory = $this->db()->table('subcategories s')
            ->join('categories c', 'c.id = s.category_id')
            ->where([
                's.id' => $subcategoryId,
                's.category_id' => $categoryId,
                's.is_active' => 1,
                'c.type' => 'expense',
                'c.is_active' => 1,
            ])
            ->countAllResults();

        if (
            $title === '' || strlen($title) > 180 || !$validSubcategory ||
            $amount <= 0 || $dueDay < 1 || $dueDay > 31 ||
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)
        ) {
            return redirect()->back()->withInput()->with('error', 'Data pengeluaran tetap belum lengkap atau tidak valid.');
        }

        $this->db()->table('recurring_expenses')->insert([
            'title' => $title,
            'category_id' => $categoryId,
            'subcategory_id' => $subcategoryId,
            'default_amount' => $amount,
            'due_day' => $dueDay,
            'start_date' => $startDate,
            'notes' => trim((string) $this->request->getPost('notes')),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $id = (int) $this->db()->insertID();
        $this->audit('create', 'recurring_expense', $id, [
            'title' => $title,
            'category_id' => $categoryId,
            'subcategory_id' => $subcategoryId,
            'amount' => $amount,
        ]);

        return redirect()->to(site_url('pengeluaran-tetap'))
            ->with('success', 'Pengeluaran tetap berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $db = $this->db();
        $row = $db->table('recurring_expenses')->where('id', $id)->get()->getRowArray();

        if (!$row || (!empty($row['end_date']) && $row['end_date'] < date('Y-m-01'))) {
            return redirect()->back()->with('error', 'Data pengeluaran tetap tidak ditemukan atau sudah dihapus.');
        }

        $title = trim((string) $this->request->getPost('title'));
        $categoryId = (int) $this->request->getPost('category_id');
        $subcategoryId = (int) $this->request->getPost('subcategory_id');
        $amount = (float) $this->request->getPost('default_amount');
        $dueDay = (int) $this->request->getPost('due_day');
        $notes = trim((string) $this->request->getPost('notes'));

        $validSubcategory = $db->table('subcategories s')
            ->join('categories c', 'c.id = s.category_id')
            ->where([
                's.id' => $subcategoryId,
                's.category_id' => $categoryId,
                's.is_active' => 1,
                'c.type' => 'expense',
                'c.is_active' => 1,
            ])
            ->countAllResults();

        if ($title === '' || strlen($title) > 180 || !$validSubcategory || $amount <= 0 || $dueDay < 1 || $dueDay > 31) {
            return redirect()->back()->withInput()->with('error', 'Data pengeluaran tetap tidak valid.');
        }

        $db->transBegin();
        $db->table('recurring_expenses')->where('id', $id)->update([
            'title' => $title,
            'category_id' => $categoryId,
            'subcategory_id' => $subcategoryId,
            'default_amount' => $amount,
            'due_day' => $dueDay,
            'notes' => $notes,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        // Perubahan master hanya diterapkan ke tagihan yang belum dibayar
        // pada periode berjalan dan periode mendatang. Tagihan lunas/riwayat
        // transaksi sebelumnya tidak disentuh.
        $pendingOccurrences = $db->table('recurring_occurrences')
            ->where('recurring_expense_id', $id)
            ->where('status', 'unpaid')
            ->where('period >=', date('Y-m'))
            ->get()
            ->getResultArray();

        foreach ($pendingOccurrences as $occurrence) {
            $periodStart = $occurrence['period'] . '-01';
            $lastDay = (int) date('t', strtotime($periodStart));
            $day = min($dueDay, $lastDay);
            $dueDate = $occurrence['period'] . '-' . str_pad((string) $day, 2, '0', STR_PAD_LEFT);

            $db->table('recurring_occurrences')->where('id', $occurrence['id'])->update([
                'amount' => $amount,
                'due_date' => $dueDate,
            ]);
        }

        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Perubahan pengeluaran tetap gagal disimpan.');
        }
        $db->transCommit();

        $this->audit('update', 'recurring_expense', $id, [
            'before' => [
                'title' => $row['title'],
                'category_id' => $row['category_id'],
                'subcategory_id' => $row['subcategory_id'],
                'default_amount' => $row['default_amount'],
                'due_day' => $row['due_day'],
            ],
            'after' => [
                'title' => $title,
                'category_id' => $categoryId,
                'subcategory_id' => $subcategoryId,
                'default_amount' => $amount,
                'due_day' => $dueDay,
            ],
            'pending_occurrences_updated' => count($pendingOccurrences),
            'paid_transactions_untouched' => true,
        ]);

        return redirect()->to(site_url('pengeluaran-tetap'))
            ->with('success', 'Master pengeluaran tetap diperbarui. Nominal dan jatuh tempo hanya diterapkan ke tagihan yang belum dibayar; transaksi yang sudah lunas tetap seperti semula.');
    }

    public function toggle(int $id)
    {
        $row = $this->db()->table('recurring_expenses')->where('id', $id)->get()->getRowArray();
        if (!$row || (!empty($row['end_date']) && $row['end_date'] < date('Y-m-01'))) {
            return redirect()->back()->with('error', 'Data tidak ditemukan atau sudah dihapus.');
        }

        $active = (int) !((int) $row['is_active']);
        $this->db()->table('recurring_expenses')->where('id', $id)->update([
            'is_active' => $active,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->audit('status', 'recurring_expense', $id, ['is_active' => $active]);

        return redirect()->to(site_url('pengeluaran-tetap'))
            ->with('success', 'Status pengeluaran tetap diperbarui.');
    }

    public function delete(int $id)
    {
        $db = $this->db();
        $master = $db->table('recurring_expenses')->where('id', $id)->get()->getRowArray();

        if (!$master || (!empty($master['end_date']) && $master['end_date'] < date('Y-m-01'))) {
            return redirect()->back()->with('error', 'Master pengeluaran tetap tidak ditemukan.');
        }

        $paidCount = $db->table('recurring_occurrences')
            ->where('recurring_expense_id', $id)
            ->where('status', 'paid')
            ->countAllResults();

        $pendingCount = $db->table('recurring_occurrences')
            ->where('recurring_expense_id', $id)
            ->where('status', 'unpaid')
            ->countAllResults();

        // Soft delete: master ditutup dan disembunyikan dari daftar. Baris master
        // serta occurrence tetap dipertahankan agar relasi riwayat tidak putus.
        // Semua tagihan yang belum dibayar dibatalkan; yang sudah dibayar tetap.
        $endDate = date('Y-m-d', strtotime(date('Y-m-01') . ' -1 day'));

        $db->transBegin();
        $db->table('recurring_occurrences')
            ->where('recurring_expense_id', $id)
            ->where('status', 'unpaid')
            ->update(['status' => 'skipped']);

        $db->table('recurring_expenses')->where('id', $id)->update([
            'is_active' => 0,
            'end_date' => $endDate,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Master pengeluaran tetap gagal dihapus.');
        }
        $db->transCommit();

        $this->audit('delete', 'recurring_expense', $id, [
            'title' => $master['title'],
            'category_id' => $master['category_id'],
            'subcategory_id' => $master['subcategory_id'],
            'default_amount' => $master['default_amount'],
            'paid_occurrences_retained' => $paidCount,
            'transactions_retained' => $paidCount,
            'unpaid_occurrences_cancelled' => $pendingCount,
            'deletion_mode' => 'soft_delete',
        ]);

        return redirect()->to(site_url('pengeluaran-tetap'))
            ->with('success', 'Master pengeluaran tetap dihapus dari daftar. Transaksi yang sudah dibayar tetap tersimpan; tagihan yang belum dibayar dibatalkan.');
    }

    public function pay(int $occurrenceId)
    {
        $db = $this->db();
        $occurrence = $db->table('recurring_occurrences')
            ->where(['id' => $occurrenceId, 'status' => 'unpaid'])
            ->get()
            ->getRowArray();

        if (!$occurrence) {
            return redirect()->back()->with('error', 'Tagihan tidak ditemukan atau sudah dibayar/dibatalkan.');
        }

        if ($this->isPeriodClosed($occurrence['period'])) {
            return redirect()->back()->with('error', 'Periode tagihan sudah ditutup.');
        }

        $master = $db->table('recurring_expenses')->where('id', $occurrence['recurring_expense_id'])->get()->getRowArray();
        if (!$master) {
            return redirect()->back()->with('error', 'Master pengeluaran tetap tidak ditemukan.');
        }

        $amount = (float) ($this->request->getPost('actual_amount') ?: $occurrence['amount']);
        if ($amount <= 0) {
            return redirect()->back()->with('error', 'Nominal pembayaran tidak valid.');
        }

        $category = $db->table('categories')->where('id', $master['category_id'])->get()->getRowArray();
        $subcategory = $db->table('subcategories')->where('id', $master['subcategory_id'])->get()->getRowArray();

        $db->transBegin();
        $db->table('transactions')->insert([
            'type' => 'expense',
            'transaction_date' => $occurrence['due_date'],
            'description' => $master['title'],
            'total_amount' => $amount,
            'source' => 'recurring',
            'recurring_occurrence_id' => $occurrenceId,
            'created_by' => session()->get('user_id'),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $transactionId = (int) $db->insertID();

        $db->table('transaction_items')->insert([
            'transaction_id' => $transactionId,
            'category_id' => $master['category_id'],
            'subcategory_id' => $master['subcategory_id'],
            'category_name_snapshot' => $category['name'] ?? null,
            'subcategory_name_snapshot' => $subcategory['name'] ?? null,
            'item_name' => $master['title'],
            'amount' => $amount,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $db->table('recurring_occurrences')->where('id', $occurrenceId)->update([
            'status' => 'paid',
            'actual_amount' => $amount,
            'transaction_id' => $transactionId,
            'paid_at' => date('Y-m-d H:i:s'),
        ]);

        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Pembayaran gagal disimpan.');
        }
        $db->transCommit();

        $this->audit('pay', 'recurring_occurrence', $occurrenceId, [
            'transaction_id' => $transactionId,
            'amount' => $amount,
        ]);

        return redirect()->to(site_url('pengeluaran-tetap'))
            ->with('success', 'Tagihan ditandai lunas dan dicatat sebagai pengeluaran.');
    }

    /** Batalkan pembayaran: hapus transaksi terkait dan kembalikan tagihan menjadi belum dibayar. */
    public function cancelPayment(int $occurrenceId)
    {
        $db = $this->db();
        $occurrence = $db->table('recurring_occurrences')
            ->where(['id' => $occurrenceId, 'status' => 'paid'])
            ->get()->getRowArray();

        if (!$occurrence || empty($occurrence['transaction_id'])) {
            return redirect()->back()->with('error', 'Pembayaran tidak ditemukan atau sudah dibatalkan.');
        }

        if ($this->isPeriodClosed($occurrence['period'])) {
            return redirect()->back()->with('error', 'Periode pembayaran sudah ditutup. Buka kembali periode sebelum membatalkan pembayaran.');
        }

        $transaction = $db->table('transactions')
            ->where('id', (int) $occurrence['transaction_id'])
            ->where('source', 'recurring')
            ->where('recurring_occurrence_id', $occurrenceId)
            ->get()->getRowArray();

        if (!$transaction) {
            return redirect()->back()->with('error', 'Transaksi terkait tidak ditemukan atau relasinya tidak sesuai. Tidak ada data yang dihapus.');
        }

        $db->transBegin();
        try {
            // PENTING: putuskan foreign key dari tagihan ke transaksi terlebih dahulu.
            // Jika transaksi dihapus saat masih direferensikan recurring_occurrences,
            // MySQL akan menolak penghapusan karena constraint fk_occ_tx.
            $db->table('recurring_occurrences')
                ->where(['id' => $occurrenceId, 'transaction_id' => (int) $transaction['id'], 'status' => 'paid'])
                ->update([
                    'status' => 'unpaid',
                    'actual_amount' => null,
                    'transaction_id' => null,
                    'paid_at' => null,
                ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Gagal memutus relasi tagihan dengan transaksi.');
            }

            // Setelah foreign key dilepas, rincian dan transaksi induk aman dihapus.
            $db->table('transaction_items')->where('transaction_id', (int) $transaction['id'])->delete();
            $db->table('transactions')->where('id', (int) $transaction['id'])->delete();

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak penghapusan transaksi pengeluaran.');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Pembatalan pembayaran pengeluaran tetap gagal: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Pembatalan gagal. Tidak ada perubahan yang disimpan.');
        }

        $this->audit('cancel_payment', 'recurring_occurrence', $occurrenceId, [
            'transaction_id' => (int) $transaction['id'],
            'amount' => (float) $transaction['total_amount'],
            'period' => $occurrence['period'],
        ]);

        return redirect()->to(site_url('pengeluaran-tetap?periode=' . $occurrence['period']))
            ->with('success', 'Pembayaran dibatalkan. Transaksi pengeluaran dihapus dan tagihan kembali menjadi Belum Dibayar.');
    }

}
