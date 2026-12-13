<?php

namespace App\Controllers;

use App\Libraries\LayananHakAkses;
use App\Libraries\LayananRaporAnak;
use CodeIgniter\HTTP\ResponseInterface;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class RaporAnakController extends BaseController
{
    private function boleh(string $aksi): bool
    {
        return (new LayananHakAkses())->boleh(
            (int) session()->get('pengguna_id'),
            (int) session()->get('workspace_id'),
            'rapor.' . $aksi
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
        if (!$this->boleh('lihat')) {
            return redirect()->to(site_url('home'))->with('pesan_gagal', 'Anda tidak memiliki izin melihat Rapor Anak.');
        }
        return view('atlas/rapor-anak/index', ['judul' => 'Rapor Anak']);
    }

    public function data(): ResponseInterface
    {
        if (!$this->boleh('lihat')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin melihat Rapor Anak.'], 403);
        try {
            [$penggunaId, $workspaceId] = $this->identitas();
            return $this->json(['berhasil' => true, 'data' => (new LayananRaporAnak())->ringkasan($penggunaId, $workspaceId)]);
        } catch (Throwable $e) {
            log_message('error', 'Memuat data Rapor Anak gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Data Rapor Anak gagal dimuat.'], 500);
        }
    }

    public function simpanAnak(): ResponseInterface
    {
        $data = $this->payload();
        $aksi = (int) ($data['id'] ?? 0) > 0 ? 'ubah' : 'tambah';
        if (!$this->boleh($aksi)) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin menyimpan data anak.'], 403);
        try {
            [$penggunaId, $workspaceId] = $this->identitas();
            $id = (new LayananRaporAnak())->simpanAnak($data, $penggunaId, $workspaceId);
            return $this->json(['berhasil' => true, 'id' => $id, 'pesan' => 'Data anak berhasil disimpan.']);
        } catch (InvalidArgumentException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 404);
        } catch (Throwable $e) {
            log_message('error', 'Menyimpan data anak gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Data anak gagal disimpan.'], 500);
        }
    }

    public function kelas(int $sekolahId): ResponseInterface
    {
        if (!$this->boleh('lihat')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin melihat kelas.'], 403);
        [$penggunaId, $workspaceId] = $this->identitas();
        return $this->json(['berhasil' => true, 'data' => (new LayananRaporAnak())->daftarKelas($sekolahId, $penggunaId, $workspaceId)]);
    }
}
