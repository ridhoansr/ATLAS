<?php

namespace App\\Filters;

use App\\Libraries\\LayananHakAkses;
use CodeIgniter\\Filters\\FilterInterface;
use CodeIgniter\\HTTP\\RequestInterface;
use CodeIgniter\\HTTP\\ResponseInterface;

class IzinFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $kodeIzin = array_values(array_filter(array_map(
            static fn($kode) => trim((string) $kode),
            $arguments ?? []
        )));
        $layanan = new LayananHakAkses();
        $penggunaId = (int) session()->get('pengguna_id');
        $workspaceId = (int) session()->get('workspace_id');

        // Jika lebih dari satu izin diberikan, cukup salah satunya yang dimiliki pengguna.
        foreach ($kodeIzin as $kode) {
            if ($layanan->boleh($penggunaId, $workspaceId, $kode)) {
                return null;
            }
        }

        return redirect()->to(site_url('workspace'))
            ->with('pesan_gagal', 'Anda tidak memiliki hak akses untuk membuka fitur tersebut.');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Tidak ada proses setelah respons.
    }
}
