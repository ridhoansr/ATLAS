<?php

namespace App\Controllers;

use App\Services\RealisasiKeuanganService;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

class RiwayatPerubahanController extends BaseController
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
        $workspaceId = $this->workspaceId();
        if (!$workspaceId) return redirect()->to(site_url('workspace'));

        $db = db_connect();
        $dpa = $db->table('dpa')->select('id, nomor_dpa, tahun_anggaran')
            ->where('workspace_id', $workspaceId)
            ->orderBy('tahun_anggaran', 'DESC')->orderBy('nomor_dpa')
            ->get()->getResultArray();

        $pengguna = $db->table('realisasi_riwayat h')
            ->select('DISTINCT h.dilakukan_oleh AS id, u.nama_lengkap', false)
            ->join('realisasi_keuangan t', 't.id = h.realisasi_id')
            ->join('dpa_rekening r', 'r.id = t.dpa_rekening_id')
            ->join('dpa_subkegiatan s', 's.id = r.dpa_subkegiatan_id')
            ->join('dpa_kegiatan k', 'k.id = s.dpa_kegiatan_id')
            ->join('dpa_versi v', 'v.id = k.dpa_versi_id')
            ->join('dpa d', 'd.id = v.dpa_id')
            ->join('pengguna u', 'u.id = h.dilakukan_oleh', 'left')
            ->where('d.workspace_id', $workspaceId)
            ->where('h.dilakukan_oleh IS NOT NULL', null, false)
            ->orderBy('u.nama_lengkap')
            ->get()->getResultArray();

        return view('atlas/riwayat-perubahan/index', [
            'judul' => 'Riwayat Perubahan',
            'daftarDpa' => $dpa,
            'daftarPengguna' => $pengguna,
        ]);
    }

    public function daftar(): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!$workspaceId) return $this->json(['berhasil' => false, 'pesan' => 'Workspace OFFICE tidak aktif.'], 403);

        $filter = [
            'tanggal_mulai' => trim((string) $this->request->getGet('tanggal_mulai')),
            'tanggal_akhir' => trim((string) $this->request->getGet('tanggal_akhir')),
            'tahun_anggaran' => trim((string) $this->request->getGet('tahun_anggaran')),
            'dpa_id' => trim((string) $this->request->getGet('dpa_id')),
            'aksi' => trim((string) $this->request->getGet('aksi')),
            'pengguna_id' => trim((string) $this->request->getGet('pengguna_id')),
            'q' => trim((string) $this->request->getGet('q')),
            'halaman' => max(1, (int) $this->request->getGet('halaman')),
            'batas' => max(10, min(100, (int) ($this->request->getGet('batas') ?: 20))),
        ];

        if ($filter['aksi'] !== '' && !in_array($filter['aksi'], ['TAMBAH', 'UBAH', 'BATAL'], true)) {
            return $this->json(['berhasil' => false, 'pesan' => 'Jenis aktivitas tidak valid.'], 422);
        }
        if ($filter['tanggal_mulai'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $filter['tanggal_mulai'])) {
            return $this->json(['berhasil' => false, 'pesan' => 'Tanggal mulai tidak valid.'], 422);
        }
        if ($filter['tanggal_akhir'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $filter['tanggal_akhir'])) {
            return $this->json(['berhasil' => false, 'pesan' => 'Tanggal akhir tidak valid.'], 422);
        }
        if ($filter['tanggal_mulai'] && $filter['tanggal_akhir'] && $filter['tanggal_mulai'] > $filter['tanggal_akhir']) {
            return $this->json(['berhasil' => false, 'pesan' => 'Tanggal mulai tidak boleh melebihi tanggal akhir.'], 422);
        }

        try {
            $hasil = (new RealisasiKeuanganService())->daftarPerubahan($workspaceId, $filter);
            return $this->json(['berhasil' => true] + $hasil);
        } catch (\Throwable $e) {
            log_message('error', 'Daftar riwayat perubahan gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Riwayat perubahan gagal dimuat.'], 500);
        }
    }

    public function detail(int $id): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!$workspaceId) return $this->json(['berhasil' => false, 'pesan' => 'Workspace OFFICE tidak aktif.'], 403);

        try {
            $data = (new RealisasiKeuanganService())->detailPerubahan($id, $workspaceId);
            return $this->json(['berhasil' => true, 'data' => $data]);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 404);
        } catch (\Throwable $e) {
            log_message('error', 'Detail riwayat perubahan gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Detail riwayat gagal dimuat.'], 500);
        }
    }
}
