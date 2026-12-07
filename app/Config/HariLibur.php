<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class HariLibur extends BaseConfig
{
    public string $urlApi = 'https://app.opica.id/api-libur/api';
    public int $batasWaktu = 20;
    public int $batasKoneksi = 10;
}
