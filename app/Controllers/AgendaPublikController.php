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
        $daftarJenis = [];
        if ($workspace) {
            $daftarJenis = $db->table('jenis_agenda')->select('id, nama_jenis')
                ->where('workspace_id', (int) $workspace['id'])
                ->where('status_aktif', 1)->orderBy('nama_jenis')->get()->getResultArray();
        }

        if ($workspace && $kesalahanFilter === null) {
            try {
                $filter = [];
                // Status Berlangsung dihitung dari tanggal kejadian; agenda lewat yang belum selesai tetap aktif.
                if ($status !== '' && $status !== 'BERLANGSUNG') $filter['status'] = $status;
                if ($jenisId > 0) $filter['jenis_agenda_id'] = $jenisId;

                $kejadian = (new LayananAgenda())->kejadianKalender(
                    (int) $workspace['id'], $dari, $sampai, $filter
                );

                if ($status === 'BERLANGSUNG') {
                    $hariIni = date('Y-m-d');
                    $kejadian = array_values(array_filter($kejadian, static fn(array $item): bool =>
                        ($item['status_kejadian'] ?? $item['status_agenda'] ?? '') !== 'SELESAI'
                        && ($item['tanggal_mulai'] ?? '') <= $hariIni
                    ));
                }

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

                    // Hanya atribut yang disetujui untuk informasi publik yang dikirim ke browser.
                    $daftarAgenda[] = [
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
                }
            } catch (Throwable $e) {
                log_message('error', 'Memuat agenda publik gagal: {pesan}', ['pesan' => $e->getMessage()]);
            }
        }

        usort($daftarAgenda, static fn(array $a, array $b): int =>
            ($a['tanggal_mulai'] . ' ' . ($a['waktu_mulai'] ?? '00:00:00'))
            <=> ($b['tanggal_mulai'] . ' ' . ($b['waktu_mulai'] ?? '00:00:00'))
        );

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
            'tanggalKalenderAwal' => $tanggalDari !== '' ? $tanggalDari : $tahunEfektif . '-01-01',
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
