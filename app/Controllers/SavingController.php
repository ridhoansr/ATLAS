<?php

namespace App\Controllers;

use App\Libraries\LayananHakAkses;
use App\Libraries\LayananSaving;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;
use Throwable;

class SavingController extends BaseController
{
    private function workspaceId(): int
    {
        return strtoupper((string) session()->get('workspace_kode')) === 'OFFICE'
            ? (int) session()->get('workspace_id') : 0;
    }

    private function boleh(string $aksi): bool
    {
        return $this->bolehKode('saving.' . $aksi);
    }

    private function bolehKode(string $kode): bool
    {
        return (new LayananHakAkses())->boleh(
            (int) session()->get('pengguna_id'), $this->workspaceId(), $kode
        );
    }

    private function json(array $data, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON($data + ['csrf_hash' => csrf_hash()]);
    }

    private function payload(): array
    {
        $jenis = strtolower((string) $this->request->getHeaderLine('Content-Type'));
        if (str_contains($jenis, 'application/json')) return $this->request->getJSON(true) ?? [];
        return $this->request->getPost() ?? [];
    }

    public function index()
    {
        if (!$this->boleh('lihat')) return redirect()->to(site_url('office'))->with('pesan_gagal', 'Anda tidak memiliki izin melihat Saving.');
        return view('atlas/saving/index', ['judul' => 'Saving']);
    }

    public function data(): ResponseInterface
    {
        if (!$this->boleh('lihat')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin melihat Saving.'], 403);
        try {
            $tahun = (int) ($this->request->getGet('tahun') ?: date('Y'));
            return $this->json(['berhasil' => true, 'data' => (new LayananSaving())->ringkasan($this->workspaceId(), $tahun, false)]);
        } catch (Throwable $e) {
            log_message('error', 'Memuat Saving gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Data Saving gagal dimuat.'], 500);
        }
    }

    public function halamanTransaksi(int $kategoriId): ResponseInterface
    {
        if (!$this->boleh('lihat')) return $this->json(['berhasil'=>false,'pesan'=>'Anda tidak memiliki izin melihat transaksi.'],403);
        try {
            $tanggalDari=trim((string)$this->request->getGet('dari'));
            $tanggalSampai=trim((string)$this->request->getGet('sampai'));
            foreach ([$tanggalDari,$tanggalSampai] as $tanggal) {
                if ($tanggal!=='' && !preg_match('/^\\d{4}-\\d{2}-\\d{2}$/',$tanggal)) throw new RuntimeException('Format tanggal filter tidak valid.');
            }
            $hasil=(new LayananSaving())->halamanTransaksi($kategoriId,max(1,(int)$this->request->getGet('halaman')),
                (int)($this->request->getGet('per_halaman')?:25),trim((string)$this->request->getGet('cari')),$tanggalDari,$tanggalSampai);
            return $this->json(['berhasil'=>true,'data'=>$hasil]);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil'=>false,'pesan'=>$e->getMessage()],422);
        } catch (Throwable $e) {
            log_message('error','Memuat halaman transaksi Saving gagal: {pesan}',['pesan'=>$e->getMessage()]);
            return $this->json(['berhasil'=>false,'pesan'=>'Transaksi gagal dimuat.'],500);
        }
    }

    public function kategori(): ResponseInterface
    {
        if (!$this->bolehKode('saving.kategori.tambah')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin menambah kategori.'], 403);
        try {
            $id = (new LayananSaving())->simpanKategori($this->payload(), $this->workspaceId(), (int) session()->get('pengguna_id'));
            return $this->json(['berhasil' => true, 'id' => $id, 'pesan' => 'Kategori berhasil ditambahkan.'], 201);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Menyimpan kategori Saving gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Kategori gagal disimpan.'], 500);
        }
    }

    public function saldoAwal(int $id): ResponseInterface
    {
        if (!$this->bolehKode('saving.saldo_awal.ubah')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengubah saldo awal.'], 403);
        try {
            (new LayananSaving())->ubahSaldoAwal($id, $this->payload(), $this->workspaceId());
            return $this->json(['berhasil' => true, 'pesan' => 'Saldo awal berhasil diperbarui.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Mengubah saldo awal Saving gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Saldo awal gagal diperbarui.'], 500);
        }
    }

    public function transaksi(): ResponseInterface
    {
        $data = $this->payload();
        $id = (int) ($data['id'] ?? 0);
        if (!$this->bolehKode($id ? 'saving.transaksi.ubah' : 'saving.transaksi.tambah')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengelola transaksi.'], 403);
        try {
            $id = (new LayananSaving())->simpanTransaksi($data, $this->workspaceId(), (int) session()->get('pengguna_id'));
            return $this->json(['berhasil' => true, 'id' => $id, 'pesan' => 'Transaksi berhasil disimpan.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Menyimpan transaksi Saving gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Transaksi gagal disimpan.'], 500);
        }
    }

    public function hapusKategori(int $id): ResponseInterface
    {
        if (!$this->bolehKode('saving.kategori.hapus')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin menghapus kategori.'], 403);
        try {
            (new LayananSaving())->hapusKategori($id, $this->workspaceId());
            return $this->json(['berhasil' => true, 'pesan' => 'Kategori berhasil dihapus.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Menghapus kategori Saving gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Kategori gagal dihapus.'], 500);
        }
    }

    public function hapusTransaksi(int $id): ResponseInterface
    {
        if (!$this->bolehKode('saving.transaksi.hapus')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin menghapus transaksi.'], 403);
        try {
            $kategoriId = (int) $this->request->getPost('kategori_id');
            (new LayananSaving())->hapusTransaksi($id, $kategoriId, $this->workspaceId());
            return $this->json(['berhasil' => true, 'pesan' => 'Transaksi berhasil dihapus.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Menghapus transaksi Saving gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Transaksi gagal dihapus.'], 500);
        }
    }

    public function bukaBuku(): ResponseInterface
    {
        if (!$this->bolehKode('saving.penutupan.buka_kembali')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin membuka kembali buku.'], 403);
        try {
            (new LayananSaving())->bukaBuku((int) $this->request->getPost('periode_id'), $this->workspaceId());
            return $this->json(['berhasil' => true, 'pesan' => 'Periode berhasil dibuka kembali.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Buka buku Saving gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Buka buku gagal diproses.'], 500);
        }
    }

    public function downloadPdf(): ResponseInterface
    {
        if (!$this->bolehKode('saving.pdf.unduh')) return $this->response->setStatusCode(403)->setBody('Anda tidak memiliki izin mengunduh Saving.');
        try {
            if (!class_exists(\Dompdf\Dompdf::class)) throw new RuntimeException('Library PDF belum terpasang. Jalankan composer require dompdf/dompdf.');
            $tahun = (int) ($this->request->getGet('tahun') ?: date('Y'));
            $pilihan = $this->request->getGet('kategori');
            $ids = array_values(array_unique(array_filter(array_map('intval', is_array($pilihan) ? $pilihan : []))));
            if (!$ids) throw new RuntimeException('Pilih minimal satu kategori untuk diunduh.');
            $data = (new LayananSaving())->ringkasan($this->workspaceId(), $tahun);
            $kategori = array_values(array_filter($data['kategori'], static fn ($item) => in_array((int) $item['id'], $ids, true)));
            if (count($kategori) !== count($ids)) throw new RuntimeException('Salah satu kategori tidak ditemukan pada periode yang dipilih.');
            $dompdf = new \Dompdf\Dompdf();
            $dompdf->loadHtml(view('atlas/saving/pdf', ['data' => $data, 'kategori' => $kategori]), 'UTF-8');
            $dompdf->setPaper('A4', 'landscape');
            $dompdf->render();
            return $this->response->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', 'attachment; filename="Saving-' . $tahun . '.pdf"')
                ->setBody($dompdf->output());
        } catch (RuntimeException $e) {
            return $this->response->setStatusCode(422)->setBody($e->getMessage());
        } catch (Throwable $e) {
            log_message('error', 'Download PDF Saving gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setBody('PDF Saving gagal dibuat. Periksa log aplikasi.');
        }
    }

    public function tutupBuku(): ResponseInterface
    {
        if (!$this->bolehKode('saving.penutupan.tutup')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin melakukan tutup buku.'], 403);
        try {
            (new LayananSaving())->tutupBuku((int) $this->request->getPost('periode_id'), $this->workspaceId(), (int) session()->get('pengguna_id'));
            return $this->json(['berhasil' => true, 'pesan' => 'Tutup buku berhasil. Periode berikutnya dapat dibuka.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Tutup buku Saving gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Tutup buku gagal diproses.'], 500);
        }
    }
}
