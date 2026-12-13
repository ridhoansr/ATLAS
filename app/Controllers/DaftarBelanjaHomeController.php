<?php

namespace App\Controllers;

use App\Libraries\LayananDaftarBelanjaHome;
use App\Libraries\LayananHakAkses;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;
use Throwable;

class DaftarBelanjaHomeController extends BaseController
{
    private function boleh(string $aksi): bool
    {
        return (new LayananHakAkses())->boleh(
            (int) session()->get('pengguna_id'),
            (int) session()->get('workspace_id'),
            'belanja.' . $aksi
        );
    }

    private function json(array $data, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON($data + ['csrf_hash' => csrf_hash()]);
    }

    private function payload(): array
    {
        if (str_contains(strtolower($this->request->getHeaderLine('Content-Type')), 'application/json')) {
            return $this->request->getJSON(true) ?? [];
        }
        return $this->request->getPost() ?? [];
    }

    private function identitas(): array
    {
        return [(int) session()->get('pengguna_id'), (int) session()->get('workspace_id')];
    }

    public function index()
    {
        if (!$this->boleh('lihat')) return redirect()->to(site_url('home'))->with('pesan_gagal', 'Anda tidak memiliki izin melihat daftar belanja.');
        try {
            // Status kunci mengikuti pilihan terakhir pengguna di sesi ini.
            // Membuka periode/halaman ulang tidak mengubah mode secara otomatis.
            $terbuka = session()->get('home_belanja_edit_terbuka') === true;
            [$penggunaId, $workspaceId] = $this->identitas();
            $periode = (string) ($this->request->getGet('periode') ?: date('Y-m'));
            $data = (new LayananDaftarBelanjaHome())->data($periode, $penggunaId, $workspaceId);
            return view('atlas/daftar-belanja/index', [
                'judul' => 'Daftar Belanja Bulanan',
                'periode' => $periode,
                'data' => $data,
                'terbuka' => $terbuka,
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Memuat daftar belanja HOME gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return redirect()->to(site_url('home/keuangan'))->with('pesan_gagal', 'Daftar belanja gagal dimuat.');
        }
    }

    public function bukaKunci(): ResponseInterface
    {
        if (!$this->boleh('ubah')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin membuka pengeditan.'], 403);
        session()->set('home_belanja_edit_terbuka', true);
        return $this->json(['berhasil' => true, 'pesan' => 'Mode pengeditan dibuka.']);
    }

    public function kunci(): ResponseInterface
    {
        session()->set('home_belanja_edit_terbuka', false);
        return $this->json(['berhasil' => true, 'pesan' => 'Daftar belanja dikunci.']);
    }

    private function wajibTerbuka(): ?ResponseInterface
    {
        if (session()->get('home_belanja_edit_terbuka') !== true) {
            return $this->json(['berhasil' => false, 'pesan' => 'Daftar belanja terkunci. Buka kunci pengeditan terlebih dahulu.'], 423);
        }
        return null;
    }

    public function status(int $id): ResponseInterface
    {
        if (!$this->boleh('ubah')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengubah status pembelian.'], 403);
        try {
            [$penggunaId, $workspaceId] = $this->identitas();
            $status = (new LayananDaftarBelanjaHome())->ubahStatus($id, $penggunaId, $workspaceId);
            return $this->json(['berhasil' => true, 'sudah_dibeli' => $status, 'pesan' => $status ? 'Ditandai sudah dibeli.' : 'Status pembelian dibatalkan.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 404);
        } catch (Throwable $e) {
            log_message('error', 'Mengubah status item belanja gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Status pembelian gagal diperbarui.'], 500);
        }
    }

    public function ubahItem(int $id): ResponseInterface
    {
        if (!$this->boleh('ubah')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengubah item.'], 403);
        if ($blokir = $this->wajibTerbuka()) return $blokir;
        try {
            [$penggunaId, $workspaceId] = $this->identitas();
            $hasil = (new LayananDaftarBelanjaHome())->ubahItem($id, $this->payload(), $penggunaId, $workspaceId);
            return $this->json(['berhasil' => true, 'data' => $hasil, 'pesan' => 'Perubahan tersimpan.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Mengubah item belanja gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Perubahan item gagal disimpan.'], 500);
        }
    }

    public function simpanProduk(): ResponseInterface
    {
        $payload = $this->payload();
        $idProduk = (int) ($payload['id'] ?? 0);
        if ($idProduk > 0 && !$this->boleh('ubah')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengubah produk.'], 403);
        if ($idProduk === 0 && !$this->boleh('tambah')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin menambah produk.'], 403);
        if ($blokir = $this->wajibTerbuka()) return $blokir;
        try {
            [$penggunaId, $workspaceId] = $this->identitas();
            $id = (new LayananDaftarBelanjaHome())->simpanProduk(
                $payload, (string) ($payload['periode'] ?? date('Y-m')), $penggunaId, $workspaceId
            );
            return $this->json(['berhasil' => true, 'id' => $id, 'pesan' => 'Produk berhasil disimpan.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Menyimpan produk belanja gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Produk gagal disimpan.'], 500);
        }
    }

    public function nonaktifkanProduk(int $id): ResponseInterface
    {
        if (!$this->boleh('hapus')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin menonaktifkan produk.'], 403);
        if ($blokir = $this->wajibTerbuka()) return $blokir;
        try {
            [$penggunaId, $workspaceId] = $this->identitas();
            (new LayananDaftarBelanjaHome())->nonaktifkanProduk(
                $id, (string) ($this->request->getPost('periode') ?? date('Y-m')), $penggunaId, $workspaceId
            );
            return $this->json(['berhasil' => true, 'pesan' => 'Produk dinonaktifkan dan dihapus dari daftar periode ini.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 404);
        } catch (Throwable $e) {
            log_message('error', 'Menonaktifkan produk belanja gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Produk gagal dinonaktifkan.'], 500);
        }
    }

    public function urutkan(): ResponseInterface
    {
        if (!$this->boleh('ubah')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengurutkan item.'], 403);
        if ($blokir = $this->wajibTerbuka()) return $blokir;
        try {
            $payload = $this->payload();
            [$penggunaId, $workspaceId] = $this->identitas();
            (new LayananDaftarBelanjaHome())->urutkan(
                $payload['ids'] ?? [], (string) ($payload['periode'] ?? date('Y-m')), $penggunaId, $workspaceId
            );
            return $this->json(['berhasil' => true, 'pesan' => 'Urutan produk tersimpan.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Mengurutkan item belanja gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Urutan produk gagal disimpan.'], 500);
        }
    }
}
