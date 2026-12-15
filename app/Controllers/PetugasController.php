<?php

namespace App\Controllers;

use App\Models\PetugasModel;
use App\Libraries\LayananHakAkses;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class PetugasController extends BaseController
{
    private function workspaceId(): int
    {
        return strtoupper((string) session()->get('workspace_kode')) === 'OFFICE'
            ? (int) session()->get('workspace_id') : 0;
    }

    private function json(array $data, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON($data);
    }

    public function index()
    {
        return view('atlas/petugas/index', ['judul' => 'Master Petugas']);
    }

    public function daftar(): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!$workspaceId) return $this->json(['berhasil' => false, 'pesan' => 'Workspace OFFICE tidak aktif.'], 403);

        $kataKunci = trim((string) $this->request->getGet('q'));
        $model = new PetugasModel();
        $builder = $model->where('workspace_id', $workspaceId);
        if ($kataKunci !== '') {
            $builder->groupStart()->like('nama_petugas', $kataKunci)
                ->orLike('jabatan', $kataKunci)->orLike('unit_kerja', $kataKunci)->groupEnd();
        }

        return $this->json(['berhasil' => true, 'data' => $builder->orderBy('status_aktif', 'DESC')
            ->orderBy('nama_petugas', 'ASC')->findAll()]);
    }

    public function simpan(): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!$workspaceId) return $this->json(['berhasil' => false, 'pesan' => 'Workspace OFFICE tidak aktif.'], 403);

        $id = (int) $this->request->getPost('id');
        $izin = new LayananHakAkses();
        $kodeIzin = $id > 0 ? 'petugas.ubah' : 'petugas.tambah';
        if (!$izin->boleh((int) session()->get('pengguna_id'), $workspaceId, $kodeIzin)) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin untuk aksi ini.'], 403);
        }
        $nama = trim((string) $this->request->getPost('nama_petugas'));
        $jabatan = trim((string) $this->request->getPost('jabatan'));
        $unit = trim((string) $this->request->getPost('unit_kerja'));
        $keterangan = trim((string) $this->request->getPost('keterangan'));

        $validasi = service('validation');
        $validasi->setRules([
            'nama_petugas' => 'required|max_length[150]',
            'jabatan' => 'permit_empty|max_length[150]',
            'unit_kerja' => 'permit_empty|max_length[150]',
        ]);
        if (!$validasi->run([
            'nama_petugas' => $nama, 'jabatan' => $jabatan, 'unit_kerja' => $unit,
        ])) return $this->json(['berhasil' => false, 'pesan' => implode(' ', $validasi->getErrors())], 422);

        $model = new PetugasModel();
        $lama = $id ? $model->where('workspace_id', $workspaceId)->find($id) : null;
        if ($id && !$lama) return $this->json(['berhasil' => false, 'pesan' => 'Petugas tidak ditemukan.'], 404);

        $data = [
            'nama_petugas' => $nama, 'jabatan' => $jabatan ?: null,
            'unit_kerja' => $unit ?: null, 'keterangan' => $keterangan ?: null,
            'diubah_oleh' => (int) session()->get('pengguna_id'),
            'diubah_pada' => date('Y-m-d H:i:s'),
        ];
        if (!$id) {
            $data += [
                'workspace_id' => $workspaceId, 'status_aktif' => 1,
                'dibuat_oleh' => (int) session()->get('pengguna_id'),
                'dibuat_pada' => date('Y-m-d H:i:s'),
            ];
        }

        try {
            $ok = $id ? $model->update($id, $data) : $model->insert($data);
            if (!$ok) return $this->json(['berhasil' => false, 'pesan' => 'Data petugas gagal disimpan.'], 500);
            return $this->json(['berhasil' => true, 'pesan' => $id ? 'Data petugas diperbarui.' : 'Petugas ditambahkan.']);
        } catch (Throwable $e) {
            log_message('error', 'Simpan petugas gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Terjadi kesalahan saat menyimpan petugas.'], 500);
        }
    }

    public function ubahStatus(int $id): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!$workspaceId || !(new LayananHakAkses())->boleh(
            (int) session()->get('pengguna_id'),
            $workspaceId,
            'petugas.nonaktifkan'
        )) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengubah status petugas.'], 403);
        }
        $model = new PetugasModel();
        $petugas = $model->where('workspace_id', $workspaceId)->find($id);
        if (!$petugas) return $this->json(['berhasil' => false, 'pesan' => 'Petugas tidak ditemukan.'], 404);

        $dipakai = db_connect()->table('rincian_tugas')
            ->where('petugas_id', $id)->where('dihapus_pada', null)->countAllResults();
        if ($dipakai > 0 && (int) $petugas['status_aktif'] === 1) {
            // Petugas yang sudah ditugaskan tetap tersimpan, tetapi dapat dinonaktifkan.
        }

        $model->update($id, [
            'status_aktif' => (int) !$petugas['status_aktif'],
            'diubah_oleh' => (int) session()->get('pengguna_id'),
            'diubah_pada' => date('Y-m-d H:i:s'),
        ]);
        return $this->json(['berhasil' => true, 'pesan' => 'Status petugas diperbarui.']);
    }
}
