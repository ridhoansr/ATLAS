<?php

namespace App\Controllers;

use App\Libraries\LayananAgenda;
use App\Libraries\LayananHariLibur;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class AgendaPublikController extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $tahunSekarang = (int) date('Y');
        $tahun = trim((string) $this->request->getGet('tahun'));
        $tanggalDari = trim((string) $this->request->getGet('tanggal_dari'));
        $tanggalSampai = trim((string) $this->request->getGet('tanggal_sampai'));
        $kataKunci = trim((string) $this->request->getGet('q'));
        $status = strtoupper(trim((string) $this->request->getGet('status')));
        $jenisId = (int) $this->request->getGet('jenis_agenda_id');
        $kesalahanFilter = null;

        if ($tahun !== '' && $tahun !== 'TANGGAL' && (!ctype_digit($tahun) || (int) $tahun < 1900 || (int) $tahun > 2200)) {
            $kesalahanFilter = 'Tahun yang dipilih tidak valid.';
        }
        if ($tahun === 'TANGGAL' && ($tanggalDari === '' || $tanggalSampai === '')) {
            $kesalahanFilter = 'Pilih tanggal mulai dan tanggal akhir untuk menggunakan filter sesuai tanggal dipilih.';
        } elseif (($tanggalDari !== '' && $tanggalSampai === '') || ($tanggalDari === '' && $tanggalSampai !== '')) {
            $kesalahanFilter = 'Tanggal mulai dan tanggal akhir harus diisi bersama-sama.';
        } elseif ($tanggalDari !== '' && $tanggalSampai !== '') {
            if (!$this->tanggalValid($tanggalDari) || !$this->tanggalValid($tanggalSampai) || $tanggalSampai < $tanggalDari) {
                $kesalahanFilter = 'Rentang tanggal tidak valid. Periksa tanggal mulai dan tanggal akhir.';
            } elseif ($tahun !== '' && $tahun !== 'TANGGAL' && (
                (int) substr($tanggalDari, 0, 4) !== (int) $tahun ||
                (int) substr($tanggalSampai, 0, 4) !== (int) $tahun
            )) {
                $kesalahanFilter = 'Filter waktu tidak konsisten. Tahun harus sama dengan tahun pada kedua tanggal.';
            }
        }

        $tahunEfektif = ($tahun !== '' && $tahun !== 'TANGGAL') ? (int) $tahun : $tahunSekarang;
        $dari = $tanggalDari !== '' ? $tanggalDari : $tahunEfektif . '-01-01';
        $sampai = $tanggalSampai !== '' ? $tanggalSampai : $tahunEfektif . '-12-31';

        $workspace = $db->table('workspace')->where('kode_workspace', 'OFFICE')
            ->where('status_aktif', 1)->get()->getRowArray();

        $daftarAgenda = [];
        $daftarStatistik = [];
        $daftarJenis = [];
        if ($workspace) {
            $daftarJenis = $db->table('jenis_agenda')->select('id, nama_jenis')
                ->where('workspace_id', (int) $workspace['id'])
                ->where('status_aktif', 1)->orderBy('nama_jenis')->get()->getResultArray();
        }

        if ($workspace && $kesalahanFilter === null) {
            try {
                // Ambil seluruh kejadian pada rentang yang dipilih. Statistik tidak dipersempit oleh filter status,
                // sedangkan daftar agenda tetap mengikuti seluruh filter pengguna.
                $filter = [];
                if ($jenisId > 0) $filter['jenis_agenda_id'] = $jenisId;

                $kejadian = (new LayananAgenda())->kejadianKalender(
                    (int) $workspace['id'], $dari, $sampai, $filter
                );

                foreach ($kejadian as $item) {
                    if (($item['status_agenda'] ?? 'TERJADWAL') === 'DIBATALKAN') continue;
                    if ($kataKunci !== '') {
                        $teks = mb_strtolower(
                            ($item['judul_agenda'] ?? '') . ' ' .
                            ($item['nama_jenis'] ?? '') . ' ' .
                            ($item['lokasi'] ?? '') . ' ' .
                            ($item['deskripsi'] ?? '')
                        );
                        if (!str_contains($teks, mb_strtolower($kataKunci))) continue;
                    }

                    // Hanya atribut yang memang ditampilkan pada halaman publik.
                    $agendaPublik = [
                        'id' => (int) ($item['agenda_id'] ?? $item['id'] ?? 0),
                        'judul' => $item['judul_agenda'] ?? '',
                        'jenis' => $item['nama_jenis'] ?? 'Agenda',
                        'tanggal_mulai' => $item['tanggal_mulai'] ?? '',
                        'tanggal_selesai' => $item['tanggal_selesai'] ?? '',
                        'waktu_mulai' => $item['waktu_mulai'] ?? null,
                        'waktu_selesai' => $item['waktu_selesai'] ?? null,
                        'sepanjang_hari' => (int) ($item['sepanjang_hari'] ?? 0),
                        'lokasi' => $item['lokasi'] ?? '',
                        'deskripsi' => $item['deskripsi'] ?? '',
                        'status' => $item['status_kejadian'] ?? $item['status_agenda'] ?? 'TERJADWAL',
                        'warna' => $item['warna'] ?? '#2878C7',
                    ];
                    $daftarStatistik[] = $agendaPublik;

                    $hariIni = date('Y-m-d');
                    $statusEfektif = strtoupper((string) $agendaPublik['status']);
                    $kelompok = $statusEfektif === 'SELESAI'
                        ? 'SELESAI'
                        : ($agendaPublik['tanggal_mulai'] > $hariIni ? 'DATANG' : 'BERLANGSUNG');

                    if ($status !== '') {
                        if ($status === 'BERLANGSUNG' && $kelompok !== 'BERLANGSUNG') continue;
                        if ($status !== 'BERLANGSUNG' && $statusEfektif !== $status) continue;
                    }
                    $daftarAgenda[] = $agendaPublik;
                }
            } catch (Throwable $e) {
                log_message('error', 'Memuat agenda publik gagal: {pesan}', ['pesan' => $e->getMessage()]);
            }
        }

        usort($daftarAgenda, static fn(array $a, array $b): int =>
            ($a['tanggal_mulai'] . ' ' . ($a['waktu_mulai'] ?? '00:00:00'))
            <=> ($b['tanggal_mulai'] . ' ' . ($b['waktu_mulai'] ?? '00:00:00'))
        );
        usort($daftarStatistik, static fn(array $a, array $b): int =>
            ($a['tanggal_mulai'] . ' ' . ($a['waktu_mulai'] ?? '00:00:00'))
            <=> ($b['tanggal_mulai'] . ' ' . ($b['waktu_mulai'] ?? '00:00:00'))
        );

        // Ringkasan status dihitung dari seluruh agenda pada periode dan pencarian yang dipilih.
        $ringkasan = ['total' => count($daftarStatistik), 'berlangsung' => 0, 'akan_datang' => 0, 'selesai' => 0];
        $statistikBulanan = [];
        $hariIni = date('Y-m-d');
        foreach ($daftarStatistik as $item) {
            $statusEfektif = strtoupper((string) $item['status']);
            if ($statusEfektif === 'SELESAI') {
                $ringkasan['selesai']++;
            } elseif ($item['tanggal_mulai'] > $hariIni) {
                $ringkasan['akan_datang']++;
            } else {
                $ringkasan['berlangsung']++;
            }

            $kunciBulan = substr($item['tanggal_mulai'], 0, 7);
            if ($kunciBulan !== '') $statistikBulanan[$kunciBulan] = ($statistikBulanan[$kunciBulan] ?? 0) + 1;
        }
        ksort($statistikBulanan);
        $jumlahTahunGrafik = count(array_unique(array_map(
            static fn(string $kunci): string => substr($kunci, 0, 4),
            array_keys($statistikBulanan)
        )));
        if (count($statistikBulanan) > 12) $statistikBulanan = array_slice($statistikBulanan, -12, null, true);
        $labelBulan = [
            '01'=>'Jan','02'=>'Feb','03'=>'Mar','04'=>'Apr','05'=>'Mei','06'=>'Jun',
            '07'=>'Jul','08'=>'Agu','09'=>'Sep','10'=>'Okt','11'=>'Nov','12'=>'Des',
        ];
        $grafikBulanan = [];
        foreach ($statistikBulanan as $kunci => $jumlah) {
            $bagian = explode('-', $kunci);
            $grafikBulanan[] = [
                'label' => ($labelBulan[$bagian[1] ?? ''] ?? $kunci) . ($jumlahTahunGrafik > 1 ? ' ' . ($bagian[0] ?? '') : ''),
                'jumlah' => (int) $jumlah,
            ];
        }

        $tanggalTersedia = $workspace
            ? $db->table('agenda a')->selectMin('a.tanggal_mulai', 'tanggal_min')
                ->where('a.workspace_id', (int) $workspace['id'])
                ->where('a.dihapus_pada', null)->get()->getRowArray()
            : [];
        $tahunMinimum = !empty($tanggalTersedia['tanggal_min'])
            ? (int) substr($tanggalTersedia['tanggal_min'], 0, 4) : $tahunSekarang;

        return view('atlas/agenda/publik', [
            'judul' => 'Agenda Publik',
            'daftarAgenda' => $daftarAgenda,
            'ringkasan' => $ringkasan,
            'grafikBulanan' => $grafikBulanan,
            'daftarJenis' => $daftarJenis,
            'filterTahun' => $tahun === 'TANGGAL' ? 'TANGGAL' : (string) $tahunEfektif,
            'tanggalDari' => $tanggalDari,
            'tanggalSampai' => $tanggalSampai,
            'kataKunci' => $kataKunci,
            'filterStatus' => $status,
            'filterJenis' => $jenisId,
            'kesalahanFilter' => $kesalahanFilter,
            'tahunMinimum' => $tahunMinimum,
            'tahunMaksimum' => max($tahunSekarang + 5, $tahunEfektif),
            'tanggalKalenderAwal' => $tanggalDari !== '' ? $tanggalDari : date('Y-m-d'),
        ]);
    }

    /** Endpoint publik baca-saja untuk hari libur yang disinkronkan dari API OPICA. */
    public function dataHariLibur(): ResponseInterface
    {
        $dari = (string) $this->request->getGet('start');
        $sampai = (string) $this->request->getGet('end');
        try {
            $data = (new LayananHariLibur())->kalender($dari, $sampai);
            return $this->response->setJSON(['berhasil' => true, 'data' => $data]);
        } catch (\RuntimeException $e) {
            return $this->response->setStatusCode(422)->setJSON(['berhasil' => false, 'pesan' => $e->getMessage()]);
        } catch (Throwable $e) {
            log_message('error', 'Memuat hari libur publik gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['berhasil' => false, 'pesan' => 'Data hari libur gagal dimuat.']);
        }
    }

    private function tanggalValid(string $tanggal): bool
    {
        $objek = \DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
        return $objek !== false && $objek->format('Y-m-d') === $tanggal;
    }
}
