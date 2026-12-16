<?php

namespace App\Controllers;

use App\Models\PenggunaModel;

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

    private function aksesWorkspace(int $workspaceId): ?array
    {
        return db_connect()->table('pengguna_workspace')
            ->select('workspace.id, workspace.kode_workspace, workspace.nama_workspace, workspace.kode_workspace')
            ->join('workspace', 'workspace.id = pengguna_workspace.workspace_id')
            ->where('pengguna_workspace.pengguna_id', (int) session()->get('pengguna_id'))
            ->where('pengguna_workspace.workspace_id', $workspaceId)
            ->where('workspace.status_aktif', 1)
            ->get()->getRowArray() ?: null;
    }

    private function verifikasiPinHome(string $urlGagal = 'workspace'): ?\CodeIgniter\HTTP\RedirectResponse
    {
        $penggunaId = (int) session()->get('pengguna_id');
        $pengguna = (new PenggunaModel())->find($penggunaId);
        if (! $pengguna || empty($pengguna['pin_home_hash'])) {
            return redirect()->to(site_url($urlGagal))->with('pesan_gagal', 'PIN Home belum diatur. Atur PIN melalui menu profil terlebih dahulu.');
        }

        $db = db_connect();
        if (! empty($pengguna['pin_home_diblokir_sampai']) && strtotime($pengguna['pin_home_diblokir_sampai']) > time()) {
            return redirect()->to(site_url($urlGagal))->with('pesan_gagal', 'Percobaan PIN terlalu banyak. Coba kembali setelah masa penguncian berakhir.');
        }

        $pin = (string) $this->request->getPost('pin_home');
        if (! preg_match('/^[0-9]+$/', $pin) || ! password_verify($pin, $pengguna['pin_home_hash'])) {
            $gagal = (int) ($pengguna['pin_home_gagal'] ?? 0) + 1;
            $data = ['pin_home_gagal' => $gagal];
            if ($gagal >= 5) {
                $data['pin_home_gagal'] = 0;
                $data['pin_home_diblokir_sampai'] = date('Y-m-d H:i:s', time() + 300);
            }
            $db->table('pengguna')->where('id', $penggunaId)->update($data);
            return redirect()->to(site_url($urlGagal))->with('pesan_gagal', 'PIN Home tidak sesuai. Periksa kembali PIN Anda.');
        }

        $db->table('pengguna')->where('id', $penggunaId)->update([
            'pin_home_gagal' => 0,
            'pin_home_diblokir_sampai' => null,
        ]);
        return null;
    }

    private function aktifkanWorkspace(array $akses, string $pesan)
    {
        session()->regenerate(true);
        session()->set([
            'workspace_id' => (int) $akses['id'],
            'workspace_kode' => $akses['kode_workspace'],
            'workspace_nama' => $akses['nama_workspace'],
        ]);

        return redirect()->to(site_url($akses['kode_workspace'] === 'HOME' ? 'home' : 'office'))
            ->with('pesan_sukses', $pesan);
    }

    public function pilih()
    {
        $akses = $this->aksesWorkspace((int) $this->request->getPost('workspace_id'));
        if (! $akses) {
            return redirect()->to(site_url('workspace'))->with('pesan_gagal', 'Anda tidak memiliki akses ke workspace tersebut.');
        }

        if ($akses['kode_workspace'] === 'HOME' && ($tolak = $this->verifikasiPinHome())) {
            return $tolak;
        }

        return $this->aktifkanWorkspace($akses, 'Workspace berhasil dipilih.');
    }

    public function ganti()
    {
        $workspaceSaatIni = strtoupper((string) session()->get('workspace_kode'));
        $workspaceTujuan = $workspaceSaatIni === 'OFFICE' ? 'HOME' : 'OFFICE';
        $akses = db_connect()->table('pengguna_workspace')
            ->select('workspace.id, workspace.kode_workspace, workspace.nama_workspace')
            ->join('workspace', 'workspace.id = pengguna_workspace.workspace_id')
            ->where('pengguna_workspace.pengguna_id', session()->get('pengguna_id'))
            ->where('workspace.kode_workspace', $workspaceTujuan)
            ->where('workspace.status_aktif', 1)
            ->get()->getRowArray();

        if (! $akses) {
            return redirect()->to(site_url('workspace'))->with('pesan_gagal', 'Anda tidak memiliki akses ke workspace tujuan.');
        }

        if ($workspaceTujuan === 'HOME' && ($tolak = $this->verifikasiPinHome('office'))) {
            return $tolak;
        }

        return $this->aktifkanWorkspace($akses, 'Berhasil berpindah ke workspace ' . $akses['nama_workspace'] . '.');
    }


    public function aturPin()
    {
        $penggunaId = (int) session()->get('pengguna_id');
        $pengguna = (new PenggunaModel())->find($penggunaId);
        $password = (string) $this->request->getPost('password_akun');
        $pin = (string) $this->request->getPost('pin_home');
        $konfirmasi = (string) $this->request->getPost('konfirmasi_pin_home');

        if (! $pengguna || ! password_verify($password, $pengguna['kata_sandi'])) {
            return redirect()->back()->with('pesan_gagal', 'Password akun tidak sesuai. PIN Home tidak diubah.');
        }
        if (! preg_match('/^\d{6}$/', $pin)) {
            return redirect()->back()->with('pesan_gagal', 'PIN Home harus terdiri dari tepat 6 digit angka.');
        }
        if ($pin !== $konfirmasi) {
            return redirect()->back()->with('pesan_gagal', 'Konfirmasi PIN Home tidak sama.');
        }

        (new PenggunaModel())->update($penggunaId, [
            'pin_home_hash' => password_hash($pin, PASSWORD_DEFAULT),
            'pin_home_gagal' => 0,
            'pin_home_diblokir_sampai' => null,
            'diperbarui_pada' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->back()->with('pesan_sukses', 'PIN Home berhasil disimpan.');
    }

    public function keluar()
    {
        session()->remove(['workspace_id', 'workspace_kode', 'workspace_nama']);
        return redirect()->to(site_url('workspace'))->with('pesan_info', 'Anda telah keluar dari workspace.');
    }
}
