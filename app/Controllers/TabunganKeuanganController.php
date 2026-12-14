<?php

namespace App\Controllers;

class TabunganKeuanganController extends SakuBaimanController
{
    /**
     * Menampilkan saldo akhir dan aktivitas tabungan berdasarkan periode.
     * Saldo akhir periode tetap akumulatif sampai tanggal terakhir bulan terpilih.
     */
    public function index()
    {
        $db = $this->db();

        $bulan = (int) ($this->request->getGet('bulan') ?? date('m'));
        $tahun = (int) ($this->request->getGet('tahun') ?? date('Y'));

        if ($bulan < 1 || $bulan > 12) {
            $bulan = (int) date('m');
        }
        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = (int) date('Y');
        }

        $periode = sprintf('%04d-%02d', $tahun, $bulan);
        $tanggalAwal = $periode . '-01';
        $tanggalAkhir = date('Y-m-t', strtotime($tanggalAwal));

        // Ringkasan aktivitas hanya untuk bulan yang sedang dipilih.
        $totalMasukBulan = (float) $db->table('savings_movements')
            ->selectSum('amount', 'total')
            ->where('direction', 'in')
            ->where('movement_date >=', $tanggalAwal)
            ->where('movement_date <=', $tanggalAkhir)
            ->get()->getRow('total');

        $totalKembaliBulan = (float) $db->table('savings_movements')
            ->selectSum('amount', 'total')
            ->where('direction', 'out')
            ->where('movement_date >=', $tanggalAwal)
            ->where('movement_date <=', $tanggalAkhir)
            ->get()->getRow('total');

        // Saldo akhir periode adalah akumulasi seluruh mutasi sampai akhir bulan terpilih.
        $akumulasiMasuk = (float) $db->table('savings_movements')
            ->selectSum('amount', 'total')
            ->where('direction', 'in')
            ->where('movement_date <=', $tanggalAkhir)
            ->get()->getRow('total');

        $akumulasiKembali = (float) $db->table('savings_movements')
            ->selectSum('amount', 'total')
            ->where('direction', 'out')
            ->where('movement_date <=', $tanggalAkhir)
            ->get()->getRow('total');

        // Riwayat hanya menampilkan transaksi pada bulan dan tahun terpilih.
        $rows = $db->table('savings_movements')
            ->where('movement_date >=', $tanggalAwal)
            ->where('movement_date <=', $tanggalAkhir)
            ->orderBy('movement_date', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()->getResultArray();

        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $tahunSekarang = (int) date('Y');
        $daftarTahun = range(min(2000, $tahun), max($tahunSekarang + 2, $tahun));

        // Untuk periode berjalan, tanggal formulir menggunakan hari ini.
        // Untuk periode lain, gunakan tanggal pertama pada bulan yang dipilih.
        $tanggalForm = date('Y-m') === $periode ? date('Y-m-d') : $tanggalAwal;

        return view('atlas/keuangan-home/savings/index', [
            'title' => 'Tabungan',
            'activeMenu' => 'tabungan',
            'bulan' => $bulan,
            'tahun' => $tahun,
            'periode' => $periode,
            'namaPeriode' => $namaBulan[$bulan] . ' ' . $tahun,
            'daftarTahun' => $daftarTahun,
            'tanggalForm' => $tanggalForm,
            'saldoAkhirPeriode' => $akumulasiMasuk - $akumulasiKembali,
            'totalMasukBulan' => $totalMasukBulan,
            'totalKembaliBulan' => $totalKembaliBulan,
            'penambahanBersihBulan' => $totalMasukBulan - $totalKembaliBulan,
            'rows' => $rows,
        ]);
    }

    public function store()
    {
        return $this->save(null);
    }

    public function update(int $id)
    {
        return $this->save($id);
    }

    private function save(?int $id)
    {
        $db = $this->db();
        $date = (string) $this->request->getPost('movement_date');
        $dir = (string) $this->request->getPost('direction');
        $amt = (float) $this->request->getPost('amount');
        $desc = trim((string) $this->request->getPost('description'));

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            || !in_array($dir, ['in', 'out'], true)
            || $amt <= 0
            || $desc === '') {
            return redirect()->back()->with('error', 'Tanggal, jenis transfer, nominal, dan keterangan wajib diisi.');
        }

        // Pastikan tanggal kalender benar, bukan sekadar cocok dengan pola.
        $tanggalValid = \DateTime::createFromFormat('Y-m-d', $date);
        if (!$tanggalValid || $tanggalValid->format('Y-m-d') !== $date) {
            return redirect()->back()->with('error', 'Tanggal transfer tidak valid.');
        }

        if ($this->isPeriodClosed($date)) {
            return redirect()->back()->with('error', 'Periode transfer sudah ditutup.');
        }

        $old = $id
            ? $db->table('savings_movements')->where('id', $id)->get()->getRowArray()
            : null;
        if ($id && !$old) {
            return redirect()->back()->with('error', 'Transfer tidak ditemukan.');
        }
        if ($old && $this->isPeriodClosed($old['movement_date'])) {
            return redirect()->back()->with('error', 'Periode transfer lama sudah ditutup.');
        }

        // Validasi saldo menggunakan posisi saldo keseluruhan saat ini.
        $allIn = (float) $db->table('savings_movements')->selectSum('amount', 'total')
            ->where('direction', 'in')->get()->getRow('total');
        $allOut = (float) $db->table('savings_movements')->selectSum('amount', 'total')
            ->where('direction', 'out')->get()->getRow('total');

        $saldoTersedia = $allIn - $allOut;
        if ($old) {
            $saldoTersedia += $old['direction'] === 'in'
                ? -(float) $old['amount']
                : (float) $old['amount'];
        }

        if ($dir === 'out' && $amt > $saldoTersedia) {
            return redirect()->back()->with('error', 'Saldo tabungan tidak mencukupi.');
        }

        $data = [
            'movement_date' => $date,
            'direction' => $dir,
            'amount' => $amt,
            'description' => $desc,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($id) {
            $db->table('savings_movements')->where('id', $id)->update($data);
        } else {
            $db->table('savings_movements')->insert($data + [
                'created_by' => session()->get('user_id'),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        $recordId = $id ?: (int) $db->insertID();
        $this->audit($id ? 'update' : 'create', 'savings_transfer', $recordId, [
            'direction' => $dir,
            'amount' => $amt,
            'date' => $date,
        ]);

        return redirect()->to(site_url('tabungan') . '?bulan=' . (int) date('m', strtotime($date)) . '&tahun=' . (int) date('Y', strtotime($date)))
            ->with('success', 'Transfer tabungan berhasil disimpan.');
    }

    public function delete(int $id)
    {
        $db = $this->db();
        $row = $db->table('savings_movements')->where('id', $id)->get()->getRowArray();
        if (!$row) {
            return redirect()->back()->with('error', 'Transfer tidak ditemukan.');
        }

        if ($this->isPeriodClosed($row['movement_date'])) {
            return redirect()->back()->with('error', 'Periode sudah ditutup.');
        }

        $totalMasuk = (float) $db->table('savings_movements')->selectSum('amount', 'total')
            ->where('direction', 'in')->get()->getRow('total');
        $totalKeluar = (float) $db->table('savings_movements')->selectSum('amount', 'total')
            ->where('direction', 'out')->get()->getRow('total');

        if ($row['direction'] === 'in' && ($totalMasuk - $totalKeluar - (float) $row['amount']) < 0) {
            return redirect()->back()->with('error', 'Transfer masuk tidak dapat dihapus karena saldo sudah digunakan.');
        }

        $db->table('savings_movements')->where('id', $id)->delete();
        $this->audit('delete', 'savings_transfer', $id, [
            'direction' => $row['direction'],
            'amount' => $row['amount'],
            'date' => $row['movement_date'],
        ]);

        $bulan = (int) date('m', strtotime($row['movement_date']));
        $tahun = (int) date('Y', strtotime($row['movement_date']));

        return redirect()->to(site_url('tabungan') . '?bulan=' . $bulan . '&tahun=' . $tahun)
            ->with('success', 'Catatan transfer dihapus dan saldo dihitung ulang.');
    }
}
