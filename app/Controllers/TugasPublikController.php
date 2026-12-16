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

        // Statistik dihitung dari tugas utama yang telah lolos visibilitas publik dan filter periode.
        $hariIni = date('Y-m-d');
        $statistik = ['total' => count($data), 'berlangsung' => 0, 'akan_datang' => 0, 'selesai' => 0];
        $totalProgres = 0.0;
        $grafikBulanan = [];
        $tugasPrioritasProgres = [];

        foreach ($data as $tugas) {
            $progres = min(100, max(0, (float) ($tugas['ringkasan']['progres'] ?? 0)));
            $tanggalMulai = (string) ($tugas['tanggal_mulai'] ?? '');
            if ($progres >= 100) {
                $statistik['selesai']++;
            } elseif ($tanggalMulai !== '' && $tanggalMulai > $hariIni) {
                $statistik['akan_datang']++;
            } else {
                $statistik['berlangsung']++;
            }

            $totalProgres += $progres;
            $bulan = $tanggalMulai !== '' ? substr($tanggalMulai, 0, 7) : '';
            if ($bulan !== '') $grafikBulanan[$bulan] = ($grafikBulanan[$bulan] ?? 0) + 1;

            if ($progres > 0 && $progres < 100) {
                $tugasPrioritasProgres[] = [
                    'judul' => $tugas['judul_tugas'] ?? '',
                    'progres' => $progres,
                    'tanggal_mulai' => $tanggalMulai,
                    'tenggat_waktu' => $tugas['tenggat_waktu'] ?? '',
                ];
            }
        }

        $progresKeseluruhan = $data ? round($totalProgres / count($data), 2) : 0.0;
        ksort($grafikBulanan);
        $labelBulan = [
            '01'=>'Jan','02'=>'Feb','03'=>'Mar','04'=>'Apr','05'=>'Mei','06'=>'Jun',
            '07'=>'Jul','08'=>'Agu','09'=>'Sep','10'=>'Okt','11'=>'Nov','12'=>'Des',
        ];
        $grafikBulanan = [];
        foreach (array_slice($grafikBulanan, -12, null, true) as $kunci => $jumlah) {
            $bagian = explode('-', $kunci);
            $grafikBulanan[] = [
                'label' => ($labelBulan[$bagian[1] ?? ''] ?? $kunci),
                'jumlah' => (int) $jumlah,
            ];
        }
        usort($tugasPrioritasProgres, static fn(array $a, array $b): int => $b['progres'] <=> $a['progres']);
        $tugasPrioritasProgres = array_slice($tugasPrioritasProgres, 0, 6);

        return view('atlas/tugas/publik', [
            'judul' => 'Informasi Progres Tugas',
            'daftarTugas' => $data,
            'statistik' => $statistik,
            'progresKeseluruhan' => $progresKeseluruhan,
            'grafikBulanan' => $grafikBulanan,
            'tugasPrioritasProgres' => $tugasPrioritasProgres,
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
