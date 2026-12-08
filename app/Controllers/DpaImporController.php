<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;
use Throwable;

class DpaImporController extends BaseController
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
        return $this->response->setStatusCode($status)
            ->setJSON($data + ['csrfHash' => csrf_hash()]);
    }

    public function index()
    {
        if (!$this->boleh('impor')) {
            return redirect()->to(site_url('office/realisasi-keuangan'))
                ->with('pesan_gagal', 'Anda tidak memiliki izin mengimpor dokumen DPA.');
        }
        return view('atlas/realisasi-keuangan/impor', ['judul' => 'Impor Dokumen DPA']);
    }

    public function daftar(): ResponseInterface
    {
        if (!$this->boleh('impor')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin melihat daftar impor.'], 403);
        }

        $data = db_connect()->table('dpa_impor i')
            ->select('i.id, i.nama_file_asli, i.metode_ekstraksi, i.status_impor, i.dibuat_pada, d.nomor_dpa, d.tahun_anggaran')
            ->join('dpa d', 'd.id = i.dpa_id')
            ->where('d.workspace_id', $this->workspaceId())
            ->orderBy('i.id', 'DESC')
            ->get()->getResultArray();

        return $this->json(['berhasil' => true, 'data' => $data]);
    }

    public function unggah(): ResponseInterface
    {
        if (!$this->boleh('impor')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengimpor dokumen DPA.'], 403);
        }

        $nomor = trim((string) $this->request->getPost('nomor_dpa'));
        $tahun = (int) $this->request->getPost('tahun_anggaran');
        $jenis = strtoupper(trim((string) $this->request->getPost('jenis_versi')));
        $file = $this->request->getFile('dokumen');

        if ($nomor === '' || $tahun < 2000 || $tahun > 2200
            || !in_array($jenis, ['MURNI', 'PERGESERAN', 'PERUBAHAN'], true)) {
            return $this->json(['berhasil' => false, 'pesan' => 'Nomor DPA, tahun, atau jenis dokumen tidak valid.'], 422);
        }
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return $this->json(['berhasil' => false, 'pesan' => 'Pilih file PDF yang valid.'], 422);
        }
        if ($file->getSizeByUnit('mb') > 20 || strtolower($file->getExtension()) !== 'pdf'
            || $file->getMimeType() !== 'application/pdf') {
            return $this->json(['berhasil' => false, 'pesan' => 'Dokumen harus berupa PDF dengan ukuran maksimal 20 MB.'], 422);
        }

        $db = db_connect();
        $workspaceId = $this->workspaceId();
        $penggunaId = (int) session()->get('pengguna_id');
        $hash = hash_file('sha256', $file->getTempName());
        $waktu = date('Y-m-d H:i:s');

        $duplikat = $db->table('dpa_impor i')
            ->join('dpa d', 'd.id = i.dpa_id')
            ->where('d.workspace_id', $workspaceId)
            ->where('i.hash_file', $hash)
            ->countAllResults();
        if ($duplikat > 0) {
            return $this->json(['berhasil' => false, 'pesan' => 'File yang sama sudah pernah diunggah pada workspace ini.'], 409);
        }

        $dpa = $db->table('dpa')->where('workspace_id', $workspaceId)
            ->where('nomor_dpa', $nomor)->where('tahun_anggaran', $tahun)
            ->get()->getRowArray();

        if ($dpa) {
            $versiTerakhir = $db->table('dpa_versi')->where('dpa_id', $dpa['id'])
                ->orderBy('nomor_versi', 'DESC')->get()->getRowArray();
            if (!$versiTerakhir && $jenis !== 'MURNI') {
                return $this->json(['berhasil' => false, 'pesan' => 'Versi pertama dokumen wajib DPA Murni.'], 422);
            }
            if ($versiTerakhir && $jenis === 'MURNI') {
                return $this->json(['berhasil' => false, 'pesan' => 'DPA Murni sudah tercatat. Pilih Pergeseran atau Perubahan.'], 422);
            }
        } elseif ($jenis !== 'MURNI') {
            return $this->json(['berhasil' => false, 'pesan' => 'Dokumen pertama untuk nomor dan tahun ini harus DPA Murni.'], 422);
        }

        $db->transBegin();
        try {
            if (!$dpa) {
                $db->table('dpa')->insert([
                    'workspace_id' => $workspaceId,
                    'nomor_dpa' => $nomor,
                    'tahun_anggaran' => $tahun,
                    'nama_dokumen' => $file->getClientName(),
                    'status_aktif' => 1,
                    'dibuat_oleh' => $penggunaId,
                    'dibuat_pada' => $waktu,
                ]);
                $dpaId = (int) $db->insertID();
            } else {
                $dpaId = (int) $dpa['id'];
            }

            $direktori = WRITEPATH . 'uploads/dpa/' . $workspaceId;
            if (!is_dir($direktori) && !mkdir($direktori, 0750, true) && !is_dir($direktori)) {
                throw new RuntimeException('Direktori penyimpanan dokumen tidak dapat dibuat.');
            }
            $namaSimpan = $hash . '.pdf';
            $file->move($direktori, $namaSimpan, true);
            $lokasi = 'uploads/dpa/' . $workspaceId . '/' . $namaSimpan;

            $db->table('dpa_impor')->insert([
                'dpa_id' => $dpaId,
                'dpa_versi_id' => null,
                'nama_file_asli' => $file->getClientName(),
                'lokasi_file' => $lokasi,
                'mime_type' => 'application/pdf',
                'hash_file' => $hash,
                'metode_ekstraksi' => 'BELUM_DIEKSTRAK',
                'status_impor' => 'DIUNGGAH',
                'hasil_ekstraksi' => json_encode(['jenis_versi' => $jenis], JSON_UNESCAPED_UNICODE),
                'diunggah_oleh' => $penggunaId,
                'dibuat_pada' => $waktu,
                'diubah_pada' => $waktu,
            ]);
            $imporId = (int) $db->insertID();

            if ($db->transStatus() === false) {
                throw new RuntimeException('Metadata dokumen gagal disimpan.');
            }
            $db->transCommit();

            return $this->json([
                'berhasil' => true,
                'pesan' => 'Dokumen berhasil diunggah dan menunggu proses ekstraksi.',
                'id' => $imporId,
                'status' => 'DIUNGGAH',
            ], 201);
        } catch (Throwable $e) {
            $db->transRollback();
            if (isset($lokasi) && is_file(WRITEPATH . $lokasi)) {
                @unlink(WRITEPATH . $lokasi);
            }
            log_message('error', 'Unggah DPA gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Dokumen gagal disimpan. Periksa log aplikasi.'], 500);
        }
    }
    public function pratinjau(int $id): ResponseInterface
    {
        if (!$this->boleh('impor')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin melihat pratinjau.'], 403);
        }
        $impor = db_connect()->table('dpa_impor i')
            ->select('i.id, i.status_impor, i.hasil_ekstraksi, d.workspace_id')
            ->join('dpa d', 'd.id = i.dpa_id')
            ->where('i.id', $id)
            ->where('d.workspace_id', $this->workspaceId())
            ->get()->getRowArray();
        if (!$impor) return $this->json(['berhasil' => false, 'pesan' => 'Dokumen impor tidak ditemukan.'], 404);
        if ($impor['status_impor'] !== 'HASIL_EKSTRAKSI') {
            return $this->json(['berhasil' => false, 'pesan' => 'Dokumen belum memiliki hasil ekstraksi.'], 409);
        }
        $hasil = json_decode((string) $impor['hasil_ekstraksi'], true);
        if (!is_array($hasil) || !isset($hasil['kandidat_rekening']) || !is_array($hasil['kandidat_rekening'])) {
            return $this->json(['berhasil' => false, 'pesan' => 'Data hasil ekstraksi tidak valid.'], 422);
        }
        return $this->json([
            'berhasil' => true,
            'data' => [
                'nomor_dokumen' => $hasil['nomor_dokumen'] ?? null,
                'tahun_anggaran' => $hasil['tahun_anggaran'] ?? null,
                'jenis_versi' => $hasil['jenis_versi'] ?? null,
                'kegiatan' => $hasil['kegiatan_terbaca'] ?? null,
                'subkegiatan' => $hasil['subkegiatan_terbaca'] ?? null,
                'rekening' => $hasil['kandidat_rekening'],
                'catatan' => $hasil['catatan'] ?? [],
            ],
        ]);
    }

}
