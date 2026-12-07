<?php

namespace App\Controllers;

use App\Libraries\LayananNotifikasi;
use CodeIgniter\HTTP\ResponseInterface;

class NotifikasiController extends BaseController
{
    private function konteks(): array
    {
        if (strtoupper((string) session()->get('workspace_kode')) !== 'OFFICE') {
            return [0, 0];
        }

        return [
            (int) session()->get('pengguna_id'),
            (int) session()->get('workspace_id'),
        ];
    }

    private function json(array $data, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON($data);
    }

    public function data(): ResponseInterface
    {
        [$penggunaId, $workspaceId] = $this->konteks();
        if (!$penggunaId || !$workspaceId) {
            return $this->json(['berhasil' => false, 'pesan' => 'Workspace OFFICE tidak aktif.'], 403);
        }

        $filter = [
            'status' => strtoupper((string) $this->request->getGet('status')),
            'modul' => strtoupper((string) $this->request->getGet('modul')),
        ];
        $layanan = new LayananNotifikasi();

        return $this->json([
            'berhasil' => true,
            'data' => $layanan->daftar($penggunaId, $workspaceId, $filter, 10),
            'jumlah_belum_dibaca' => $layanan->jumlahBelumDibaca($penggunaId, $workspaceId),
        ]);
    }

    public function jumlah(): ResponseInterface
    {
        [$penggunaId, $workspaceId] = $this->konteks();
        if (!$penggunaId || !$workspaceId) {
            return $this->json(['berhasil' => false, 'jumlah' => 0], 403);
        }

        return $this->json([
            'berhasil' => true,
            'jumlah' => (new LayananNotifikasi())->jumlahBelumDibaca($penggunaId, $workspaceId),
        ]);
    }

    public function baca(int $id): ResponseInterface
    {
        [$penggunaId, $workspaceId] = $this->konteks();
        if (!$penggunaId || !$workspaceId) {
            return $this->json(['berhasil' => false, 'pesan' => 'Workspace OFFICE tidak aktif.'], 403);
        }

        $db = db_connect();
        $notifikasi = $db->table('notifikasi')
            ->where('id', $id)->where('pengguna_id', $penggunaId)
            ->where('workspace_id', $workspaceId)->get()->getRowArray();

        if (!$notifikasi) {
            return $this->json(['berhasil' => false, 'pesan' => 'Notifikasi tidak ditemukan.'], 404);
        }

        (new LayananNotifikasi())->tandaiDibaca($id, $penggunaId, $workspaceId);

        return $this->json([
            'berhasil' => true,
            'pesan' => 'Notifikasi ditandai sudah dibaca.',
            'url_tujuan' => $notifikasi['url_tujuan'],
            'jumlah_belum_dibaca' => (new LayananNotifikasi())->jumlahBelumDibaca($penggunaId, $workspaceId),
            'csrf_hash' => csrf_hash(),
        ]);
    }

    public function bacaSemua(): ResponseInterface
    {
        [$penggunaId, $workspaceId] = $this->konteks();
        if (!$penggunaId || !$workspaceId) {
            return $this->json(['berhasil' => false, 'pesan' => 'Workspace OFFICE tidak aktif.'], 403);
        }

        (new LayananNotifikasi())->tandaiSemuaDibaca($penggunaId, $workspaceId);

        return $this->json([
            'berhasil' => true,
            'pesan' => 'Semua notifikasi telah ditandai dibaca.',
            'jumlah_belum_dibaca' => 0,
            'csrf_hash' => csrf_hash(),
        ]);
    }
}
