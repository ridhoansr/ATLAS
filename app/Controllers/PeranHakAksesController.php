<?php

namespace App\Controllers;

class PeranHakAksesController extends BaseController
{
    private function pastikanPemilik()
    {
        $jumlah = db_connect()->table('pengguna_workspace pw')
            ->join('peran r', 'r.id = pw.peran_id')
            ->where('pw.pengguna_id', (int) session()->get('pengguna_id'))
            ->where('r.kode_peran', 'PEMILIK')
            ->countAllResults();

        return $jumlah > 0 ? null : redirect()->to(site_url('workspace'))
            ->with('pesan_gagal', 'Hanya pemilik ATLAS yang dapat mengelola peran dan hak akses.');
    }

    public function index()
    {
        if ($tolak = $this->pastikanPemilik()) return $tolak;

        $db = db_connect();
        $workspace = $db->table('workspace')->where('status_aktif', 1)->orderBy('id')->get()->getResultArray();
        $kode = strtoupper((string) ($this->request->getGet('workspace') ?? 'HOME'));
        $aktif = null;
        foreach ($workspace as $item) {
            if ($item['kode_workspace'] === $kode) {
                $aktif = $item;
                break;
            }
        }
        if (!$aktif && $workspace) $aktif = $workspace[0];

        $semuaPeran = $db->table('peran')->orderBy('id')->get()->getResultArray();
        $peranPemilik = array_values(array_filter($semuaPeran, static fn($r) => $r['kode_peran'] === 'PEMILIK'));
        $peran = array_values(array_filter($semuaPeran, static fn($r) => in_array($r['kode_peran'], ['ADMIN', 'PENGGUNA'], true)));
        $izin = [];
        $terpilih = [];
        if ($aktif) {
            $izin = $db->table('hak_akses')->where('workspace_id', $aktif['id'])->orderBy('urutan')->get()->getResultArray();
            foreach ($peran as $r) {
                $terpilih[$r['id']] = array_map('intval', array_column(
                    $db->table('peran_hak_akses pha')
                        ->join('hak_akses ha', 'ha.id = pha.hak_akses_id')
                        ->where('pha.peran_id', $r['id'])
                        ->where('ha.workspace_id', $aktif['id'])
                        ->get()->getResultArray(),
                    'hak_akses_id'
                ));
            }
        }

        return view('atlas/peran/index', [
            'judul' => 'Peran dan Hak Akses',
            'daftarWorkspace' => $workspace,
            'workspaceAktif' => $aktif,
            'daftarPeran' => $peran,
            'peranPemilik' => $peranPemilik,
            'daftarIzin' => $izin,
            'izinTerpilih' => $terpilih,
        ]);
    }

    public function simpan()
    {
        if ($tolak = $this->pastikanPemilik()) return $tolak;

        $workspaceId = (int) $this->request->getPost('workspace_id');
        $peranId = (int) $this->request->getPost('peran_id');
        $dipilih = $this->request->getPost('hak_akses');
        if (!is_array($dipilih)) $dipilih = [];

        $db = db_connect();
        $workspace = $db->table('workspace')->where('id', $workspaceId)->where('status_aktif', 1)->get()->getRowArray();
        $peran = $db->table('peran')->where('id', $peranId)->whereIn('kode_peran', ['ADMIN', 'PENGGUNA'])->get()->getRowArray();
        if (!$workspace || !$peran) {
            return redirect()->back()->with('pesan_gagal', 'Workspace atau peran yang dipilih tidak valid.');
        }

        $daftarIzin = $db->table('hak_akses')->where('workspace_id', $workspaceId)->get()->getResultArray();
        $idValid = array_map('intval', array_column($daftarIzin, 'id'));
        $dipilih = array_values(array_unique(array_map('intval', $dipilih)));
        foreach ($dipilih as $idIzin) {
            if (!in_array($idIzin, $idValid, true)) {
                return redirect()->back()->with('pesan_gagal', 'Terdapat hak akses yang tidak valid.');
            }
        }

        $db->transBegin();
        try {
            $db->table('peran_hak_akses')->where('peran_id', $peranId)
                ->whereIn('hak_akses_id', $idValid ?: [0])->delete();

            if ($dipilih) {
                $baris = [];
                foreach ($dipilih as $idIzin) {
                    $baris[] = [
                        'peran_id' => $peranId,
                        'hak_akses_id' => $idIzin,
                        'dibuat_pada' => date('Y-m-d H:i:s'),
                    ];
                }
                $db->table('peran_hak_akses')->insertBatch($baris);
            }

            if ($db->transStatus() === false) throw new \RuntimeException('Transaksi hak akses gagal.');
            $db->transCommit();
            return redirect()->to(site_url('peran-hak-akses?workspace=' . $workspace['kode_workspace']))
                ->with('pesan_sukses', 'Hak akses peran berhasil diperbarui.');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Gagal menyimpan hak akses: {pesan}', ['pesan' => $e->getMessage()]);
            return redirect()->back()->with('pesan_gagal', 'Hak akses gagal disimpan. Silakan coba kembali.');
        }
    }
}
