<?php

namespace App\\Controllers;

use App\\Libraries\\LayananHakAkses;

class AgendaAksesController extends BaseController
{
    /**
     * Satu alamat untuk Agenda publik dan pengelolaan.
     * Pengunjung tanpa sesi login melihat halaman publik baca-saja.
     * Pengguna login harus memiliki sesi workspace OFFICE dan izin agenda.lihat.
     */
    public function index()
    {
        $penggunaId = (int) session()->get('pengguna_id');

        if ($penggunaId < 1) {
            $publik = new AgendaPublikController();
            $publik->initController($this->request, $this->response, service('logger'));
            return $publik->index();
        }

        $workspaceId = (int) session()->get('workspace_id');
        $workspaceKode = strtoupper((string) session()->get('workspace_kode'));

        if ($workspaceId < 1 || $workspaceKode !== 'OFFICE') {
            return redirect()->to(site_url('workspace'))
                ->with('pesan_info', 'Silakan pilih workspace OFFICE untuk membuka pengelolaan Agenda.');
        }

        // Validasi ulang keanggotaan workspace agar sesi lama tidak melewati pemeriksaan akses.
        $keanggotaan = db_connect()->table('pengguna_workspace')
            ->join('workspace', 'workspace.id = pengguna_workspace.workspace_id')
            ->where('pengguna_workspace.pengguna_id', $penggunaId)
            ->where('pengguna_workspace.workspace_id', $workspaceId)
            ->where('workspace.kode_workspace', 'OFFICE')
            ->where('workspace.status_aktif', 1)
            ->get()->getRowArray();

        if (!$keanggotaan) {
            session()->remove(['workspace_id', 'workspace_kode', 'workspace_nama']);
            return redirect()->to(site_url('workspace'))
                ->with('pesan_gagal', 'Akses workspace OFFICE tidak ditemukan. Silakan pilih kembali.');
        }

        if (!(new LayananHakAkses())->boleh($penggunaId, $workspaceId, 'agenda.lihat')) {
            return redirect()->to(site_url('workspace'))
                ->with('pesan_gagal', 'Anda tidak memiliki hak akses untuk membuka pengelolaan Agenda.');
        }

        $admin = new AgendaController();
        $admin->initController($this->request, $this->response, service('logger'));
        return $admin->index();
    }
}
