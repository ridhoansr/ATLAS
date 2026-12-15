<?php

namespace App\Controllers;

use App\Libraries\LayananHakAkses;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;
use Throwable;

class JenisAgendaController extends BaseController
{
    private function workspaceId(): int
    {
        return strtoupper((string) session()->get('workspace_kode')) === 'OFFICE'
            ? (int) session()->get('workspace_id') : 0;
    }

    private function boleh(string $aksi): bool
    {
        return (new LayananHakAkses())->boleh(
            (int) session()->get('pengguna_id'),
            $this->workspaceId(),
            'agenda.jenis.' . $aksi
        );
    }

    private function json(array $data, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON($data);
    }

    public function index()
    {
        if (!$this->boleh('lihat')) {
            return redirect()->to(site_url('office/agenda'))->with('pesan_gagal', 'Anda tidak memiliki izin melihat master jenis agenda.');
        }

        return view('atlas/agenda/jenis/index', ['judul' => 'Master Jenis Agenda']);
    }

    public function daftar(): ResponseInterface
    {
        if (!$this->boleh('lihat')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin melihat master jenis agenda.'], 403);
        }

        $workspaceId = $this->workspaceId();
        $q = trim((string) $this->request->getGet('q'));
        $builder = db_connect()->table('jenis_agenda')
            ->select("jenis_agenda.*, (SELECT COUNT(*) FROM agenda a WHERE a.jenis_agenda_id = jenis_agenda.id AND a.workspace_id = jenis_agenda.workspace_id) AS jumlah_agenda", false)
            ->where('workspace_id', $workspaceId);

        if ($q !== '') {
            $builder->like('nama_jenis', $q);
        }

        return $this->json([
            'berhasil' => true,
            'data' => $builder->orderBy('status_aktif', 'DESC')
                ->orderBy('nama_jenis', 'ASC')->get()->getResultArray(),
        ]);
    }

    public function simpan(): ResponseInterface
    {
        $id = (int) $this->request->getPost('id');
        $aksi = $id > 0 ? 'ubah' : 'tambah';
        if (!$this->boleh($aksi)) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin untuk menyimpan jenis agenda.'], 403);
        }

        $workspaceId = $this->workspaceId();
        $nama = trim((string) $this->request->getPost('nama_jenis'));
        $warna = trim((string) $this->request->getPost('warna')) ?: '#2878C7';

        $validasi = service('validation');
        $validasi->setRules([
            'nama_jenis' => 'required|max_length[100]',
        ]);
        if (!$validasi->run(['nama_jenis' => $nama])) {
            return $this->json(['berhasil' => false, 'pesan' => implode(' ', $validasi->getErrors())], 422);
        }
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $warna)) {
            return $this->json(['berhasil' => false, 'pesan' => 'Warna harus menggunakan format HEX, contoh #2878C7.'], 422);
        }

        $db = db_connect();
        $builder = $db->table('jenis_agenda')->where('workspace_id', $workspaceId)->where('nama_jenis', $nama);
        if ($id > 0) {
            $builder->where('id !=', $id);
        }
        if ($builder->countAllResults() > 0) {
            return $this->json(['berhasil' => false, 'pesan' => 'Nama jenis agenda sudah digunakan.'], 422);
        }

        $lama = null;
        if ($id > 0) {
            $lama = $db->table('jenis_agenda')->where('workspace_id', $workspaceId)->where('id', $id)->get()->getRowArray();
            if (!$lama) {
                return $this->json(['berhasil' => false, 'pesan' => 'Jenis agenda tidak ditemukan.'], 404);
            }
        }

        $sekarang = date('Y-m-d H:i:s');
        $data = [
            'nama_jenis' => $nama,
            'warna' => strtoupper($warna),
            'diubah_pada' => $sekarang,
        ];

        try {
            if ($id > 0) {
                $db->table('jenis_agenda')->where('workspace_id', $workspaceId)->where('id', $id)->update($data);
            } else {
                $data += [
                    'workspace_id' => $workspaceId,
                    'status_aktif' => 1,
                    'dibuat_oleh' => (int) session()->get('pengguna_id'),
                    'dibuat_pada' => $sekarang,
                ];
                $db->table('jenis_agenda')->insert($data);
            }

            return $this->json([
                'berhasil' => true,
                'pesan' => $id > 0 ? 'Jenis agenda berhasil diperbarui.' : 'Jenis agenda berhasil ditambahkan.',
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Menyimpan jenis agenda gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Jenis agenda gagal disimpan.'], 500);
        }
    }

    /**
     * Menghapus jenis agenda hanya jika belum pernah dipakai oleh agenda mana pun.
     * Pemeriksaan mencakup agenda aktif maupun yang sudah diarsipkan.
     */
    public function hapus(int $id): ResponseInterface
    {
        if (!$this->boleh('hapus')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin menghapus jenis agenda.'], 403);
        }

        $db = db_connect();
        $workspaceId = $this->workspaceId();
        $jenis = $db->table('jenis_agenda')
            ->where('workspace_id', $workspaceId)
            ->where('id', $id)
            ->get()->getRowArray();

        if (!$jenis) {
            return $this->json(['berhasil' => false, 'pesan' => 'Jenis agenda tidak ditemukan.'], 404);
        }

        $jumlahAgenda = $db->table('agenda')
            ->where('workspace_id', $workspaceId)
            ->where('jenis_agenda_id', $id)
            ->countAllResults();

        if ($jumlahAgenda > 0) {
            return $this->json([
                'berhasil' => false,
                'pesan' => 'Jenis agenda tidak dapat dihapus karena sudah digunakan oleh ' . $jumlahAgenda . ' agenda. Nonaktifkan jenis ini jika tidak ingin digunakan lagi.',
            ], 422);
        }

        try {
            $db->table('jenis_agenda')
                ->where('workspace_id', $workspaceId)
                ->where('id', $id)
                ->delete();

            return $this->json(['berhasil' => true, 'pesan' => 'Jenis agenda berhasil dihapus.']);
        } catch (Throwable $e) {
            log_message('error', 'Menghapus jenis agenda gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Jenis agenda gagal dihapus.'], 500);
        }
    }

    public function ubahStatus(int $id): ResponseInterface
    {
        if (!$this->boleh('ubah')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengarsipkan jenis agenda.'], 403);
        }

        $db = db_connect();
        $workspaceId = $this->workspaceId();
        $jenis = $db->table('jenis_agenda')->where('workspace_id', $workspaceId)->where('id', $id)->get()->getRowArray();
        if (!$jenis) {
            return $this->json(['berhasil' => false, 'pesan' => 'Jenis agenda tidak ditemukan.'], 404);
        }

        $aktif = (int) $jenis['status_aktif'] !== 1;
        $db->table('jenis_agenda')->where('workspace_id', $workspaceId)->where('id', $id)->update([
            'status_aktif' => $aktif ? 1 : 0,
            'diubah_pada' => date('Y-m-d H:i:s'),
        ]);

        return $this->json([
            'berhasil' => true,
            'pesan' => $aktif ? 'Jenis agenda berhasil diaktifkan.' : 'Jenis agenda berhasil diarsipkan.',
        ]);
    }
}
