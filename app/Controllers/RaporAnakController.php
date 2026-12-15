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
        return $this->bolehKode('rapor.' . $aksi);
    }

    private function bolehKode(string $kode): bool
    {
        return (new LayananHakAkses())->boleh(
            (int) session()->get('pengguna_id'),
            (int) session()->get('workspace_id'),
            $kode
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
        return view('atlas/rapor-anak/dashboard', ['judul' => 'Dashboard Rapor']);
    }

    public function kelola()
    {
        if (!$this->boleh('lihat')) {
            return redirect()->to(site_url('home'))->with('pesan_gagal', 'Anda tidak memiliki izin mengelola Rapor Anak.');
        }
        return view('atlas/rapor-anak/index', ['judul' => 'Kelola Data Rapor']);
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

    public function opsiAnalisis(): ResponseInterface
    {
        if(!$this->boleh('lihat'))return $this->json(['berhasil'=>false,'pesan'=>'Tidak memiliki izin.'],403);
        try{[$u,$w]=$this->identitas();return $this->json(['berhasil'=>true,'data'=>(new LayananRaporAnak())->opsiAnalisis($u,$w)]);}
        catch(Throwable $e){log_message('error','Opsi analisis rapor: {pesan}',['pesan'=>$e->getMessage()]);return $this->json(['berhasil'=>false,'pesan'=>'Filter analisis gagal dimuat.'],500);}
    }

    public function trenNilaiAnak(): ResponseInterface
    {
        if (!$this->boleh('lihat')) return $this->json(['berhasil' => false, 'pesan' => 'Tidak memiliki izin.'], 403);
        try {
            [$penggunaId, $workspaceId] = $this->identitas();
            $anakId = (int) $this->request->getGet('anak_id');
            $sekolahId = (int) $this->request->getGet('sekolah_id');
            $data = (new LayananRaporAnak())->dataTrenNilaiAnak($anakId, $sekolahId, $penggunaId, $workspaceId);
            return $this->json(['berhasil' => true, 'data' => $data]);
        } catch (InvalidArgumentException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 404);
        } catch (Throwable $e) {
            log_message('error', 'Tren nilai anak gagal dimuat: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Tren nilai anak gagal dimuat.'], 500);
        }
    }

    public function analisis(): ResponseInterface
    {
        if(!$this->boleh('lihat'))return $this->json(['berhasil'=>false,'pesan'=>'Tidak memiliki izin.'],403);
        try{[$u,$w]=$this->identitas();$filter=$this->request->getGet()??[];$ids=$filter['anak_ids']??[];if(!is_array($ids))$ids=explode(',',(string)$ids);$filter['anak_ids']=$ids;return $this->json(['berhasil'=>true,'data'=>(new LayananRaporAnak())->dataAnalisis($filter,$u,$w)]);}
        catch(InvalidArgumentException $e){return $this->json(['berhasil'=>false,'pesan'=>$e->getMessage()],422);}
        catch(Throwable $e){log_message('error','Analisis rapor: {pesan}',['pesan'=>$e->getMessage()]);return $this->json(['berhasil'=>false,'pesan'=>'Data analisis gagal dimuat.'],500);}
    }

    public function simpanAnak(): ResponseInterface
    {
        $data = $this->payload();
        $aksi = (int) ($data['id'] ?? 0) > 0 ? 'ubah' : 'tambah';
        if (!$this->bolehKode('rapor.anak.' . $aksi)) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin menyimpan data anak.'], 403);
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
        try {
            [$penggunaId, $workspaceId] = $this->identitas();
            return $this->json(['berhasil' => true, 'data' => (new LayananRaporAnak())->daftarKelas($sekolahId, $penggunaId, $workspaceId)]);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 404);
        } catch (Throwable $e) {
            log_message('error', 'Memuat daftar kelas Rapor Anak gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Daftar kelas gagal dimuat.'], 500);
        }
    }

    private function simpanMaster(string $modul, string $metode): ResponseInterface
    {
        $data = $this->payload();
        $hak = (int) ($data['id'] ?? 0) > 0 ? 'ubah' : 'tambah';
        if (!$this->bolehKode('rapor.' . $modul . '.' . $hak)) return $this->json(['berhasil'=>false,'pesan'=>'Anda tidak memiliki izin melakukan tindakan ini.'],403);
        try {
            [$penggunaId,$workspaceId]=$this->identitas();
            $id=(new LayananRaporAnak())->{$metode}($data,$penggunaId,$workspaceId);
            return $this->json(['berhasil'=>true,'id'=>$id,'pesan'=>'Data berhasil disimpan.']);
        } catch(InvalidArgumentException $e) {
            return $this->json(['berhasil'=>false,'pesan'=>$e->getMessage()],422);
        } catch(RuntimeException $e) {
            return $this->json(['berhasil'=>false,'pesan'=>$e->getMessage()],404);
        } catch(Throwable $e) {
            log_message('error','Menyimpan master Rapor Anak gagal: {pesan}',['pesan'=>$e->getMessage()]);
            return $this->json(['berhasil'=>false,'pesan'=>'Data gagal disimpan.'],500);
        }
    }

    public function simpanSekolah(): ResponseInterface { return $this->simpanMaster('sekolah', 'simpanSekolah'); }
    public function simpanKelas(): ResponseInterface { return $this->simpanMaster('kelas', 'simpanKelas'); }
    public function simpanMataPelajaran(): ResponseInterface { return $this->simpanMaster('mata_pelajaran', 'simpanMataPelajaran'); }
    public function simpanTahunAjaran(): ResponseInterface { return $this->simpanMaster('tahun_ajaran', 'simpanTahunAjaran'); }

    public function dataSekolah(int $sekolahId): ResponseInterface
    {
        if(!$this->boleh('lihat')) return $this->json(['berhasil'=>false,'pesan'=>'Anda tidak memiliki izin melihat data sekolah.'],403);
        try {
            [$penggunaId,$workspaceId]=$this->identitas();
            return $this->json(['berhasil'=>true,'data'=>(new LayananRaporAnak())->dataSekolah($sekolahId,$penggunaId,$workspaceId)]);
        } catch(RuntimeException $e) { return $this->json(['berhasil'=>false,'pesan'=>$e->getMessage()],404); }
    }

    public function simpanRiwayat(): ResponseInterface
    {
        if (!$this->bolehKode('rapor.riwayat.tambah')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin menambah riwayat pendidikan.'], 403);
        try {
            [$penggunaId,$workspaceId]=$this->identitas();
            $id=(new LayananRaporAnak())->simpanRiwayat($this->payload(),$penggunaId,$workspaceId);
            return $this->json(['berhasil'=>true,'id'=>$id,'pesan'=>'Riwayat pendidikan berhasil disimpan.']);
        } catch(InvalidArgumentException $e) { return $this->json(['berhasil'=>false,'pesan'=>$e->getMessage()],422); }
          catch(Throwable $e) { log_message('error','Menyimpan riwayat pendidikan gagal: {pesan}',['pesan'=>$e->getMessage()]); return $this->json(['berhasil'=>false,'pesan'=>'Riwayat pendidikan gagal disimpan.'],500); }
    }

    public function riwayatAnak(int $anakId): ResponseInterface
    {
        if(!$this->boleh('lihat')) return $this->json(['berhasil'=>false,'pesan'=>'Anda tidak memiliki izin melihat riwayat.'],403);
        try { [$penggunaId,$workspaceId]=$this->identitas(); return $this->json(['berhasil'=>true,'data'=>(new LayananRaporAnak())->daftarRiwayat($anakId,$penggunaId,$workspaceId)]); }
        catch(RuntimeException $e) { return $this->json(['berhasil'=>false,'pesan'=>$e->getMessage()],404); }
    }

    public function simpanNilai(int $riwayatId): ResponseInterface
    {
        if (!$this->bolehKode('rapor.nilai.ubah')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengubah nilai ASAS.'], 403);
        try {
            [$penggunaId,$workspaceId]=$this->identitas();
            $payload=$this->payload();
            $id=(new LayananRaporAnak())->simpanNilaiAsas($riwayatId,$payload['nilai']??[],$penggunaId,$workspaceId);
            return $this->json(['berhasil'=>true,'id'=>$id,'pesan'=>'Nilai ASAS berhasil disimpan.']);
        } catch(InvalidArgumentException $e) { return $this->json(['berhasil'=>false,'pesan'=>$e->getMessage()],422); }
          catch(RuntimeException $e) { return $this->json(['berhasil'=>false,'pesan'=>$e->getMessage()],404); }
          catch(Throwable $e) { log_message('error','Menyimpan nilai ASAS gagal: {pesan}',['pesan'=>$e->getMessage()]); return $this->json(['berhasil'=>false,'pesan'=>'Nilai ASAS gagal disimpan.'],500); }
    }

    public function nilai(int $riwayatId): ResponseInterface
    {
        if (!$this->bolehKode('rapor.nilai.lihat')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin melihat nilai.'], 403);
        try { [$penggunaId,$workspaceId]=$this->identitas(); return $this->json(['berhasil'=>true,'data'=>(new LayananRaporAnak())->daftarNilai($riwayatId,$penggunaId,$workspaceId)]); }
        catch(RuntimeException $e) { return $this->json(['berhasil'=>false,'pesan'=>$e->getMessage()],404); }
    }

    public function ubahStatus(string $jenis, int $id): ResponseInterface
    {
        $data = $this->payload();
        $statusMasuk = $data['status_aktif'] ?? null;
        if (!in_array($statusMasuk, [0, 1, '0', '1'], true)) {
            return $this->json(['berhasil' => false, 'pesan' => 'Status data tidak valid.'], 422);
        }
        $status = (int) $statusMasuk;
        $izin = 'rapor.status';
        if (!$this->bolehKode($izin)) {
            return $this->json(['berhasil' => false, 'pesan' => $status === 1 ? 'Anda tidak memiliki izin mengaktifkan kembali data.' : 'Anda tidak memiliki izin menonaktifkan data.'], 403);
        }
        try {
            [$penggunaId, $workspaceId] = $this->identitas();
            (new LayananRaporAnak())->ubahStatus($jenis, $id, $status, $penggunaId, $workspaceId);
            return $this->json([
                'berhasil' => true,
                'pesan' => $status === 1 ? 'Data berhasil diaktifkan kembali.' : 'Data berhasil dinonaktifkan.',
            ]);
        } catch (InvalidArgumentException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 404);
        } catch (Throwable $e) {
            log_message('error', 'Mengubah status data Rapor Anak gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Status data gagal diubah.'], 500);
        }
    }
}
