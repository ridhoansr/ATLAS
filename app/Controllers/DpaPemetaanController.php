<?php

namespace App\Controllers;

use App\Services\DpaRekeningVersiService;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;
use Throwable;

class DpaPemetaanController extends BaseController
{
    private function workspaceId(): int
    {
        return strtoupper((string) session()->get('workspace_kode')) === 'OFFICE'
            ? (int) session()->get('workspace_id') : 0;
    }

    private function boleh(string $aksi): bool
    {
        return (new \App\Libraries\LayananHakAkses())->boleh(
            (int) session()->get('pengguna_id'),
            $this->workspaceId(),
            'realisasi.' . $aksi
        );
    }

    private function json(array $data, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON($data + ['csrfHash' => csrf_hash()]);
    }

    public function index()
    {
        if (!$this->boleh('lihat')) {
            return redirect()->to(site_url('office/realisasi-keuangan'))
                ->with('pesan_gagal', 'Anda tidak memiliki izin melihat pemetaan rekening.');
        }
        return view('atlas/realisasi-keuangan/pemetaan', ['judul' => 'Pemetaan Rekening DPA']);
    }

    public function data(int $dpaId): ResponseInterface
    {
        if (!$this->boleh('lihat')) return $this->json(['berhasil' => false, 'pesan' => 'Akses ditolak.'], 403);
        $db = db_connect();
        $dpa = $db->table('dpa')->where('id', $dpaId)->where('workspace_id', $this->workspaceId())
            ->where('status_aktif', 1)->get()->getRowArray();
        if (!$dpa) return $this->json(['berhasil' => false, 'pesan' => 'DPA tidak ditemukan.'], 404);

        $versi = $db->table('dpa_versi')->where('dpa_id', $dpaId)
            ->orderBy('nomor_versi')->get()->getResultArray();
        $rekening = $db->table('dpa_rekening r')
            ->select('r.id,r.rekening_identitas_id,r.kode_rekening,r.uraian_rekening,r.jumlah_anggaran,r.tingkat,r.rekening_induk_id,v.id AS versi_id,v.nomor_versi,v.jenis_versi,v.status_versi')
            ->join('dpa_subkegiatan s', 's.id=r.dpa_subkegiatan_id')
            ->join('dpa_kegiatan k', 'k.id=s.dpa_kegiatan_id')
            ->join('dpa_versi v', 'v.id=k.dpa_versi_id')
            ->where('v.dpa_id', $dpaId)
            ->orderBy('v.nomor_versi')->orderBy('r.urutan')->orderBy('r.id')
            ->get()->getResultArray();

        $pemetaan = (new DpaRekeningVersiService())->daftarPemetaan($dpaId, $this->workspaceId());
        return $this->json(['berhasil' => true, 'dpa' => $dpa, 'versi' => $versi, 'rekening' => $rekening, 'pemetaan' => $pemetaan]);
    }

    public function simpan(): ResponseInterface
    {
        if (!$this->boleh('impor')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin membuat pemetaan.'], 403);
        $validasi = service('validation');
        $data = [
            'rekening_asal_id' => $this->request->getPost('rekening_asal_id'),
            'rekening_tujuan_id' => $this->request->getPost('rekening_tujuan_id'),
            'jenis_pemetaan' => strtoupper(trim((string) $this->request->getPost('jenis_pemetaan'))),
            'catatan' => trim((string) $this->request->getPost('catatan')),
        ];
        $validasi->setRules([
            'rekening_asal_id' => 'required|is_natural_no_zero',
            'rekening_tujuan_id' => 'required|is_natural_no_zero',
            'jenis_pemetaan' => 'required|in_list[SAMA,BERUBAH,PECAH,GABUNG]',
            'catatan' => 'permit_empty|max_length[2000]',
        ]);
        if (!$validasi->run($data)) return $this->json(['berhasil' => false, 'pesan' => implode(' ', $validasi->getErrors())], 422);
        try {
            $id = (new DpaRekeningVersiService())->buatPemetaan(
                (int) $data['rekening_asal_id'], (int) $data['rekening_tujuan_id'],
                $data['jenis_pemetaan'], $this->workspaceId(),
                (int) session()->get('pengguna_id'), $data['catatan'] ?: null
            );
            return $this->json(['berhasil' => true, 'id' => $id, 'pesan' => 'Pemetaan berhasil dicatat dan menunggu pemeriksaan.'], 201);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Pemetaan rekening gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Pemetaan gagal disimpan.'], 500);
        }
    }

    public function validasi(int $id): ResponseInterface
    {
        if (!$this->boleh('periksa')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin memeriksa pemetaan.'], 403);
        $keputusan = strtoupper(trim((string) $this->request->getPost('keputusan')));
        $catatan = trim((string) $this->request->getPost('catatan'));
        if (!in_array($keputusan, ['DISETUJUI', 'DITOLAK'], true)) {
            return $this->json(['berhasil' => false, 'pesan' => 'Keputusan pemeriksaan tidak valid.'], 422);
        }
        try {
            (new DpaRekeningVersiService())->validasiPemetaan(
                $id, $keputusan, $this->workspaceId(),
                (int) session()->get('pengguna_id'), $catatan ?: null
            );
            return $this->json(['berhasil' => true, 'pesan' => $keputusan === 'DISETUJUI' ? 'Pemetaan disetujui.' : 'Pemetaan ditolak.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Pemeriksaan pemetaan gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Pemeriksaan gagal diproses.'], 500);
        }
    }
}
