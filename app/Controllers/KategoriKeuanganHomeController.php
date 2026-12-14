<?php

namespace App\Controllers;

use App\Libraries\LayananHakAkses;
use App\Libraries\LayananKategoriKeuanganHome;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;
use Throwable;

class KategoriKeuanganHomeController extends BaseController
{
    private function boleh(string $izin): bool
    {
        return (new LayananHakAkses())->boleh(
            (int) session()->get('pengguna_id'),
            (int) session()->get('workspace_id'),
            'keuangan.' . $izin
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

    public function index()
    {
        if (!$this->boleh('lihat')) {
            return redirect()->to(site_url('home'))->with('pesan_gagal', 'Anda tidak memiliki izin melihat master kategori.');
        }
        return view('atlas/keuangan-home/kategori', ['judul' => 'Kategori Keuangan']);
    }

    public function data(): ResponseInterface
    {
        if (!$this->boleh('lihat')) return $this->json(['berhasil' => false, 'pesan' => 'Akses ditolak.'], 403);
        try {
            $data = (new LayananKategoriKeuanganHome())->daftar(
                (int) session()->get('pengguna_id'), (int) session()->get('workspace_id')
            );
            return $this->json(['berhasil' => true, 'data' => $data]);
        } catch (Throwable $e) {
            log_message('error', 'Memuat master kategori HOME gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Master kategori gagal dimuat.'], 500);
        }
    }

    public function simpanKategori(): ResponseInterface
    {
        if (!$this->boleh('ubah')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengubah kategori.'], 403);
        try {
            $id = (new LayananKategoriKeuanganHome())->simpanKategori(
                $this->payload(), (int) session()->get('pengguna_id'), (int) session()->get('workspace_id')
            );
            return $this->json(['berhasil' => true, 'id' => $id, 'pesan' => 'Kategori berhasil disimpan.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Menyimpan kategori HOME gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Kategori gagal disimpan.'], 500);
        }
    }

    public function simpanSubkategori(): ResponseInterface
    {
        if (!$this->boleh('ubah')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengubah subkategori.'], 403);
        try {
            $id = (new LayananKategoriKeuanganHome())->simpanSubkategori(
                $this->payload(), (int) session()->get('pengguna_id'), (int) session()->get('workspace_id')
            );
            return $this->json(['berhasil' => true, 'id' => $id, 'pesan' => 'Subkategori berhasil disimpan.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Menyimpan subkategori HOME gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Subkategori gagal disimpan.'], 500);
        }
    }

    public function status(string $jenis, int $id): ResponseInterface
    {
        if (!$this->boleh('ubah')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengubah status master.'], 403);
        try {
            $status = (int) ($this->request->getPost('status_aktif') ?? -1);
            (new LayananKategoriKeuanganHome())->ubahStatus(
                $jenis, $id, (int) session()->get('pengguna_id'), (int) session()->get('workspace_id'), $status
            );
            return $this->json(['berhasil' => true, 'pesan' => 'Status berhasil diperbarui.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Mengubah status master kategori HOME gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Status gagal diperbarui.'], 500);
        }
    }
}
