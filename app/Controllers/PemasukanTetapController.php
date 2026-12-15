<?php

namespace App\Controllers;

class PemasukanTetapController extends SakuBaimanController
{
    private function validDate(string $value): bool
    {
        $date = \DateTime::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function validIncomeSubcategory(int $categoryId, int $subcategoryId): bool
    {
        return $this->db()->table('subcategories s')
            ->join('categories c', 'c.id = s.category_id')
            ->where([
                's.id' => $subcategoryId,
                's.category_id' => $categoryId,
                's.is_active' => 1,
                'c.type' => 'income',
                'c.is_active' => 1,
            ])
            ->countAllResults() > 0;
    }

    /** Buat jadwal bulanan yang belum ada untuk periode terpilih. */
    private function materialize(string $period): void
    {
        $db = $this->db();
        $periodStart = $period . '-01';
        $nextPeriodStart = date('Y-m-d', strtotime($periodStart . ' +1 month'));

        $masters = $db->table('recurring_incomes')
            ->where('is_active', 1)
            ->where('start_date <', $nextPeriodStart)
            ->groupStart()
                ->where('end_date', null)
                ->orWhere('end_date >=', $periodStart)
            ->groupEnd()
            ->get()
            ->getResultArray();

        $lastDay = (int) date('t', strtotime($periodStart));
        $now = date('Y-m-d H:i:s');

        foreach ($masters as $master) {
            $day = min((int) $master['due_day'], $lastDay);
            $dueDate = $period . '-' . str_pad((string) $day, 2, '0', STR_PAD_LEFT);
            if ($dueDate < $master['start_date']) {
                continue;
            }
            $exists = $db->table('recurring_income_occurrences')
                ->where([
                    'recurring_income_id' => $master['id'],
                    'period' => $period,
                ])
                ->countAllResults();

            if ($exists === 0) {
                $db->table('recurring_income_occurrences')->insert([
                    'recurring_income_id' => $master['id'],
                    'period' => $period,
                    'due_date' => $dueDate,
                    'amount' => $master['default_amount'],
                    'status' => 'pending',
                    'created_at' => $now,
                ]);
            }
        }
    }

    public function index()
    {
        $period = $this->validPeriod((string) ($this->request->getGet('periode') ?: date('Y-m')));
        $this->materialize($period);
        $db = $this->db();

        $masters = $db->table('recurring_incomes r')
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

        $occurrences = $db->table('recurring_income_occurrences o')
            ->select('o.*, r.title, c.name AS category_name, s.name AS subcategory_name')
            ->join('recurring_incomes r', 'r.id = o.recurring_income_id')
            ->join('categories c', 'c.id = r.category_id')
            ->join('subcategories s', 's.id = r.subcategory_id', 'left')
            ->where('o.period', $period)
            ->orderBy('o.due_date')
            ->orderBy('r.title')
            ->get()
            ->getResultArray();

        $categories = $db->table('categories')
            ->where(['type' => 'income', 'is_active' => 1])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->getResultArray();

        $subcategories = $db->table('subcategories s')
            ->select('s.id, s.category_id, s.name')
            ->join('categories c', 'c.id = s.category_id')
            ->where('s.is_active', 1)
            ->where(['c.type' => 'income', 'c.is_active' => 1])
            ->orderBy('s.sort_order')
            ->orderBy('s.name')
            ->get()
            ->getResultArray();

        return view('atlas/keuangan-home/recurring_income/index', [
            'title' => 'Pemasukan Tetap',
            'activeMenu' => 'recurring_income',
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

        if (
            $title === '' || strlen($title) > 180 ||
            !$this->validIncomeSubcategory($categoryId, $subcategoryId) ||
            $amount <= 0 || $amount > 99999999999999 ||
            $dueDay < 1 || $dueDay > 31 ||
            !$this->validDate($startDate)
        ) {
            return redirect()->back()->withInput()->with('pesan_gagal', 'Data pemasukan tetap belum lengkap atau tidak valid. Pastikan kategori dan subkategori bertipe pemasukan.');
        }

        $db = $this->db();
        $tersimpan = $db->table('recurring_incomes')->insert([
            'title' => $title,
            'category_id' => $categoryId,
            'subcategory_id' => $subcategoryId,
            'default_amount' => $amount,
            'due_day' => $dueDay,
            'start_date' => $startDate,
            'notes' => trim((string) $this->request->getPost('notes')),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        if (!$tersimpan || $db->transStatus() === false) {
            return redirect()->back()->withInput()->with('pesan_gagal', 'Pemasukan tetap gagal ditambahkan. Silakan coba kembali.');
        }

        $id = (int) $db->insertID();
        $this->audit('create', 'recurring_income', $id, [
            'title' => $title,
            'category_id' => $categoryId,
            'subcategory_id' => $subcategoryId,
            'default_amount' => $amount,
            'due_day' => $dueDay,
        ]);

        return redirect()->to(site_url('home/saku-baiman/pemasukan-tetap'))
            ->with('pesan_sukses', 'Master pemasukan tetap berhasil ditambahkan. Jadwal bulanan akan dibuat otomatis.');
    }

    public function update(int $id)
    {
        $db = $this->db();
        $master = $db->table('recurring_incomes')->where('id', $id)->get()->getRowArray();

        if (!$master || (!empty($master['end_date']) && $master['end_date'] < date('Y-m-01'))) {
            return redirect()->back()->with('pesan_gagal', 'Master pemasukan tetap tidak ditemukan atau sudah dihapus.');
        }

        $title = trim((string) $this->request->getPost('title'));
        $categoryId = (int) $this->request->getPost('category_id');
        $subcategoryId = (int) $this->request->getPost('subcategory_id');
        $amount = (float) $this->request->getPost('default_amount');
        $dueDay = (int) $this->request->getPost('due_day');
        $notes = trim((string) $this->request->getPost('notes'));

        if (
            $title === '' || strlen($title) > 180 ||
            !$this->validIncomeSubcategory($categoryId, $subcategoryId) ||
            $amount <= 0 || $amount > 99999999999999 ||
            $dueDay < 1 || $dueDay > 31
        ) {
            return redirect()->back()->withInput()->with('pesan_gagal', 'Data pemasukan tetap tidak valid.');
        }

        $db->transBegin();
        $db->table('recurring_incomes')->where('id', $id)->update([
            'title' => $title,
            'category_id' => $categoryId,
            'subcategory_id' => $subcategoryId,
            'default_amount' => $amount,
            'due_day' => $dueDay,
            'notes' => $notes,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        // Perubahan master hanya diterapkan pada jadwal yang belum diterima
        // dan periodenya belum ditutup. Riwayat penerimaan sebelumnya tetap.
        $pendingOccurrences = $db->table('recurring_income_occurrences')
            ->where('recurring_income_id', $id)
            ->where('status', 'pending')
            ->where('period >=', date('Y-m'))
            ->get()
            ->getResultArray();

        $updatedCount = 0;
        foreach ($pendingOccurrences as $occurrence) {
            if ($this->isPeriodClosed($occurrence['period'])) {
                continue;
            }

            $periodStart = $occurrence['period'] . '-01';
            $lastDay = (int) date('t', strtotime($periodStart));
            $day = min($dueDay, $lastDay);
            $dueDate = $occurrence['period'] . '-' . str_pad((string) $day, 2, '0', STR_PAD_LEFT);

            $db->table('recurring_income_occurrences')->where('id', $occurrence['id'])->update([
                'amount' => $amount,
                'due_date' => $dueDate,
            ]);
            $updatedCount++;
        }

        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()->with('pesan_gagal', 'Perubahan pemasukan tetap gagal disimpan.');
        }
        $db->transCommit();

        $this->audit('update', 'recurring_income', $id, [
            'before' => [
                'title' => $master['title'],
                'category_id' => $master['category_id'],
                'subcategory_id' => $master['subcategory_id'],
                'default_amount' => $master['default_amount'],
                'due_day' => $master['due_day'],
            ],
            'after' => [
                'title' => $title,
                'category_id' => $categoryId,
                'subcategory_id' => $subcategoryId,
                'default_amount' => $amount,
                'due_day' => $dueDay,
            ],
            'pending_occurrences_updated' => $updatedCount,
            'received_transactions_untouched' => true,
        ]);

        return redirect()->to(site_url('home/saku-baiman/pemasukan-tetap'))
            ->with('pesan_sukses', 'Master pemasukan tetap diperbarui. Perubahan hanya berlaku pada jadwal yang belum diterima; transaksi yang sudah diterima tetap seperti semula.');
    }

    public function toggle(int $id)
    {
        $db = $this->db();
        $master = $db->table('recurring_incomes')->where('id', $id)->get()->getRowArray();
        if (!$master || (!empty($master['end_date']) && $master['end_date'] < date('Y-m-01'))) {
            return redirect()->back()->with('pesan_gagal', 'Data pemasukan tetap tidak ditemukan atau sudah dihapus.');
        }

        $active = (int) !((int) $master['is_active']);
        $berhasil = $db->table('recurring_incomes')->where('id', $id)->update([
            'is_active' => $active,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        if (!$berhasil || $db->transStatus() === false) {
            return redirect()->back()->with('pesan_gagal', 'Status pemasukan tetap gagal diperbarui. Silakan coba kembali.');
        }

        $this->audit('status', 'recurring_income', $id, ['is_active' => $active]);

        return redirect()->to(site_url('home/saku-baiman/pemasukan-tetap'))
            ->with('pesan_sukses', 'Status pemasukan tetap diperbarui.');
    }

    public function delete(int $id)
    {
        $db = $this->db();
        $master = $db->table('recurring_incomes')->where('id', $id)->get()->getRowArray();
        if (!$master || (!empty($master['end_date']) && $master['end_date'] < date('Y-m-01'))) {
            return redirect()->back()->with('pesan_gagal', 'Master pemasukan tetap tidak ditemukan.');
        }

        $receivedCount = $db->table('recurring_income_occurrences')
            ->where('recurring_income_id', $id)
            ->where('status', 'received')
            ->countAllResults();
        $pendingCount = $db->table('recurring_income_occurrences')
            ->where('recurring_income_id', $id)
            ->where('status', 'pending')
            ->countAllResults();

        // Soft delete: master dan histori tetap disimpan; jadwal pending dibatalkan.
        $endDate = date('Y-m-d', strtotime(date('Y-m-01') . ' -1 day'));
        $db->transBegin();
        $db->table('recurring_income_occurrences')
            ->where('recurring_income_id', $id)
            ->where('status', 'pending')
            ->update(['status' => 'skipped']);
        $db->table('recurring_incomes')->where('id', $id)->update([
            'is_active' => 0,
            'end_date' => $endDate,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()->with('pesan_gagal', 'Master pemasukan tetap gagal dihapus.');
        }
        $db->transCommit();

        $this->audit('delete', 'recurring_income', $id, [
            'title' => $master['title'],
            'category_id' => $master['category_id'],
            'subcategory_id' => $master['subcategory_id'],
            'default_amount' => $master['default_amount'],
            'received_occurrences_retained' => $receivedCount,
            'transactions_retained' => $receivedCount,
            'pending_occurrences_cancelled' => $pendingCount,
            'deletion_mode' => 'soft_delete',
        ]);

        return redirect()->to(site_url('home/saku-baiman/pemasukan-tetap'))
            ->with('pesan_sukses', 'Master pemasukan tetap dihapus dari daftar. Transaksi yang sudah diterima tetap tersimpan; jadwal yang belum diterima dibatalkan.');
    }

    public function receive(int $occurrenceId)
    {
        $db = $this->db();
        $occurrence = $db->table('recurring_income_occurrences')
            ->where(['id' => $occurrenceId, 'status' => 'pending'])
            ->get()
            ->getRowArray();

        if (!$occurrence) {
            return redirect()->back()->with('pesan_gagal', 'Jadwal pemasukan tidak ditemukan atau sudah diterima/dibatalkan.');
        }

        if ($this->isPeriodClosed($occurrence['period'])) {
            return redirect()->back()->with('pesan_gagal', 'Periode pemasukan sudah ditutup. Buka kembali periode tersebut sebelum mencatat penerimaan.');
        }

        $master = $db->table('recurring_incomes')
            ->where('id', $occurrence['recurring_income_id'])
            ->get()
            ->getRowArray();
        if (!$master) {
            return redirect()->back()->with('pesan_gagal', 'Master pemasukan tetap tidak ditemukan.');
        }

        $amountInput = $this->request->getPost('actual_amount');
        $amount = ($amountInput === null || $amountInput === '')
            ? (float) $occurrence['amount']
            : (float) $amountInput;

        if ($amount <= 0 || $amount > 99999999999999) {
            return redirect()->back()->with('pesan_gagal', 'Nominal penerimaan tidak valid.');
        }

        $category = $db->table('categories')->where('id', $master['category_id'])->get()->getRowArray();
        $subcategory = $db->table('subcategories')->where('id', $master['subcategory_id'])->get()->getRowArray();
        if (!$category || $category['type'] !== 'income' || !$subcategory || (int) $subcategory['category_id'] !== (int) $master['category_id']) {
            return redirect()->back()->with('pesan_gagal', 'Kategori pemasukan pada master sudah tidak valid. Periksa menu Kategori.');
        }

        $now = date('Y-m-d H:i:s');
        $db->transBegin();
        $db->table('transactions')->insert([
            'type' => 'income',
            'transaction_date' => $occurrence['due_date'],
            'description' => $master['title'],
            'total_amount' => $amount,
            'notes' => $master['notes'],
            'source' => 'recurring',
            'recurring_occurrence_id' => $occurrenceId,
            'created_by' => session()->get('user_id'),
            'created_at' => $now,
        ]);
        $transactionId = (int) $db->insertID();

        if ($transactionId < 1 || $db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()->with('pesan_gagal', 'Transaksi pemasukan gagal dibuat.');
        }

        $db->table('transaction_items')->insert([
            'transaction_id' => $transactionId,
            'category_id' => $master['category_id'],
            'subcategory_id' => $master['subcategory_id'],
            'category_name_snapshot' => $category['name'],
            'subcategory_name_snapshot' => $subcategory['name'],
            'item_name' => $master['title'],
            'amount' => $amount,
            'notes' => $master['notes'] !== null ? substr((string) $master['notes'], 0, 255) : null,
            'created_at' => $now,
        ]);

        $db->table('recurring_income_occurrences')->where('id', $occurrenceId)->update([
            'status' => 'received',
            'actual_amount' => $amount,
            'transaction_id' => $transactionId,
            'received_at' => $now,
        ]);

        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()->with('pesan_gagal', 'Penerimaan gagal dicatat sebagai transaksi.');
        }
        $db->transCommit();

        $this->audit('receive', 'recurring_income_occurrence', $occurrenceId, [
            'transaction_id' => $transactionId,
            'amount' => $amount,
            'period' => $occurrence['period'],
        ]);

        return redirect()->to(site_url('home/saku-baiman/pemasukan-tetap'))
            ->with('pesan_sukses', 'Pemasukan ditandai diterima dan otomatis dicatat sebagai transaksi pemasukan.');
    }

    /** Batalkan penerimaan dari halaman Pemasukan Tetap. */
    public function cancelReceipt(int $occurrenceId)
    {
        $db = $this->db();
        $occurrence = $db->table('recurring_income_occurrences')
            ->where(['id' => $occurrenceId, 'status' => 'received'])
            ->get()->getRowArray();

        if (!$occurrence || empty($occurrence['transaction_id'])) {
            return redirect()->back()->with('pesan_gagal', 'Penerimaan tidak ditemukan atau sudah dibatalkan.');
        }

        if ($this->isPeriodClosed($occurrence['period'])) {
            return redirect()->back()->with('pesan_gagal', 'Periode penerimaan sudah ditutup. Buka kembali periode sebelum membatalkan.');
        }

        $transaction = $db->table('transactions')
            ->where([
                'id' => (int) $occurrence['transaction_id'],
                'source' => 'recurring',
                'recurring_occurrence_id' => $occurrenceId,
                'type' => 'income',
            ])->get()->getRowArray();

        if (!$transaction) {
            return redirect()->back()->with('pesan_gagal', 'Transaksi terkait tidak ditemukan atau relasinya tidak sesuai. Tidak ada data yang dihapus.');
        }

        $db->transBegin();
        try {
            $db->table('recurring_income_occurrences')
                ->where(['id' => $occurrenceId, 'transaction_id' => (int) $transaction['id'], 'status' => 'received'])
                ->update([
                    'status' => 'pending',
                    'actual_amount' => null,
                    'transaction_id' => null,
                    'received_at' => null,
                ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Gagal mengembalikan jadwal penerimaan.');
            }

            $db->table('transaction_items')->where('transaction_id', (int) $transaction['id'])->delete();
            $db->table('transactions')->where('id', (int) $transaction['id'])->delete();

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Gagal menghapus transaksi pemasukan.');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Pembatalan penerimaan pemasukan tetap gagal: ' . $e->getMessage());
            return redirect()->back()->with('pesan_gagal', 'Pembatalan gagal. Tidak ada perubahan yang disimpan.');
        }

        $this->audit('cancel_receipt', 'recurring_income_occurrence', $occurrenceId, [
            'transaction_id' => (int) $transaction['id'],
            'amount' => (float) $transaction['total_amount'],
            'period' => $occurrence['period'],
        ]);

        return redirect()->to(site_url('home/saku-baiman/pemasukan-tetap?periode=' . $occurrence['period']))
            ->with('pesan_sukses', 'Penerimaan dibatalkan. Transaksi dihapus dan jadwal kembali menjadi Belum Diterima.');
    }
    }
}
