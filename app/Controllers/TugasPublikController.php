<?php

namespace App\Controllers;

use App\Models\TugasModel;
use App\Libraries\LayananHierarkiTugas;

class TugasPublikController extends BaseController
{
    public function index()
    {
        $tahunSekarang = (int) date('Y');
        $tahun = trim((string) $this->request->getGet('tahun'));
        $tahunDipilih = $tahun !== '' ? $tahun : (string) $tahunSekarang;
        $tanggalDari = trim((string) $this->request->getGet('tanggal_dari'));
        $tanggalSampai = trim((string) $this->request->getGet('tanggal_sampai'));
        $kesalahanFilter = null;

        if (($tanggalDari !== '' && $tanggalSampai === '') || ($tanggalDari === '' && $tanggalSampai !== '')) {
            $kesalahanFilter = 'Tanggal awal dan tanggal akhir harus diisi bersama-sama.';
        } elseif ($tanggalDari !== '' && $tanggalSampai !== '') {
            $validDari = $this->tanggalValid($tanggalDari);
            $validSampai = $this->tanggalValid($tanggalSampai);
            if (!$validDari || !$validSampai || $tanggalSampai < $tanggalDari) {
                $kesalahanFilter = 'Rentang tanggal tidak valid. Periksa tanggal awal dan tanggal akhir.';
            } elseif ($tahun !== '' && (
                !ctype_digit($tahun) ||
                (int) substr($tanggalDari, 0, 4) !== (int) $tahun ||
                (int) substr($tanggalSampai, 0, 4) !== (int) $tahun
            )) {
                $kesalahanFilter = 'Filter tidak konsisten. Tahun pada rentang tanggal harus sama dengan tahun yang dipilih.';
            }
        } elseif ($tahun !== '' && (!ctype_digit($tahun) || (int) $tahun < 1900 || (int) $tahun > 2200)) {
            $kesalahanFilter = 'Tahun yang dipilih tidak valid.';
        }

        $filter = [];
        if ($kesalahanFilter === null) {
            if ($tanggalDari !== '' && $tanggalSampai !== '') {
                $filter = ['tanggal_dari' => $tanggalDari, 'tanggal_sampai' => $tanggalSampai];
            } else {
                $filter = ['tanggal_dari' => $tahunDipilih . '-01-01', 'tanggal_sampai' => $tahunDipilih . '-12-31'];
            }
        }

        $workspace = db_connect()->table('workspace')
            ->where('kode_workspace', 'OFFICE')
            ->where('status_aktif', 1)->get()->getRowArray();

        $tanggalMinimum = $workspace
            ? db_connect()->table('tugas')->selectMin('tanggal_mulai', 'tanggal_min')
                ->where('workspace_id', (int) $workspace['id'])
                ->where('visibilitas', 'PUBLIK')->where('dihapus_pada', null)
                ->get()->getRowArray()
            : [];
        $tahunMinimum = !empty($tanggalMinimum['tanggal_min'])
            ? (int) substr($tanggalMinimum['tanggal_min'], 0, 4) : $tahunSekarang;

        $data = ($workspace && $kesalahanFilter === null)
            ? (new TugasModel())->daftarPublik((int) $workspace['id'], $filter)
            : [];

        $layanan = new LayananHierarkiTugas();
        foreach ($data as &$tugas) {
            $tugas['ringkasan'] = $layanan->ringkasan((int) $tugas['id'], (int) ($workspace['id'] ?? 0));
        }
        unset($tugas);

        return view('atlas/tugas/publik', [
            'judul' => 'Informasi Progres Tugas',
            'daftarTugas' => $data,
            'filterTahun' => $tahunDipilih,
            'tanggalDariTampilan' => $tanggalDari !== '' ? $tanggalDari : $tahunDipilih . '-01-01',
            'tanggalSampaiTampilan' => $tanggalSampai !== '' ? $tanggalSampai : $tahunDipilih . '-12-31',
            'tanggalDari' => $tanggalDari,
            'tanggalSampai' => $tanggalSampai,
            'kesalahanFilter' => $kesalahanFilter,
            'tahunMinimum' => $tahunMinimum,
            'tahunMaksimum' => max($tahunSekarang + 5, (int) ($tahun ?: $tahunSekarang)),
        ]);
    }

    private function tanggalValid(string $tanggal): bool
    {
        $objek = \DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
        return $objek !== false && $objek->format('Y-m-d') === $tanggal;
    }
}
