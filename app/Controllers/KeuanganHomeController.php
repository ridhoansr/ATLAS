<?php

namespace App\Controllers;

use App\Libraries\LayananHakAkses;
use App\Libraries\LayananKeuanganHome;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class KeuanganHomeController extends BaseController
{
    private function bolehLihat(): bool
    {
        return (new LayananHakAkses())->boleh(
            (int) session()->get('pengguna_id'),
            (int) session()->get('workspace_id'),
            'keuangan.lihat'
        );
    }

    private function json(array $data, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)
            ->setJSON($data + ['csrf_hash' => csrf_hash()]);
    }

    public function index()
    {
        if (!$this->bolehLihat()) {
            return redirect()->to(site_url('home'))
                ->with('pesan_gagal', 'Anda tidak memiliki izin melihat Keuangan HOME.');
        }

        return view('atlas/keuangan-home/index', ['judul' => 'Keuangan Pribadi']);
    }

    public function data(): ResponseInterface
    {
        if (!$this->bolehLihat()) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin melihat Keuangan HOME.'], 403);
        }

        try {
            $periode = (string) ($this->request->getGet('periode') ?: date('Y-m'));
            $data = (new LayananKeuanganHome())->ringkasan(
                (int) session()->get('pengguna_id'),
                (int) session()->get('workspace_id'),
                $periode
            );

            return $this->json(['berhasil' => true, 'data' => $data]);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Memuat ringkasan Keuangan HOME gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Ringkasan keuangan gagal dimuat.'], 500);
        }
    }
}
