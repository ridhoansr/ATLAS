<?php

namespace App\Controllers;

use App\Services\RealisasiKeuanganService;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;
use Throwable;

class RealisasiKeuanganController extends BaseController
{
    private function workspaceId(): int
    {
        return strtoupper((string) session()->get('workspace_kode')) === 'OFFICE'
            ? (int) session()->get('workspace_id') : 0;
    }

    private function json(array $data, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON($data + ['csrfHash' => csrf_hash()]);
    }

    public function index()
    {
        if (!$this->workspaceId()) return redirect()->to(site_url('workspace'));
        return view('atlas/realisasi-keuangan/index', ['judul' => 'Realisasi Keuangan']);
    }

    public function daftarDpa(): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!$workspaceId) return $this->json(['berhasil' => false, 'pesan' => 'Workspace OFFICE tidak aktif.'], 403);
        $tahun = (int) date('Y');
        $q = db_connect()->table('dpa')->where('workspace_id', $workspaceId)->where('status_aktif', 1)->where('dihapus_pada', null);
        $berjalan = (clone $q)->where('tahun_anggaran', $tahun)->where('status_siklus', 'BERJALAN')->orderBy('nomor_dpa')->get()->getResultArray();
        $belum = (clone $q)->where('tahun_anggaran <', $tahun)->where('status_siklus', 'BELUM_TUTUP_BUKU')->orderBy('tahun_anggaran', 'DESC')->orderBy('nomor_dpa')->get()->getResultArray();
        return $this->json(['berhasil' => true, 'berjalan' => $berjalan, 'belum_tutup_buku' => $belum]);
    }

    public function tutupBuku(int $dpaId): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!$workspaceId) return $this->json(['berhasil' => false, 'pesan' => 'Workspace OFFICE tidak aktif.'], 403);
        $alasan = trim((string) $this->request->getPost('alasan'));
        try {
            (new RealisasiKeuanganService())->tutupBuku($dpaId, $alasan, $workspaceId, (int) session()->get('pengguna_id'));
            return $this->json(['berhasil' => true, 'pesan' => 'DPA berhasil ditutup buku.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Tutup buku DPA gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'DPA gagal ditutup buku.'], 500);
        }
    }

    public function data(int $dpaId): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!$workspaceId) return $this->json(['berhasil' => false, 'pesan' => 'Workspace OFFICE tidak aktif.'], 403);
        try {
            return $this->json(['berhasil' => true] + (new RealisasiKeuanganService())->daftar($workspaceId, $dpaId));
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 404);
        }
    }

    public function riwayat(int $rekeningId): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!$workspaceId) return $this->json(['berhasil' => false, 'pesan' => 'Workspace OFFICE tidak aktif.'], 403);
        try {
            return $this->json(['berhasil' => true, 'data' => (new RealisasiKeuanganService())->riwayat($rekeningId, $workspaceId)]);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 404);
        }
    }

    public function arsip()
    {
        if (!$this->workspaceId()) return redirect()->to(site_url('workspace'));
        return view('atlas/realisasi-keuangan/arsip', ['judul' => 'Arsip DPA']);
    }

    public function daftarArsip(): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!$workspaceId) return $this->json(['berhasil' => false, 'pesan' => 'Workspace OFFICE tidak aktif.'], 403);
        try {
            return $this->json(['berhasil' => true, 'data' => (new RealisasiKeuanganService())->daftarArsip($workspaceId)]);
        } catch (Throwable $e) {
            log_message('error', 'Memuat arsip DPA gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Arsip DPA gagal dimuat.'], 500);
        }
    }

    public function detailArsip(int $dpaId, int $versiId): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!$workspaceId) return $this->json(['berhasil' => false, 'pesan' => 'Workspace OFFICE tidak aktif.'], 403);
        try {
            return $this->json(['berhasil' => true] + (new RealisasiKeuanganService())->detailArsip($workspaceId, $dpaId, $versiId));
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 404);
        } catch (Throwable $e) {
            log_message('error', 'Memuat detail arsip DPA gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Detail arsip DPA gagal dimuat.'], 500);
        }
    }

    public function simpan(): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!$workspaceId) return $this->json(['berhasil' => false, 'pesan' => 'Workspace OFFICE tidak aktif.'], 403);
        $data = [
            'dpa_rekening_id' => (int) $this->request->getPost('dpa_rekening_id'),
            'tanggal_transaksi' => (string) $this->request->getPost('tanggal_transaksi'),
            'uraian' => trim((string) $this->request->getPost('uraian')),
            'nominal' => $this->request->getPost('nominal'),
        ];
        $validasi = service('validation');
        $validasi->setRules([
            'dpa_rekening_id' => 'required|is_natural_no_zero',
            'tanggal_transaksi' => 'required|valid_date[Y-m-d]',
            'nominal' => 'required|decimal|greater_than[0]',
            'uraian' => 'permit_empty|max_length[255]',
        ]);
        if (!$validasi->run($data)) return $this->json(['berhasil' => false, 'pesan' => implode(' ', $validasi->getErrors())], 422);
        try {
            $id = (new RealisasiKeuanganService())->tambah($data, $workspaceId, (int) session()->get('pengguna_id'));
            return $this->json(['berhasil' => true, 'id' => $id, 'pesan' => 'Realisasi berhasil ditambahkan.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Tambah realisasi gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Realisasi gagal disimpan.'], 500);
        }
    }

    public function ubah(int $id): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!$workspaceId) return $this->json(['berhasil' => false, 'pesan' => 'Workspace OFFICE tidak aktif.'], 403);
        $data = [
            'tanggal_transaksi' => (string) $this->request->getPost('tanggal_transaksi'),
            'uraian' => trim((string) $this->request->getPost('uraian')),
            'nominal' => $this->request->getPost('nominal'),
            'alasan' => trim((string) $this->request->getPost('alasan')),
        ];
        $validasi = service('validation');
        $validasi->setRules([
            'tanggal_transaksi' => 'required|valid_date[Y-m-d]',
            'nominal' => 'required|decimal|greater_than[0]',
            'uraian' => 'permit_empty|max_length[255]',
        ]);
        if (!$validasi->run($data)) return $this->json(['berhasil' => false, 'pesan' => implode(' ', $validasi->getErrors())], 422);
        try {
            (new RealisasiKeuanganService())->ubah($id, $data, $workspaceId, (int) session()->get('pengguna_id'));
            return $this->json(['berhasil' => true, 'pesan' => 'Realisasi berhasil dikoreksi.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Koreksi realisasi gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Koreksi realisasi gagal disimpan.'], 500);
        }
    }

    public function hapus(int $id): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!$workspaceId) return $this->json(['berhasil' => false, 'pesan' => 'Workspace OFFICE tidak aktif.'], 403);
        $alasan = trim((string) $this->request->getPost('alasan'));
        try {
            (new RealisasiKeuanganService())->hapus($id, $alasan, $workspaceId, (int) session()->get('pengguna_id'));
            return $this->json(['berhasil' => true, 'pesan' => 'Transaksi dibatalkan dan riwayat disimpan.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Pembatalan realisasi gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Transaksi gagal dibatalkan.'], 500);
        }
    }
}