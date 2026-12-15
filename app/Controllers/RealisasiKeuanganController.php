<?php

namespace App\Controllers;

use App\Services\RealisasiKeuanganService;
use CodeIgniter\HTTP\ResponseInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;
use Throwable;

class RealisasiKeuanganController extends BaseController
{
    private function workspaceId(): int
    {
        return strtoupper((string) session()->get('workspace_kode')) === 'OFFICE'
            ? (int) session()->get('workspace_id') : 0;
    }

    private function json(array $data, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON($data + ['csrfHash' => csrf_hash()]);
    }

    public function index()
    {
        if (!$this->workspaceId()) return redirect()->to(site_url('workspace'));
        $bolehArsipkan = (new \App\Libraries\LayananHakAkses())->boleh(
            (int) session()->get('pengguna_id'),
            $this->workspaceId(),
            'realisasi.arsip.ubah'
        );
        return view('atlas/realisasi-keuangan/index', [
            'judul' => 'Realisasi Keuangan',
            'bolehArsipkan' => $bolehArsipkan,
        ]);
    }

    public function daftarDpa(): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!$workspaceId) return $this->json(['berhasil' => false, 'pesan' => 'Workspace OFFICE tidak aktif.'], 403);
        $data = db_connect()->table('dpa')
            ->where('workspace_id', $workspaceId)->where('status_aktif', 1)->where('dihapus_pada', null)
            ->orderBy('tahun_anggaran', 'DESC')->orderBy('nomor_dpa')
            ->get()->getResultArray();
        return $this->json(['berhasil' => true, 'data' => $data]);
    }

    public function data(int $dpaId): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!$workspaceId) return $this->json(['berhasil' => false, 'pesan' => 'Workspace OFFICE tidak aktif.'], 403);
        try {
            return $this->json(['berhasil' => true] + (new RealisasiKeuanganService())->daftar($workspaceId, $dpaId));
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 404);
        }
    }

    public function pdf(int $dpaId)
    {
        $workspaceId = $this->workspaceId();
        if (!$workspaceId) return redirect()->to(site_url('workspace'));

        try {
            $data = (new RealisasiKeuanganService())->daftar($workspaceId, $dpaId);
        } catch (RuntimeException $e) {
            return redirect()->to(site_url('office/realisasi-keuangan'))->with('pesan_gagal', $e->getMessage());
        }

        $rekening = $data['rekening'] ?? [];
        $akar = array_filter($rekening, static fn($r) => empty($r['rekening_induk_id']));
        $totalPagu = array_sum(array_map(static fn($r) => (float) $r['jumlah_anggaran'], $akar));
        $totalRealisasi = array_sum(array_map(static fn($r) => (float) $r['realisasi'], $akar));
        $formatRupiah = static fn($nilai) => 'Rp ' . number_format((float) $nilai, 0, ',', '.');

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('atlas/realisasi-keuangan/realisasi_pdf', [
            'dpa' => $data['dpa'],
            'versi' => $data['versi'],
            'rekening' => $rekening,
            'totalPagu' => $totalPagu,
            'totalRealisasi' => $totalRealisasi,
            'formatRupiah' => $formatRupiah,
        ]), 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        $nama = 'realisasi-' . preg_replace('/[^A-Za-z0-9_-]/', '-', (string) $data['dpa']['nomor_dpa'])
            . '-' . $data['dpa']['tahun_anggaran'] . '.pdf';
        return $this->response->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $nama . '"')
            ->setBody($pdf->output());
    }

    public function riwayat(int $rekeningId): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!$workspaceId) return $this->json(['berhasil' => false, 'pesan' => 'Workspace OFFICE tidak aktif.'], 403);
        try {
            return $this->json(['berhasil' => true, 'data' => (new RealisasiKeuanganService())->riwayat($rekeningId, $workspaceId)]);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 404);
        }
    }

    public function simpan(): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!$workspaceId) return $this->json(['berhasil' => false, 'pesan' => 'Workspace OFFICE tidak aktif.'], 403);
        $data = [
            'dpa_rekening_id' => (int) $this->request->getPost('dpa_rekening_id'),
            'tanggal_transaksi' => (string) $this->request->getPost('tanggal_transaksi'),
            'uraian' => trim((string) $this->request->getPost('uraian')),
            'nominal' => $this->request->getPost('nominal'),
        ];
        $validasi = service('validation');
        $validasi->setRules([
            'dpa_rekening_id' => 'required|is_natural_no_zero',
            'tanggal_transaksi' => 'required|valid_date[Y-m-d]',
            'nominal' => 'required|decimal|greater_than[0]',
            'uraian' => 'permit_empty|max_length[255]',
        ]);
        if (!$validasi->run($data)) return $this->json(['berhasil' => false, 'pesan' => implode(' ', $validasi->getErrors())], 422);
        try {
            $id = (new RealisasiKeuanganService())->tambah($data, $workspaceId, (int) session()->get('pengguna_id'));
            return $this->json(['berhasil' => true, 'id' => $id, 'pesan' => 'Realisasi berhasil ditambahkan.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Tambah realisasi gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Realisasi gagal disimpan.'], 500);
        }
    }

    public function ubah(int $id): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!$workspaceId) return $this->json(['berhasil' => false, 'pesan' => 'Workspace OFFICE tidak aktif.'], 403);
        $data = [
            'tanggal_transaksi' => (string) $this->request->getPost('tanggal_transaksi'),
            'uraian' => trim((string) $this->request->getPost('uraian')),
            'nominal' => $this->request->getPost('nominal'),
            'alasan' => trim((string) $this->request->getPost('alasan')),
        ];
        $validasi = service('validation');
        $validasi->setRules([
            'tanggal_transaksi' => 'required|valid_date[Y-m-d]',
            'nominal' => 'required|decimal|greater_than[0]',
            'uraian' => 'permit_empty|max_length[255]',
        ]);
        if (!$validasi->run($data)) return $this->json(['berhasil' => false, 'pesan' => implode(' ', $validasi->getErrors())], 422);
        try {
            (new RealisasiKeuanganService())->ubah($id, $data, $workspaceId, (int) session()->get('pengguna_id'));
            return $this->json(['berhasil' => true, 'pesan' => 'Realisasi berhasil dikoreksi.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Koreksi realisasi gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Koreksi realisasi gagal disimpan.'], 500);
        }
    }

    public function hapus(int $id): ResponseInterface
    {
        $workspaceId = $this->workspaceId();
        if (!$workspaceId) return $this->json(['berhasil' => false, 'pesan' => 'Workspace OFFICE tidak aktif.'], 403);
        $alasan = trim((string) $this->request->getPost('alasan'));
        try {
            (new RealisasiKeuanganService())->hapus($id, $alasan, $workspaceId, (int) session()->get('pengguna_id'));
            return $this->json(['berhasil' => true, 'pesan' => 'Transaksi dibatalkan dan riwayat disimpan.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Pembatalan realisasi gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Transaksi gagal dibatalkan.'], 500);
        }
    }
}