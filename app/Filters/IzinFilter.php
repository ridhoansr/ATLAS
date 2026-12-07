<?php

namespace App\Filters;

use App\Libraries\LayananHakAkses;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class IzinFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $kodeIzin = trim((string) ($arguments[0] ?? ''));
        $layanan = new LayananHakAkses();

        if (!$layanan->boleh(
            (int) session()->get('pengguna_id'),
            (int) session()->get('workspace_id'),
            $kodeIzin
        )) {
            return redirect()->to(site_url('workspace'))
                ->with('pesan_gagal', 'Anda tidak memiliki hak akses untuk membuka fitur tersebut.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Tidak ada proses setelah respons.
    }
}
