<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;
use Throwable;

class SavingPublikController extends BaseController
{
    public function data(string $slug): \\CodeIgniter\\HTTP\\ResponseInterface
    {
        try {
            $db=db_connect();
            $workspace=$db->table('workspace')->where('kode_workspace','OFFICE')->where('status_aktif',1)->get()->getRowArray();
            if(!$workspace)return $this->response->setStatusCode(404)->setJSON(['berhasil'=>false,'pesan'=>'Data Saving tidak tersedia.']);
            $periode=$db->table('saving_periode')->where('workspace_id',(int)$workspace['id'])->orderBy('tahun','DESC')->get()->getRowArray();
            if(!$periode)return $this->response->setStatusCode(404)->setJSON(['berhasil'=>false,'pesan'=>'Periode Saving tidak tersedia.']);
            $daftar=$db->table('saving_kategori')->where('periode_id',(int)$periode['id'])->where('status_aktif',1)->get()->getResultArray();
            $cocok=array_values(array_filter($daftar,static function($item)use($slug){
                $teks=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$item['nama_kategori']);
                return strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/','-',(string)$teks),'-'))===strtolower($slug);
            }));
            if(count($cocok)!==1)return $this->response->setStatusCode(404)->setJSON(['berhasil'=>false,'pesan'=>'Kategori Saving tidak ditemukan.']);
            $dari=trim((string)$this->request->getGet('dari'));$sampai=trim((string)$this->request->getGet('sampai'));
            foreach([$dari,$sampai] as $tanggal)if($tanggal!==''&&!preg_match('/^\\d{4}-\\d{2}-\\d{2}$/',$tanggal))return $this->response->setStatusCode(422)->setJSON(['berhasil'=>false,'pesan'=>'Format tanggal filter tidak valid.']);
            $hasil=(new \\App\\Libraries\\LayananSaving())->halamanTransaksi((int)$cocok[0]['id'],
                max(1,(int)$this->request->getGet('halaman')),(int)($this->request->getGet('per_halaman')?:25),
                trim((string)$this->request->getGet('cari')),$dari,$sampai);
            return $this->response->setJSON(['berhasil'=>true,'data'=>$hasil]);
        }catch(Throwable $e){
            log_message('error','Memuat data Saving publik gagal: {pesan}',['pesan'=>$e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['berhasil'=>false,'pesan'=>'Data transaksi gagal dimuat.']);
        }
    }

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
        $halamanAwal = (new \\App\\Libraries\\LayananSaving())->halamanTransaksi((int)$kategori['id'],1,25);
        $saldoAkhir = $halamanAwal['saldo_akhir'];

        return view('atlas/saving/publik', [
            'judul' => 'Saving ' . $kategori['nama_kategori'],
            'kategori' => $kategori,
            'periode' => $periode,
            'transaksi' => $halamanAwal['transaksi'],
            'pagination' => $halamanAwal,
            'saldoAkhir' => $saldoAkhir,
            'slugKategori' => $slugDicari,
        ]);
    }
}
