<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class WorkspaceFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $kodeDiminta = strtoupper((string) ($arguments[0] ?? ''));
        $penggunaId = (int) session()->get('pengguna_id');
        $workspaceId = (int) session()->get('workspace_id');
        $kodeAktif = strtoupper((string) session()->get('workspace_kode'));

        if ($penggunaId < 1 || $workspaceId < 1 || $kodeAktif === '') {
            return redirect()->to(site_url('workspace'))
                ->with('pesan_info', 'Silakan pilih workspace terlebih dahulu.');
        }

        if ($kodeDiminta !== '' && $kodeAktif !== $kodeDiminta) {
            return redirect()->to(site_url('workspace'))
                ->with('pesan_gagal', 'Workspace yang dipilih tidak sesuai.');
        }

        // Validasi ulang keanggotaan agar sesi lama tidak menjadi jalan pintas hak akses.
        $akses = db_connect()->table('pengguna_workspace')
            ->select('workspace.id, workspace.kode_workspace, workspace.nama_workspace')
            ->join('workspace', 'workspace.id = pengguna_workspace.workspace_id')
            ->where('pengguna_workspace.pengguna_id', $penggunaId)
            ->where('pengguna_workspace.workspace_id', $workspaceId)
            ->where('workspace.kode_workspace', $kodeAktif)
            ->where('workspace.status_aktif', 1)
            ->get()->getRowArray();

        if (! $akses) {
            session()->remove(['workspace_id', 'workspace_kode', 'workspace_nama']);
            return redirect()->to(site_url('workspace'))
                ->with('pesan_gagal', 'Akses workspace tidak ditemukan. Silakan pilih kembali.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Tidak ada proses setelah respons.
    }
}
