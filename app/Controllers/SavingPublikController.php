<?php

namespace App\\Controllers;

use CodeIgniter\\Exceptions\\PageNotFoundException;
use Throwable;

class SavingPublikController extends BaseController
{
    private function slugKategori(string $nama): string
    {
        $teks = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nama);
        return strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', (string) $teks), '-'));
    }

    private function kategoriPublik(string $slug): array
    {
        $db = db_connect();
        $workspace = $db->table('workspace')->where('kode_workspace', 'OFFICE')
            ->where('status_aktif', 1)->get()->getRowArray();
        if (!$workspace) throw PageNotFoundException::forPageNotFound('Data Saving publik tidak tersedia.');

        $periode = $db->table('saving_periode')->where('workspace_id', (int) $workspace['id'])
            ->orderBy('tahun', 'DESC')->get()->getRowArray();
        if (!$periode) throw PageNotFoundException::forPageNotFound('Periode Saving belum tersedia.');

        $daftar = $db->table('saving_kategori')->where('periode_id', (int) $periode['id'])
            ->where('status_aktif', 1)->orderBy('urutan')->orderBy('id')->get()->getResultArray();
        $cocok = array_values(array_filter($daftar, fn ($item) => $this->slugKategori($item['nama_kategori']) === strtolower(trim($slug))));
        if (count($cocok) !== 1) throw PageNotFoundException::forPageNotFound('Kategori Saving tidak ditemukan atau alamatnya tidak unik.');

        return [$cocok[0], $periode, $workspace];
    }

    private function ringkasanGrafik(int $kategoriId, float $saldoAwal, int $tahun): array
    {
        $db = db_connect();
        $bulanan = $db->table('saving_transaksi')
            ->select('MONTH(tanggal) AS bulan, COALESCE(SUM(masuk),0) AS masuk, COALESCE(SUM(keluar),0) AS keluar', false)
            ->where('kategori_id', $kategoriId)->where('tanggal >=', $tahun . '-01-01')->where('tanggal <=', $tahun . '-12-31')
            ->groupBy('MONTH(tanggal)')->get()->getResultArray();

        $rekap = [];
        foreach ($bulanan as $row) $rekap[(int) $row['bulan']] = $row;

        $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $masuk = $keluar = $saldo = [];
        $berjalan = $saldoAwal;
        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $nilaiMasuk = (float) ($rekap[$bulan]['masuk'] ?? 0);
            $nilaiKeluar = (float) ($rekap[$bulan]['keluar'] ?? 0);
            $berjalan += $nilaiMasuk - $nilaiKeluar;
            $masuk[] = $nilaiMasuk;
            $keluar[] = $nilaiKeluar;
            $saldo[] = $berjalan;
        }

        $total = $db->table('saving_transaksi')->select('COUNT(*) AS jumlah, COALESCE(SUM(masuk),0) AS masuk, COALESCE(SUM(keluar),0) AS keluar', false)
            ->where('kategori_id', $kategoriId)->get()->getRowArray();

        return [
            'labels' => $labels,
            'masuk' => $masuk,
            'keluar' => $keluar,
            'saldo' => $saldo,
            'jumlah' => (int) ($total['jumlah'] ?? 0),
            'total_masuk' => (float) ($total['masuk'] ?? 0),
            'total_keluar' => (float) ($total['keluar'] ?? 0),
        ];
    }

    public function data(string $slug): \\CodeIgniter\\HTTP\\ResponseInterface
    {
        try {
            [$kategori] = $this->kategoriPublik($slug);
            $dari = trim((string) $this->request->getGet('dari'));
            $sampai = trim((string) $this->request->getGet('sampai'));
            foreach ([$dari, $sampai] as $tanggal) {
                if ($tanggal !== '' && !preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $tanggal)) {
                    return $this->response->setStatusCode(422)->setJSON(['berhasil' => false, 'pesan' => 'Format tanggal filter tidak valid.']);
                }
            }
            $hasil = (new \\App\\Libraries\\LayananSaving())->halamanTransaksi(
                (int) $kategori['id'],
                max(1, (int) $this->request->getGet('halaman')),
                (int) ($this->request->getGet('per_halaman') ?: 25),
                trim((string) $this->request->getGet('cari')),
                $dari,
                $sampai
            );
            return $this->response->setJSON(['berhasil' => true, 'data' => $hasil]);
        } catch (Throwable $e) {
            log_message('error', 'Memuat data Saving publik gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['berhasil' => false, 'pesan' => 'Data transaksi gagal dimuat.']);
        }
    }

    public function index(string $slug)
    {
        [$kategori, $periode] = $this->kategoriPublik($slug);
        $halamanAwal = (new \\App\\Libraries\\LayananSaving())->halamanTransaksi((int) $kategori['id'], 1, 25);
        $grafik = $this->ringkasanGrafik((int) $kategori['id'], (float) $kategori['saldo_awal'], (int) $periode['tahun']);

        return view('atlas/saving/publik', [
            'judul' => 'Saving ' . $kategori['nama_kategori'],
            'kategori' => $kategori,
            'periode' => $periode,
            'transaksi' => $halamanAwal['transaksi'],
            'pagination' => $halamanAwal,
            'saldoAkhir' => $halamanAwal['saldo_akhir'],
            'slugKategori' => strtolower(trim($slug)),
            'grafik' => $grafik,
        ]);
    }
}
