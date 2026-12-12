<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;
use Throwable;

class SavingPublikController extends BaseController
{
    public function index(string $slug)
    {
        $db = db_connect();
        $workspace = $db->table('workspace')->where('kode_workspace', 'OFFICE')
            ->where('status_aktif', 1)->get()->getRowArray();

        if (!$workspace) {
            throw PageNotFoundException::forPageNotFound('Data Saving publik tidak tersedia.');
        }

        // Ambil periode terbaru yang sudah ada; halaman publik tidak membuat periode baru.
        $periode = $db->table('saving_periode')->where('workspace_id', (int) $workspace['id'])
            ->orderBy('tahun', 'DESC')->get()->getRowArray();

        if (!$periode) {
            throw PageNotFoundException::forPageNotFound('Periode Saving belum tersedia.');
        }

        $daftarKategori = $db->table('saving_kategori')
            ->where('periode_id', (int) $periode['id'])
            ->where('status_aktif', 1)->orderBy('urutan')->orderBy('id')->get()->getResultArray();

        $slugDicari = strtolower(trim($slug));
        $cocok = [];
        foreach ($daftarKategori as $item) {
            $teksSlug = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $item['nama_kategori']);
            $slugKategori = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', (string) $teksSlug), '-'));
            if ($slugKategori === $slugDicari) $cocok[] = $item;
        }

        // Slug yang bentrok tidak boleh menampilkan kategori yang salah.
        if (count($cocok) !== 1) {
            throw PageNotFoundException::forPageNotFound('Kategori Saving tidak ditemukan atau alamatnya tidak unik.');
        }

        $kategori = $cocok[0];
        $transaksi = $db->table('saving_transaksi')
            ->where('kategori_id', (int) $kategori['id'])
            ->orderBy('tanggal', 'ASC')->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')
            ->get()->getResultArray();

        $saldo = (float) $kategori['saldo_awal'];
        foreach ($transaksi as &$baris) {
            $saldo += (float) $baris['masuk'] - (float) $baris['keluar'];
            $baris['saldo'] = $saldo;
        }
        unset($baris);

        return view('atlas/saving/publik', [
            'judul' => 'Saving ' . $kategori['nama_kategori'],
            'kategori' => $kategori,
            'periode' => $periode,
            'transaksi' => $transaksi,
            'saldoAkhir' => $saldo,
            'slugKategori' => $slugDicari,
        ]);
    }
}
