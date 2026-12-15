<?php

namespace App\Controllers;

use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class LaporanKeuanganController extends SakuBaimanController
{
    private const NAVY = '142B4A';
    private const BLUE = '2867D8';
    private const CYAN = '16B8C4';
    private const PALE = 'EEF4FB';
    private const TEXT = '26374D';
    private const MUTED = '718096';

    private function monthlyData(string $period): array
    {
        $db = $this->db();
        $start = $period . '-01';
        $end = date('Y-m-d', strtotime($start . ' +1 month'));

        $transactions = $db->table('transactions')
            ->where('transaction_date >=', $start)
            ->where('transaction_date <', $end)
            ->orderBy('transaction_date', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        $items = $db->query(
            "SELECT ti.transaction_id, ti.item_name, ti.amount, ti.notes AS item_notes,
                    COALESCE(ti.category_name_snapshot, c.name, '-') AS category_name,
                    COALESCE(ti.subcategory_name_snapshot, sc.name, '-') AS subcategory_name
             FROM transaction_items ti
             LEFT JOIN categories c ON c.id = ti.category_id
             LEFT JOIN subcategories sc ON sc.id = ti.subcategory_id
             INNER JOIN transactions t ON t.id = ti.transaction_id
             WHERE t.transaction_date >= ? AND t.transaction_date < ?
             ORDER BY t.transaction_date ASC, t.id ASC, ti.id ASC",
            [$start, $end]
        )->getResultArray();

        $itemsByTransaction = [];
        foreach ($items as $item) {
            $itemsByTransaction[(int) $item['transaction_id']][] = $item;
        }

        $income = 0.0;
        $expense = 0.0;
        foreach ($transactions as $transaction) {
            if ($transaction['type'] === 'income') {
                $income += (float) $transaction['total_amount'];
            } else {
                $expense += (float) $transaction['total_amount'];
            }
        }

        $periodKey = ((int) substr($period, 0, 4) * 100) + (int) substr($period, 5, 2);
        $budgets = $db->query(
            "SELECT b.id,
                    COALESCE(b.category_name_snapshot, c.name, '-') AS category_name,
                    COALESCE(b.subcategory_name_snapshot, sc.name, '-') AS subcategory_name,
                    b.amount AS budget,
                    COALESCE(realized.total, 0) AS realization
             FROM subcategories sc
             LEFT JOIN categories c ON c.id = sc.category_id
             LEFT JOIN budgets b ON b.id = (
                 SELECT b2.id FROM budgets b2
                 WHERE b2.subcategory_id = sc.id
                   AND (b2.budget_year * 100 + b2.budget_month) <= ?
                 ORDER BY b2.budget_year DESC, b2.budget_month DESC, b2.id DESC
                 LIMIT 1
             )
             LEFT JOIN (
                 SELECT ti.subcategory_id, SUM(ti.amount) AS total
                 FROM transaction_items ti
                 INNER JOIN transactions t ON t.id = ti.transaction_id
                 WHERE t.type = 'expense' AND t.transaction_date >= ? AND t.transaction_date < ?
                 GROUP BY ti.subcategory_id
             ) realized ON realized.subcategory_id = sc.id
             WHERE b.id IS NOT NULL
             ORDER BY c.sort_order, sc.sort_order, b.id",
            [$periodKey, $start, $end]
        )->getResultArray();

        $savings = $db->table('savings_movements')
            ->where('movement_date >=', $start)
            ->where('movement_date <', $end)
            ->orderBy('movement_date', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        return [
            'period' => $period,
            'periodLabel' => saku_month_name((int) substr($period, 5, 2)) . ' ' . substr($period, 0, 4),
            'transactions' => $transactions,
            'itemsByTransaction' => $itemsByTransaction,
            'income' => $income,
            'expense' => $expense,
            'budgets' => $budgets,
            'savings' => $savings,
        ];
    }

    private function annualData(int $year): array
    {
        $rows = $this->db()->query(
            "SELECT MONTH(transaction_date) AS month_number,
                    SUM(CASE WHEN type = 'income' THEN total_amount ELSE 0 END) AS income,
                    SUM(CASE WHEN type = 'expense' THEN total_amount ELSE 0 END) AS expense,
                    COUNT(*) AS transaction_count
             FROM transactions
             WHERE transaction_date >= ? AND transaction_date < ?
             GROUP BY MONTH(transaction_date)",
            [$year . '-01-01', ($year + 1) . '-01-01']
        )->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['month_number']] = $row;
        }

        $months = [];
        for ($month = 1; $month <= 12; $month++) {
            $months[] = [
                'month' => $month,
                'label' => saku_month_name($month),
                'income' => (float) ($map[$month]['income'] ?? 0),
                'expense' => (float) ($map[$month]['expense'] ?? 0),
                'transaction_count' => (int) ($map[$month]['transaction_count'] ?? 0),
            ];
        }

        $transactions = $this->db()->table('transactions')
            ->where('transaction_date >=', $year . '-01-01')
            ->where('transaction_date <', ($year + 1) . '-01-01')
            ->orderBy('transaction_date', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        $items = $this->db()->query(
            "SELECT ti.transaction_id, ti.item_name, ti.amount, ti.notes AS item_notes,
                    COALESCE(ti.category_name_snapshot, c.name, '-') AS category_name,
                    COALESCE(ti.subcategory_name_snapshot, sc.name, '-') AS subcategory_name
             FROM transaction_items ti
             LEFT JOIN categories c ON c.id = ti.category_id
             LEFT JOIN subcategories sc ON sc.id = ti.subcategory_id
             INNER JOIN transactions t ON t.id = ti.transaction_id
             WHERE t.transaction_date >= ? AND t.transaction_date < ?
             ORDER BY t.transaction_date ASC, t.id ASC, ti.id ASC",
            [$year . '-01-01', ($year + 1) . '-01-01']
        )->getResultArray();

        $itemsByTransaction = [];
        foreach ($items as $item) {
            $itemsByTransaction[(int) $item['transaction_id']][] = $item;
        }

        return [
            'year' => $year,
            'months' => $months,
            'transactions' => $transactions,
            'itemsByTransaction' => $itemsByTransaction,
            'income' => array_sum(array_column($months, 'income')),
            'expense' => array_sum(array_column($months, 'expense')),
        ];
    }

    public function monthly()
    {
        $period = $this->validPeriod((string) ($this->request->getGet('periode') ?: date('Y-m')));
        return view('atlas/keuangan-home/reports/monthly', [
            'title' => 'Laporan Bulanan',
            'activeMenu' => 'laporan',
            'data' => $this->monthlyData($period),
        ]);
    }

    public function annual()
    {
        $year = (int) ($this->request->getGet('tahun') ?: date('Y'));
        if ($year < 2000 || $year > 2100) {
            $year = (int) date('Y');
        }
        return view('atlas/keuangan-home/reports/annual', [
            'title' => 'Laporan Tahunan',
            'activeMenu' => 'laporan',
            'year' => $year,
            'months' => $this->annualData($year)['months'],
        ]);
    }

    public function exportPdf()
    {
        $period = $this->validPeriod((string) ($this->request->getGet('periode') ?: date('Y-m')));
        $data = $this->monthlyData($period);
        $html = view('atlas/keuangan-home/reports/pdf', ['data' => $data]);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        $this->audit('export_pdf', 'report', null, ['type' => 'monthly', 'period' => $period]);
        return $this->response->download('Saku-Baiman-Laporan-Bulanan-' . $period . '.pdf', $pdf->output());
    }

    public function exportXlsx()
    {
        $period = $this->validPeriod((string) ($this->request->getGet('periode') ?: date('Y-m')));
        $data = $this->monthlyData($period);
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('Saku Baiman')
            ->setTitle('Laporan Bulanan ' . $data['periodLabel'])
            ->setSubject('Laporan keuangan pribadi')
            ->setDescription('Laporan yang diekspor dari Saku Baiman.');

        $summary = $spreadsheet->getActiveSheet();
        $summary->setTitle('Ringkasan');
        $summary->mergeCells('A1:D1');
        $summary->setCellValue('A1', 'SAKU BAIMAN');
        $summary->mergeCells('A2:D2');
        $summary->setCellValue('A2', 'BARASIH  •  AMAN  •  NYAMAN');
        $summary->mergeCells('A4:D4');
        $summary->setCellValue('A4', 'LAPORAN KEUANGAN BULANAN');
        $summary->mergeCells('A5:D5');
        $summary->setCellValue('A5', $data['periodLabel']);
        $summary->fromArray([
            ['INDIKATOR', 'NOMINAL', 'KETERANGAN', ''],
            ['Total Pemasukan', $data['income'], 'Akumulasi transaksi pemasukan pada periode terpilih', ''],
            ['Total Pengeluaran', $data['expense'], 'Akumulasi transaksi pengeluaran pada periode terpilih', ''],
            ['Jumlah Transaksi', count($data['transactions']), 'Jumlah transaksi pemasukan dan pengeluaran', ''],
            ['Jumlah Item', array_sum(array_map('count', $data['itemsByTransaction'])), 'Rincian item dari seluruh transaksi', ''],
        ], null, 'A7');
        $summary->mergeCells('C8:D8');
        $summary->mergeCells('C9:D9');
        $summary->mergeCells('C10:D10');
        $summary->mergeCells('C11:D11');
        $summary->mergeCells('C12:D12');
        $this->styleWorkbookTitle($summary, 'A1:D1', 'A2:D2', 'A4:D4', 'A5:D5');
        $this->styleTableHeader($summary, 'A7:D7');
        $summary->getStyle('A8:D12')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F3F7FC');
        $summary->getStyle('B8:B9')->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]("Rp" #,##0);-');
        $summary->getStyle('B8:B12')->getFont()->setBold(true)->getColor()->setRGB(self::BLUE);
        $summary->getStyle('A7:D12')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_HAIR)->getColor()->setRGB('DCE6F1');
        $summary->getColumnDimension('A')->setWidth(26);
        $summary->getColumnDimension('B')->setWidth(22);
        $summary->getColumnDimension('C')->setWidth(34);
        $summary->getColumnDimension('D')->setWidth(24);
        $summary->getRowDimension(1)->setRowHeight(32);
        $summary->getRowDimension(4)->setRowHeight(24);
        $summary->freezePane('A8');

        $transactionSheet = $spreadsheet->createSheet();
        $transactionSheet->setTitle('Rincian Transaksi');
        $transactionSheet->mergeCells('A1:J1');
        $transactionSheet->setCellValue('A1', 'RINCIAN TRANSAKSI — ' . strtoupper($data['periodLabel']));
        $transactionSheet->fromArray([[
            'ID', 'Tanggal', 'Jenis', 'Deskripsi Transaksi', 'Nama Item',
            'Kategori', 'Subkategori', 'Catatan Item', 'Nominal Item', 'Total Transaksi',
        ]], null, 'A3');
        $line = 4;
        foreach ($data['transactions'] as $transaction) {
            $transactionItems = $data['itemsByTransaction'][(int) $transaction['id']] ?? [];
            if (!$transactionItems) {
                $transactionItems = [[
                    'item_name' => $transaction['description'],
                    'category_name' => '-',
                    'subcategory_name' => '-',
                    'item_notes' => $transaction['notes'] ?? '',
                    'amount' => $transaction['total_amount'],
                ]];
            }
            foreach ($transactionItems as $index => $item) {
                $transactionSheet->fromArray([[
                    (int) $transaction['id'],
                    $transaction['transaction_date'],
                    $transaction['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran',
                    $index === 0 ? $transaction['description'] : '',
                    $item['item_name'],
                    $item['category_name'],
                    $item['subcategory_name'],
                    $item['item_notes'] ?? '',
                    (float) $item['amount'],
                    $index === 0 ? (float) $transaction['total_amount'] : null,
                ]], null, 'A' . $line++);
            }
        }
        $this->styleDataSheet($transactionSheet, 'A1:J1', 'A3:J3', $line - 1);
        foreach (['A' => 9, 'B' => 14, 'C' => 16, 'D' => 30, 'E' => 26, 'F' => 22, 'G' => 22, 'H' => 28, 'I' => 19, 'J' => 20] as $column => $width) {
            $transactionSheet->getColumnDimension($column)->setWidth($width);
        }
        $transactionSheet->getStyle('I4:J' . max(4, $line - 1))->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]("Rp" #,##0);-');
        $transactionSheet->getStyle('I4:J' . max(4, $line - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $budgetSheet = $spreadsheet->createSheet();
        $budgetSheet->setTitle('Anggaran');
        $budgetSheet->mergeCells('A1:F1');
        $budgetSheet->setCellValue('A1', 'MONITORING ANGGARAN — ' . strtoupper($data['periodLabel']));
        $budgetSheet->fromArray([['Kategori', 'Subkategori', 'Pagu', 'Realisasi', 'Sisa Anggaran', 'Persentase'] ], null, 'A3');
        $line = 4;
        foreach ($data['budgets'] as $budget) {
            $amount = (float) $budget['budget'];
            $realization = (float) $budget['realization'];
            $budgetSheet->fromArray([[
                $budget['category_name'], $budget['subcategory_name'], $amount,
                $realization, $amount - $realization,
                $amount > 0 ? $realization / $amount : 0,
            ]], null, 'A' . $line++);
        }
        $this->styleDataSheet($budgetSheet, 'A1:F1', 'A3:F3', $line - 1);
        foreach (['A' => 24, 'B' => 26, 'C' => 20, 'D' => 20, 'E' => 20, 'F' => 16] as $column => $width) {
            $budgetSheet->getColumnDimension($column)->setWidth($width);
        }
        $budgetSheet->getStyle('C4:E' . max(4, $line - 1))->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]("Rp" #,##0);-');
        $budgetSheet->getStyle('F4:F' . max(4, $line - 1))->getNumberFormat()->setFormatCode('0.0%');

        $savingsSheet = $spreadsheet->createSheet();
        $savingsSheet->setTitle('Mutasi Tabungan');
        $savingsSheet->mergeCells('A1:D1');
        $savingsSheet->setCellValue('A1', 'MUTASI TABUNGAN — ' . strtoupper($data['periodLabel']));
        $savingsSheet->fromArray([['Tanggal', 'Arah Mutasi', 'Keterangan', 'Nominal']], null, 'A3');
        $line = 4;
        foreach ($data['savings'] as $movement) {
            $savingsSheet->fromArray([[
                $movement['movement_date'],
                $movement['direction'] === 'in' ? 'Masuk Tabungan' : 'Kembali ke Kas Utama',
                $movement['description'],
                (float) $movement['amount'],
            ]], null, 'A' . $line++);
        }
        $this->styleDataSheet($savingsSheet, 'A1:D1', 'A3:D3', $line - 1);
        foreach (['A' => 16, 'B' => 25, 'C' => 40, 'D' => 22] as $column => $width) {
            $savingsSheet->getColumnDimension($column)->setWidth($width);
        }
        $savingsSheet->getStyle('D4:D' . max(4, $line - 1))->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]("Rp" #,##0);-');

        $spreadsheet->setActiveSheetIndex(0);
        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $output = (string) ob_get_clean();
        $this->audit('export_excel', 'report', null, ['type' => 'monthly', 'period' => $period]);
        return $this->response->download('Saku-Baiman-Laporan-Bulanan-' . $period . '.xlsx', $output);
    }

    public function exportAnnualPdf()
    {
        $year = $this->validYear((int) ($this->request->getGet('tahun') ?: date('Y')));
        $data = $this->annualData($year);
        $html = view('atlas/keuangan-home/reports/annual_pdf', ['data' => $data]);
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();
        $this->audit('export_pdf', 'report', null, ['type' => 'annual', 'year' => $year]);
        return $this->response->download('Saku-Baiman-Laporan-Tahunan-' . $year . '.pdf', $pdf->output());
    }

    public function exportAnnualXlsx()
    {
        $year = $this->validYear((int) ($this->request->getGet('tahun') ?: date('Y')));
        $data = $this->annualData($year);
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()->setCreator('Saku Baiman')->setTitle('Laporan Tahunan ' . $year);
        $summary = $spreadsheet->getActiveSheet();
        $summary->setTitle('Rekap Bulanan');
        $summary->mergeCells('A1:E1');
        $summary->setCellValue('A1', 'SAKU BAIMAN — LAPORAN TAHUNAN ' . $year);
        $summary->mergeCells('A2:E2');
        $summary->setCellValue('A2', 'BARASIH  •  AMAN  •  NYAMAN');
        $summary->fromArray([['BULAN', 'PEMASUKAN', 'PENGELUARAN', 'JUMLAH TRANSAKSI', 'SELISIH PEMASUKAN - PENGELUARAN']], null, 'A4');
        $row = 5;
        foreach ($data['months'] as $month) {
            $summary->fromArray([[
                $month['label'], $month['income'], $month['expense'], $month['transaction_count'],
                $month['income'] - $month['expense'],
            ]], null, 'A' . $row++);
        }
        $summary->fromArray([['TOTAL', $data['income'], $data['expense'], count($data['transactions']), $data['income'] - $data['expense']]], null, 'A17');
        $summary->getStyle('A1:E1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::NAVY);
        $summary->getStyle('A1:E1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB('FFFFFF');
        $summary->getStyle('A2:E2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::BLUE);
        $summary->getStyle('A2:E2')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $summary->getStyle('A1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $this->styleTableHeader($summary, 'A4:E4');
        $summary->getStyle('A17:E17')->getFont()->setBold(true)->getColor()->setRGB(self::NAVY);
        $summary->getStyle('A17:E17')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E4F3F8');
        $summary->getStyle('B5:C17')->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]("Rp" #,##0);-');
        $summary->getStyle('E5:E17')->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]("Rp" #,##0);-');
        foreach (['A' => 20, 'B' => 23, 'C' => 23, 'D' => 20, 'E' => 34] as $column => $width) {
            $summary->getColumnDimension($column)->setWidth($width);
        }
        $summary->freezePane('A5');

        $detail = $spreadsheet->createSheet();
        $detail->setTitle('Rincian Transaksi');
        $detail->mergeCells('A1:I1');
        $detail->setCellValue('A1', 'RINCIAN TRANSAKSI TAHUN ' . $year);
        $detail->fromArray([['ID', 'Tanggal', 'Jenis', 'Deskripsi', 'Nama Item', 'Kategori', 'Subkategori', 'Catatan Item', 'Nominal Item']], null, 'A3');
        $row = 4;
        foreach ($data['transactions'] as $transaction) {
            $transactionItems = $data['itemsByTransaction'][(int) $transaction['id']] ?? [];
            if (!$transactionItems) {
                $transactionItems = [[
                    'item_name' => $transaction['description'], 'category_name' => '-',
                    'subcategory_name' => '-', 'item_notes' => $transaction['notes'] ?? '',
                    'amount' => $transaction['total_amount'],
                ]];
            }
            foreach ($transactionItems as $index => $item) {
                $detail->fromArray([[
                    (int) $transaction['id'], $transaction['transaction_date'],
                    $transaction['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran',
                    $index === 0 ? $transaction['description'] : '', $item['item_name'],
                    $item['category_name'], $item['subcategory_name'], $item['item_notes'] ?? '',
                    (float) $item['amount'],
                ]], null, 'A' . $row++);
            }
        }
        $this->styleDataSheet($detail, 'A1:I1', 'A3:I3', $row - 1);
        foreach (['A' => 9, 'B' => 14, 'C' => 16, 'D' => 30, 'E' => 26, 'F' => 22, 'G' => 22, 'H' => 28, 'I' => 20] as $column => $width) {
            $detail->getColumnDimension($column)->setWidth($width);
        }
        $detail->getStyle('I4:I' . max(4, $row - 1))->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]("Rp" #,##0);-');

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $output = (string) ob_get_clean();
        $this->audit('export_excel', 'report', null, ['type' => 'annual', 'year' => $year]);
        return $this->response->download('Saku-Baiman-Laporan-Tahunan-' . $year . '.xlsx', $output);
    }

    private function validYear(int $year): int
    {
        return ($year >= 2000 && $year <= 2100) ? $year : (int) date('Y');
    }

    private function styleWorkbookTitle($sheet, string $brandRange, string $taglineRange, string $titleRange, string $subtitleRange): void
    {
        $sheet->getStyle($brandRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::NAVY);
        $sheet->getStyle($brandRange)->getFont()->setBold(true)->setSize(18)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle($brandRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle($taglineRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::BLUE);
        $sheet->getStyle($taglineRange)->getFont()->setBold(true)->setSize(9)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle($titleRange)->getFont()->setBold(true)->setSize(13)->getColor()->setRGB(self::NAVY);
        $sheet->getStyle($subtitleRange)->getFont()->setItalic(true)->getColor()->setRGB(self::MUTED);
        $sheet->getStyle('A1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
    }

    private function styleTableHeader($sheet, string $range): void
    {
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::NAVY);
        $sheet->getStyle($range)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $sheet->getRowDimension((int) preg_replace('/[^0-9]/', '', explode(':', $range)[0]))->setRowHeight(30);
    }

    private function styleDataSheet($sheet, string $titleRange, string $headerRange, int $lastRow): void
    {
        $sheet->getStyle($titleRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::NAVY);
        $sheet->getStyle($titleRange)->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle($titleRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(30);
        $this->styleTableHeader($sheet, $headerRange);
        if ($lastRow >= 4) {
            $sheet->getStyle('A4:' . preg_replace('/[0-9]/', '', explode(':', $headerRange)[1]) . $lastRow)
                ->getBorders()->getBottom()->setBorderStyle(Border::BORDER_HAIR)->getColor()->setRGB('DFE7F0');
            for ($r = 4; $r <= $lastRow; $r++) {
                if ($r % 2 === 0) {
                    $sheet->getStyle('A' . $r . ':' . preg_replace('/[0-9]/', '', explode(':', $headerRange)[1]) . $r)
                        ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F3F7FC');
                }
            }
        }
        $sheet->freezePane('A4');
        if ($lastRow >= 4) {
            $startCell = explode(':', $headerRange)[0];
            $endColumn = preg_replace('/[0-9]/', '', explode(':', $headerRange)[1]);
            $sheet->setAutoFilter($startCell . ':' . $endColumn . $lastRow);
        }
    }
}
