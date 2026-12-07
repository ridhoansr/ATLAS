<?php

namespace App\Controllers;

use App\Libraries\LayananHariLibur;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class HariLiburController extends BaseController
{
    public function data(): ResponseInterface
    {
        $dari = (string) $this->request->getGet('start');
        $sampai = (string) $this->request->getGet('end');

        try {
            $data = (new LayananHariLibur())->kalender($dari, $sampai);
            return $this->response->setJSON(['berhasil' => true, 'data' => $data]);
        } catch (\RuntimeException $e) {
            return $this->response->setStatusCode(422)->setJSON([
                'berhasil' => false, 'pesan' => $e->getMessage(),
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Memuat hari libur kalender gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON([
                'berhasil' => false, 'pesan' => 'Data hari libur gagal dimuat.',
            ]);
        }
    }
}
