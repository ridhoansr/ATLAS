<?php

namespace App\Controllers;

use App\Libraries\LayananTugas;
use App\Libraries\LayananHakAkses;
use App\Models\PetugasModel;
use App\Models\RincianTugasModel;
use App\Models\TugasModel;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;
use Throwable;

class TugasController extends BaseController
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
        return view('atlas/tugas/index', ['judul' => 'Manajemen Tugas']);
    }

    public function daftar(): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!$workspaceId) return $this->json(['berhasil' => false, 'pesan' => 'Workspace OFFICE tidak aktif.'], 403);

        $filter = [
            'kata_kunci' => trim((string) $this->request->getGet('q')),
            'prioritas' => trim((string) $this->request->getGet('prioritas')),
            'visibilitas' => trim((string) $this->request->getGet('visibilitas')),
        ];
        $tugas = (new TugasModel())->daftarWorkspace($workspaceId, $filter);
        $layanan = new \App\Libraries\LayananHierarkiTugas();
        foreach ($tugas as &$item) {
            $item['ringkasan'] = $layanan->ringkasan((int) $item['id'], $workspaceId);
        }
        unset($item);
        return $this->json(['berhasil' => true, 'data' => $tugas]);
    }

    public function simpan(): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!$workspaceId) return $this->json(['berhasil' => false, 'pesan' => 'Workspace OFFICE tidak aktif.'], 403);

        $id = (int) $this->request->getPost('id');
        $izin = new LayananHakAkses();
        $kodeIzin = $id > 0 ? 'tugas.ubah' : 'tugas.tambah';
        if (!$izin->boleh((int) session()->get('pengguna_id'), $workspaceId, $kodeIzin)) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin untuk aksi ini.'], 403);
        }
        $data = [
            'judul_tugas' => trim((string) $this->request->getPost('judul_tugas')),
            'deskripsi_publik' => trim((string) $this->request->getPost('deskripsi_publik')),
            'catatan_internal' => trim((string) $this->request->getPost('catatan_internal')),
            'tanggal_mulai' => $this->request->getPost('tanggal_mulai') ?: null,
            'tenggat_waktu' => $this->request->getPost('tenggat_waktu') ?: null,
            'prioritas' => strtoupper((string) $this->request->getPost('prioritas')),
            'visibilitas' => strtoupper((string) $this->request->getPost('visibilitas')),
        ];

        $validasi = service('validation');
        $validasi->setRules([
            'judul_tugas' => 'required|max_length[200]',
            'prioritas' => 'required|in_list[RENDAH,SEDANG,TINGGI,MENDESAK]',
            'visibilitas' => 'required|in_list[PUBLIK,INTERNAL]',
            'tanggal_mulai' => 'permit_empty|valid_date[Y-m-d]',
            'tenggat_waktu' => 'permit_empty|valid_date[Y-m-d]',
        ]);
        if (!$validasi->run($data)) {
            return $this->json(['berhasil' => false, 'pesan' => implode(' ', $validasi->getErrors())], 422);
        }
        if ($data['tanggal_mulai'] && $data['tenggat_waktu'] && $data['tenggat_waktu'] < $data['tanggal_mulai']) {
            return $this->json(['berhasil' => false, 'pesan' => 'Tenggat waktu tidak boleh sebelum tanggal mulai.'], 422);
        }

        $model = new TugasModel();
        $lama = $id ? $model->where('workspace_id', $workspaceId)->where('dihapus_pada', null)->find($id) : null;
        if ($id && !$lama) return $this->json(['berhasil' => false, 'pesan' => 'Tugas tidak ditemukan.'], 404);

        $sekarang = date('Y-m-d H:i:s');
        $data['diubah_oleh'] = (int) session()->get('pengguna_id');
        $data['diubah_pada'] = $sekarang;
        if (!$id) {
            $data += [
                'workspace_id' => $workspaceId,
                'dibuat_oleh' => (int) session()->get('pengguna_id'),
                'dibuat_pada' => $sekarang,
            ];
        }

        try {
            $ok = $id ? $model->update($id, $data) : $model->insert($data);
            if (!$ok) return $this->json(['berhasil' => false, 'pesan' => 'Tugas gagal disimpan.'], 500);

            // Beritahu pembuat dan Admin OFFICE setelah data tugas berhasil tersimpan.
            $tugasId = $id ?: (int) $model->getInsertID();
            $penerima = (new \App\Libraries\LayananNotifikasi())->penerimaTugas(
                $workspaceId,
                (int) ($lama['dibuat_oleh'] ?? $data['dibuat_oleh'])
            );
            $jenisNotifikasi = $id ? 'TUGAS_DIUBAH' : 'TUGAS_DIBUAT';
            $judulNotifikasi = $id ? 'Tugas diperbarui' : 'Tugas baru dibuat';
            $pesanNotifikasi = $id
                ? 'Tugas "' . $data['judul_tugas'] . '" telah diperbarui.'
                : 'Tugas "' . $data['judul_tugas'] . '" telah dibuat.';
            (new \App\Libraries\LayananNotifikasi())->buatUntukPenerima(
                $penerima,
                $workspaceId,
                $judulNotifikasi,
                $pesanNotifikasi,
                $jenisNotifikasi,
                'TUGAS',
                $tugasId,
                site_url('office/tugas'),
                'TUGAS:' . $tugasId . ':' . $jenisNotifikasi . ':' . $sekarang
            );

            return $this->json(['berhasil' => true, 'pesan' => $id ? 'Tugas diperbarui.' : 'Tugas berhasil dibuat.']);
        } catch (Throwable $e) {
            log_message('error', 'Simpan tugas gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Terjadi kesalahan saat menyimpan tugas.'], 500);
        }
    }

    public function hapus(int $id): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        $model = new TugasModel();
        $tugas = $model->where('workspace_id', $workspaceId)->where('dihapus_pada', null)->find($id);
        if (!$tugas) return $this->json(['berhasil' => false, 'pesan' => 'Tugas tidak ditemukan.'], 404);

        $model->update($id, [
            'dihapus_pada' => date('Y-m-d H:i:s'),
            'diubah_oleh' => (int) session()->get('pengguna_id'),
            'diubah_pada' => date('Y-m-d H:i:s'),
        ]);
        return $this->json(['berhasil' => true, 'pesan' => 'Tugas diarsipkan.']);
    }

    public function rincian(int $id): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        $tugas = (new TugasModel())->where('workspace_id', $workspaceId)
            ->where('dihapus_pada', null)->find($id);
        if (!$tugas) return $this->json(['berhasil' => false, 'pesan' => 'Tugas tidak ditemukan.'], 404);

        $petugas = (new PetugasModel())->where('workspace_id', $workspaceId)
            ->where('status_aktif', 1)->orderBy('nama_petugas')->findAll();
        return $this->json([
            'berhasil' => true,
            'tugas' => $tugas,
            'rincian' => (new RincianTugasModel())->daftarAktif($id),
            'petugas' => $petugas,
            'ringkasan' => (new LayananTugas())->hitungRingkasan($id, $workspaceId),
        ]);
    }

    public function tambahRincian(): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        try {
            $id = (new LayananTugas())->buatRincian([
                'tugas_id' => (int) $this->request->getPost('tugas_id'),
                'petugas_id' => (int) $this->request->getPost('petugas_id'),
                'nama_pekerjaan' => $this->request->getPost('nama_pekerjaan'),
                'tanggal_mulai' => $this->request->getPost('tanggal_mulai') ?: null,
                'tenggat_waktu' => $this->request->getPost('tenggat_waktu') ?: null,
                'catatan_internal' => $this->request->getPost('catatan_internal'),
            ], $workspaceId);
            return $this->json(['berhasil' => true, 'id' => $id, 'pesan' => 'Rincian pekerjaan ditambahkan.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Tambah rincian tugas gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Rincian pekerjaan gagal disimpan.'], 500);
        }
    }

    public function ubahProgres(int $id): ResponseInterface
    {
        try {
            (new LayananTugas())->ubahProgres(
                $id,
                (string) $this->request->getPost('status'),
                $this->request->getPost('persentase_progres') !== null
                    ? (float) $this->request->getPost('persentase_progres') : null,
                trim((string) $this->request->getPost('catatan_perubahan')),
                (int) session()->get('pengguna_id'),
                $this->workspaceId()
            );
            return $this->json(['berhasil' => true, 'pesan' => 'Progres pekerjaan diperbarui.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Ubah progres tugas gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Perubahan progres gagal disimpan.'], 500);
        }
    }

    // Mengambil pohon item bertingkat untuk satu tugas.
    public function pohon(int $id): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        try {
            $layanan = new \App\Libraries\LayananHierarkiTugas();
            $tugas = (new TugasModel())->where('id', $id)->where('workspace_id', $workspaceId)
                ->where('dihapus_pada', null)->first();
            if (!$tugas) return $this->json(['berhasil' => false, 'pesan' => 'Tugas tidak ditemukan.'], 404);
            $petugas = (new PetugasModel())->where('workspace_id', $workspaceId)
                ->where('status_aktif', 1)->orderBy('nama_petugas')->findAll();
            return $this->json(['berhasil' => true, 'tugas' => $tugas, 'pohon' => $layanan->pohon($id, $workspaceId),
                'petugas' => $petugas, 'ringkasan' => $layanan->ringkasan($id, $workspaceId)]);
        } catch (Throwable $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        }
    }

    public function tambahItem(): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        $izin = new LayananHakAkses();
        if (!$izin->boleh((int) session()->get('pengguna_id'), $workspaceId, 'tugas.tambah')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin menambah item tugas.'], 403);
        }
        try {
            $id = (new \App\Libraries\LayananHierarkiTugas())->tambah([
                'tugas_id' => (int) $this->request->getPost('tugas_id'),
                'parent_id' => (int) $this->request->getPost('parent_id'),
                'petugas_id' => (int) $this->request->getPost('petugas_id'),
                'nama_item' => $this->request->getPost('nama_item'),
                'tanggal_mulai' => $this->request->getPost('tanggal_mulai'),
                'tenggat_waktu' => $this->request->getPost('tenggat_waktu'),
                'catatan_internal' => $this->request->getPost('catatan_internal'),
            ], $workspaceId, (int) session()->get('pengguna_id'));
            return $this->json(['berhasil' => true, 'id' => $id, 'pesan' => 'Item tugas berhasil ditambahkan.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Tambah item hierarki gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Item tugas gagal disimpan.'], 500);
        }
    }


    /**
     * Menampilkan riwayat perubahan status dan progres satu item.
     */
    public function riwayatItem(int $id): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!$workspaceId || !(new LayananHakAkses())->boleh((int) session()->get('pengguna_id'), $workspaceId, 'tugas.lihat')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin melihat riwayat item.'], 403);
        }

        $item = db_connect()->table('item_tugas i')
            ->select('i.id, i.nama_item, t.id AS tugas_id')
            ->join('tugas t', 't.id = i.tugas_id')
            ->where('i.id', $id)
            ->where('t.workspace_id', $workspaceId)
            ->where('t.dihapus_pada', null)
            ->get()->getRowArray();

        if (!$item) return $this->json(['berhasil' => false, 'pesan' => 'Item tugas tidak ditemukan.'], 404);

        $riwayat = db_connect()->table('riwayat_item_tugas r')
            ->select('r.id, r.status_sebelumnya, r.status_baru, r.progres_sebelumnya, r.progres_baru, r.catatan_perubahan, r.dibuat_pada, p.nama_lengkap AS nama_pengguna')
            ->join('pengguna p', 'p.id = r.diubah_oleh', 'left')
            ->where('r.item_tugas_id', $id)
            ->orderBy('r.dibuat_pada', 'DESC')
            ->orderBy('r.id', 'DESC')
            ->get()->getResultArray();

        return $this->json(['berhasil' => true, 'item' => $item, 'riwayat' => $riwayat]);
    }

    public function progresItem(int $id): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!(new LayananHakAkses())->boleh((int) session()->get('pengguna_id'), $workspaceId, 'tugas.ubah')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengubah progres.'], 403);
        }
        try {
            (new \App\Libraries\LayananHierarkiTugas())->ubahProgres(
                $id, (string) $this->request->getPost('status'),
                $this->request->getPost('persentase_progres') !== null ? (float) $this->request->getPost('persentase_progres') : null,
                trim((string) $this->request->getPost('catatan_perubahan')),
                $workspaceId, (int) session()->get('pengguna_id')
            );
            return $this->json(['berhasil' => true, 'pesan' => 'Progres item diperbarui.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Ubah progres item gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Perubahan progres gagal disimpan.'], 500);
        }
    }


    public function ubahItem(int $id): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!(new LayananHakAkses())->boleh((int) session()->get('pengguna_id'), $workspaceId, 'tugas.ubah')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengubah item.'], 403);
        }
        try {
            (new \App\Libraries\LayananHierarkiTugas())->ubahItem($id, [
                'nama_item' => $this->request->getPost('nama_item'),
                'petugas_id' => $this->request->getPost('petugas_id'),
                'tanggal_mulai' => $this->request->getPost('tanggal_mulai'),
                'tenggat_waktu' => $this->request->getPost('tenggat_waktu'),
                'catatan_internal' => $this->request->getPost('catatan_internal'),
            ], $workspaceId, (int) session()->get('pengguna_id'));
            return $this->json(['berhasil' => true, 'pesan' => 'Item tugas diperbarui.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Ubah item tugas gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Item tugas gagal diperbarui.'], 500);
        }
    }

    public function hapusItem(int $id): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!(new LayananHakAkses())->boleh((int) session()->get('pengguna_id'), $workspaceId, 'tugas.hapus')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengarsipkan item.'], 403);
        }
        try {
            (new \App\Libraries\LayananHierarkiTugas())->hapusItem($id, $workspaceId, (int) session()->get('pengguna_id'));
            return $this->json(['berhasil' => true, 'pesan' => 'Item beserta seluruh turunannya diarsipkan.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Arsip item tugas gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Item tugas gagal diarsipkan.'], 500);
        }
    }


    public function tandaiSelesaiItem(int $id): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!(new LayananHakAkses())->boleh((int) session()->get('pengguna_id'), $workspaceId, 'tugas.ubah')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengubah status item.'], 403);
        }
        try {
            $layanan = new \App\Libraries\LayananHierarkiTugas();
            $aksi = (string) $this->request->getPost('aksi');
            if ($aksi === 'buka_kembali') {
                $layanan->bukaKembali($id, $workspaceId, (int) session()->get('pengguna_id'));
                return $this->json(['berhasil' => true, 'pesan' => 'Item dibuka kembali.']);
            }
            $layanan->tandaiSelesai($id, $workspaceId, (int) session()->get('pengguna_id'));
            return $this->json(['berhasil' => true, 'pesan' => 'Item selesai 100%.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Tandai selesai item gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Status item gagal diperbarui.'], 500);
        }
    }

    public function urutkanItem(): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!(new LayananHakAkses())->boleh((int) session()->get('pengguna_id'), $workspaceId, 'tugas.ubah')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengurutkan item.'], 403);
        }
        $payload = $this->request->getJSON(true) ?? [];
        try {
            (new \App\Libraries\LayananHierarkiTugas())->urutkan(
                (int) ($payload['tugas_id'] ?? 0), (int) ($payload['parent_id'] ?? 0),
                (array) ($payload['ids'] ?? []), $workspaceId
            );
            return $this->json(['berhasil' => true, 'pesan' => 'Urutan tugas berhasil disimpan.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        }
    }

}
