<?php
namespace App\Controllers;

use App\Models\PenggunaModel;

class PenggunaController extends BaseController
{
    private function pemilik()
    {
        $jumlah = db_connect()->table('pengguna_workspace')
            ->join('peran', 'peran.id = pengguna_workspace.peran_id')
            ->where('pengguna_workspace.pengguna_id', (int) session()->get('pengguna_id'))
            ->where('peran.kode_peran', 'PEMILIK')->countAllResults();
        return $jumlah > 0 ? null : redirect()->to(site_url('workspace'))->with('pesan_gagal', 'Anda tidak memiliki izin mengelola pengguna.');
    }

    public function index()
    {
        if ($tolak = $this->pemilik()) return $tolak;
        $data = db_connect()->table('pengguna p')
            ->select('p.id,p.nama_lengkap,p.nama_pengguna,p.email,p.status_aktif,p.login_terakhir,GROUP_CONCAT(CONCAT(w.kode_workspace, " — ", r.nama_peran) ORDER BY w.id SEPARATOR ", ") AS akses_workspace')
            ->join('pengguna_workspace pw','pw.pengguna_id=p.id','left')
            ->join('workspace w','w.id=pw.workspace_id','left')
            ->join('peran r','r.id=pw.peran_id','left')->groupBy('p.id')
            ->orderBy('p.nama_lengkap')->get()->getResultArray();
        return view('atlas/pengguna/index',['judul'=>'Manajemen Pengguna','daftarPengguna'=>$data]);
    }

    public function baru()
    {
        if ($tolak = $this->pemilik()) return $tolak;
        return $this->formView(null, []);
    }

    public function edit($id)
    {
        if ($tolak = $this->pemilik()) return $tolak;
        $pengguna=(new PenggunaModel())->find((int)$id);
        if (!$pengguna) return redirect()->to(site_url('pengguna'))->with('pesan_gagal','Data pengguna tidak ditemukan.');
        $akses=db_connect()->table('pengguna_workspace')->where('pengguna_id',(int)$id)->get()->getResultArray();
        $pilihan=[];
        foreach($akses as $a) $pilihan[(int)$a['workspace_id']]=(int)$a['peran_id'];
        return $this->formView($pengguna,$pilihan);
    }

    private function formView($pengguna,array $pilihan)
    {
        return view('atlas/pengguna/form',[
            'judul'=>$pengguna?'Ubah Pengguna':'Tambah Pengguna',
            'pengguna'=>$pengguna,
            'aksesTerpilih'=>$pilihan,
            'workspace'=>db_connect()->table('workspace')->where('status_aktif',1)->orderBy('id')->get()->getResultArray(),
            'peran'=>db_connect()->table('peran')->orderBy('id')->get()->getResultArray(),
        ]);
    }

    public function simpan()
    {
        if ($tolak=$this->pemilik()) return $tolak;
        return $this->prosesSimpan(null);
    }

    public function perbarui($id)
    {
        if ($tolak=$this->pemilik()) return $tolak;
        return $this->prosesSimpan((int)$id);
    }

    private function prosesSimpan(?int $id)
    {
        $model=new PenggunaModel();
        $lama=$id ? $model->find($id) : null;
        if ($id && !$lama) return redirect()->to(site_url('pengguna'))->with('pesan_gagal','Data pengguna tidak ditemukan.');

        $aturan=[
            'nama_lengkap'=>'required|max_length[150]',
            'nama_pengguna'=>'required|min_length[3]|max_length[50]|is_unique[pengguna.nama_pengguna,id,'.($id??0).']',
            'email'=>'required|valid_email|max_length[150]|is_unique[pengguna.email,id,'.($id??0).']',
        ];
        $sandi=(string)$this->request->getPost('kata_sandi');
        if (!$id || $sandi!=='') $aturan['kata_sandi']='required|min_length[12]|max_length[255]';
        if (!$this->validate($aturan)) return redirect()->back()->withInput()->with('pesan_gagal',implode(' ', $this->validator->getErrors()));

        $akses=$this->request->getPost('akses');
        if (!is_array($akses) || !$akses) return redirect()->back()->withInput()->with('pesan_gagal','Pilih minimal satu workspace dan peran.');

        $db=db_connect();

        // Pastikan peran yang dipilih valid dan setiap workspace hanya memiliki satu peran.
        $workspaceAktif = $db->table('workspace')->where('status_aktif', 1)->get()->getResultArray();
        $peranValid = $db->table('peran')->get()->getResultArray();
        $idsWorkspace = array_map('intval', array_column($workspaceAktif, 'id'));
        $petaPeran = [];
        foreach ($peranValid as $barisPeran) $petaPeran[(int) $barisPeran['id']] = $barisPeran['kode_peran'];
        $peranDipilih = [];
        foreach ($akses as $wid => $pid) {
            $wid = (int) $wid;
            $pid = (int) $pid;
            if (!in_array($wid, $idsWorkspace, true) || !isset($petaPeran[$pid])) {
                return redirect()->back()->withInput()->with('pesan_gagal', 'Pilihan workspace atau peran tidak valid.');
            }
            $peranDipilih[] = $petaPeran[$pid];
        }

        // Jangan sampai pengelolaan akun menghilangkan satu-satunya Pemilik aktif ATLAS.
        if ($id && $lama && (int) $lama['status_aktif'] === 1) {
            $targetPemilik = $db->table('pengguna_workspace pw')
                ->join('peran r', 'r.id = pw.peran_id')
                ->where('pw.pengguna_id', $id)
                ->where('r.kode_peran', 'PEMILIK')
                ->countAllResults() > 0;
            if ($targetPemilik && !in_array('PEMILIK', $peranDipilih, true)) {
                $pemilikAktifLain = $db->table('pengguna_workspace pw')
                    ->join('peran r', 'r.id = pw.peran_id')
                    ->join('pengguna p', 'p.id = pw.pengguna_id')
                    ->where('r.kode_peran', 'PEMILIK')
                    ->where('p.status_aktif', 1)
                    ->where('pw.pengguna_id !=', $id)
                    ->countAllResults();
                if ($pemilikAktifLain === 0) {
                    return redirect()->back()->withInput()->with('pesan_gagal', 'Minimal harus ada satu akun Pemilik aktif. Tetapkan Pemilik lain terlebih dahulu.');
                }
            }
        }

        // Pemilik tidak boleh menghapus peran PEMILIK dari akunnya sendiri.
        if ($id && $id === (int) session()->get('pengguna_id')) {
            $kodePeranDipilih = $db->table('peran')
                ->select('kode_peran')
                ->whereIn('id', array_map('intval', array_values($akses)))
                ->get()->getResultArray();
            $tetapPemilik = false;
            foreach ($kodePeranDipilih as $barisPeran) {
                if ($barisPeran['kode_peran'] === 'PEMILIK') {
                    $tetapPemilik = true;
                    break;
                }
            }
            if (!$tetapPemilik) {
                return redirect()->back()->withInput()->with('pesan_gagal', 'Akun Anda harus tetap memiliki peran PEMILIK pada minimal satu workspace.');
            }
        }

        $db->transBegin();
        try {
            $data=[
                'nama_lengkap'=>trim((string)$this->request->getPost('nama_lengkap')),
                'nama_pengguna'=>trim((string)$this->request->getPost('nama_pengguna')),
                'email'=>trim((string)$this->request->getPost('email')),
                'diperbarui_pada'=>date('Y-m-d H:i:s'),
            ];
            if ($sandi!=='') $data['kata_sandi']=password_hash($sandi,PASSWORD_DEFAULT);
            if ($id) {
                $model->update($id,$data);
                $db->table('pengguna_workspace')->where('pengguna_id',$id)->delete();
            } else {
                $data['status_aktif']=1;
                $data['dibuat_pada']=date('Y-m-d H:i:s');
                $model->insert($data);
                $id=(int)$model->getInsertID();
            }
            $workspace=$db->table('workspace')->where('status_aktif',1)->get()->getResultArray();
            $peran=$db->table('peran')->get()->getResultArray();
            $idsW=array_map('intval',array_column($workspace,'id'));
            $idsP=array_map('intval',array_column($peran,'id'));
            $baris=[];
            foreach($akses as $wid=>$pid) {
                $wid=(int)$wid; $pid=(int)$pid;
                if (!in_array($wid,$idsW,true) || !in_array($pid,$idsP,true)) throw new \RuntimeException('Akses workspace atau peran tidak valid.');
                $baris[]=['pengguna_id'=>$id,'workspace_id'=>$wid,'peran_id'=>$pid,'dibuat_pada'=>date('Y-m-d H:i:s')];
            }
            $db->table('pengguna_workspace')->insertBatch($baris);
            if ($db->transStatus()===false) throw new \RuntimeException('Transaksi gagal.');
            $db->transCommit();
            if ((int)session()->get('pengguna_id')===$id) session()->set(['nama_lengkap'=>$data['nama_lengkap'],'nama_pengguna'=>$data['nama_pengguna'],'email'=>$data['email']]);
            return redirect()->to(site_url('pengguna'))->with('pesan_sukses',$lama?'Data pengguna diperbarui.':'Pengguna berhasil ditambahkan.');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error','Gagal menyimpan pengguna ATLAS: {pesan}',['pesan'=>$e->getMessage()]);
            return redirect()->back()->withInput()->with('pesan_gagal','Data gagal disimpan. Periksa pilihan workspace dan peran.');
        }
    }

    public function hapus($id)
    {
        if ($tolak = $this->pemilik()) return $tolak;

        $id = (int) $id;
        if ($id === (int) session()->get('pengguna_id')) {
            return redirect()->to(site_url('pengguna'))->with('pesan_gagal', 'Akun yang sedang digunakan tidak dapat dihapus.');
        }

        $model = new PenggunaModel();
        if (!$model->find($id)) {
            return redirect()->to(site_url('pengguna'))->with('pesan_gagal', 'Data pengguna tidak ditemukan.');
        }

        $db = db_connect();
        $targetPemilik = $db->table('pengguna_workspace pw')
            ->join('peran r', 'r.id = pw.peran_id')
            ->where('pw.pengguna_id', $id)
            ->where('r.kode_peran', 'PEMILIK')
            ->countAllResults();

        if ($targetPemilik > 0) {
            $pemilikLain = $db->table('pengguna_workspace pw')
                ->join('peran r', 'r.id = pw.peran_id')
                ->where('r.kode_peran', 'PEMILIK')
                ->where('pw.pengguna_id !=', $id)
                ->countAllResults();
            if ($pemilikLain === 0) {
                return redirect()->to(site_url('pengguna'))->with('pesan_gagal', 'Satu-satunya akun pemilik ATLAS tidak dapat dihapus.');
            }
        }

        $db->transBegin();
        try {
            // Relasi workspace dihapus otomatis oleh foreign key CASCADE.
            $model->delete($id);
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi penghapusan gagal.');
            }
            $db->transCommit();
            return redirect()->to(site_url('pengguna'))->with('pesan_sukses', 'Pengguna berhasil dihapus.');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Gagal menghapus pengguna ATLAS: {pesan}', ['pesan' => $e->getMessage()]);
            return redirect()->to(site_url('pengguna'))->with('pesan_gagal', 'Pengguna gagal dihapus. Periksa relasi data dan coba kembali.');
        }
    }

    public function ubahStatus($id)
    {
        if ($tolak=$this->pemilik()) return $tolak;
        $id=(int)$id;
        if ($id===(int)session()->get('pengguna_id')) return redirect()->to(site_url('pengguna'))->with('pesan_gagal','Akun yang sedang digunakan tidak dapat dinonaktifkan.');
        $model=new PenggunaModel(); $p=$model->find($id);
        if (!$p) return redirect()->to(site_url('pengguna'))->with('pesan_gagal','Pengguna tidak ditemukan.');
        if ((int) $p['status_aktif'] === 1) {
            $pemilikTarget = db_connect()->table('pengguna_workspace pw')
                ->join('peran r', 'r.id = pw.peran_id')
                ->where('pw.pengguna_id', $id)
                ->where('r.kode_peran', 'PEMILIK')
                ->countAllResults() > 0;
            if ($pemilikTarget) {
                $pemilikAktifLain = db_connect()->table('pengguna_workspace pw')
                    ->join('peran r', 'r.id = pw.peran_id')
                    ->join('pengguna p', 'p.id = pw.pengguna_id')
                    ->where('r.kode_peran', 'PEMILIK')
                    ->where('p.status_aktif', 1)
                    ->where('pw.pengguna_id !=', $id)
                    ->countAllResults();
                if ($pemilikAktifLain === 0) {
                    return redirect()->to(site_url('pengguna'))->with('pesan_gagal', 'Satu-satunya akun Pemilik aktif tidak dapat dinonaktifkan.');
                }
            }
        }
        $model->update($id,['status_aktif'=>(int)!((bool)$p['status_aktif']),'diperbarui_pada'=>date('Y-m-d H:i:s')]);
        return redirect()->to(site_url('pengguna'))->with('pesan_sukses','Status pengguna diperbarui.');
    }
}