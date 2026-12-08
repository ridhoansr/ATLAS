<?php

namespace App\Controllers;

class WorkspaceController extends BaseController
{
    public function index(): string
    {
        $workspace = db_connect()->table('pengguna_workspace')
            ->select('workspace.id, workspace.kode_workspace, workspace.nama_workspace, workspace.keterangan, peran.nama_peran')
            ->join('workspace', 'workspace.id = pengguna_workspace.workspace_id')
            ->join('peran', 'peran.id = pengguna_workspace.peran_id')
            ->where('pengguna_workspace.pengguna_id', session()->get('pengguna_id'))
            ->where('workspace.status_aktif', 1)
            ->orderBy('workspace.id', 'ASC')
            ->get()->getResultArray();

        return view('atlas/workspace/pilih', ['judul' => 'Pilih Workspace', 'workspace' => $workspace]);
    }

    public function pilih()
    {
        $workspaceId = (int) $this->request->getPost('workspace_id');

        $akses = db_connect()->table('pengguna_workspace')
            ->select('workspace.id, workspace.kode_workspace, workspace.nama_workspace')
            ->join('workspace', 'workspace.id = pengguna_workspace.workspace_id')
            ->where('pengguna_workspace.pengguna_id', session()->get('pengguna_id'))
            ->where('pengguna_workspace.workspace_id', $workspaceId)
            ->where('workspace.status_aktif', 1)
            ->get()->getRowArray();

        if (! $akses) {
            return redirect()->to(site_url('workspace'))->with('pesan_gagal', 'Anda tidak memiliki akses ke workspace tersebut.');
        }

        session()->regenerate(true);
        session()->set([
            'workspace_id' => (int) $akses['id'],
            'workspace_kode' => $akses['kode_workspace'],
            'workspace_nama' => $akses['nama_workspace'],
        ]);

        return redirect()->to(site_url($akses['kode_workspace'] === 'HOME' ? 'home' : 'office'))
            ->with('pesan_sukses', 'Workspace berhasil dipilih.');
    }

    public function ganti()
    {
        $workspaceSaatIni = session()->get('workspace_kode');
        $workspaceTujuan = $workspaceSaatIni === 'OFFICE' ? 'HOME' : 'OFFICE';

        $akses = db_connect()->table('pengguna_workspace')
            ->select('workspace.id, workspace.kode_workspace, workspace.nama_workspace')
            ->join('workspace', 'workspace.id = pengguna_workspace.workspace_id')
            ->where('pengguna_workspace.pengguna_id', session()->get('pengguna_id'))
            ->where('workspace.kode_workspace', $workspaceTujuan)
            ->where('workspace.status_aktif', 1)
            ->get()->getRowArray();

        if (! $akses) {
            return redirect()->back()->with('pesan_gagal', 'Anda tidak memiliki akses ke workspace tujuan.');
        }

        session()->regenerate(true);
        session()->set([
            'workspace_id' => (int) $akses['id'],
            'workspace_kode' => $akses['kode_workspace'],
            'workspace_nama' => $akses['nama_workspace'],
        ]);

        return redirect()->to(site_url($akses['kode_workspace'] === 'HOME' ? 'home' : 'office'))
            ->with('pesan_sukses', 'Berhasil berpindah ke workspace ' . $akses['nama_workspace'] . '.');
    }
}
