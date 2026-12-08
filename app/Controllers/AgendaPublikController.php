<?php

namespace App\Controllers;

use App\Libraries\LayananAgenda;
use Throwable;

class AgendaPublikController extends BaseController
{
    public function index()
    {
        $tahunSekarang = (int) date('Y');
        $tahun = trim((string) $this->request->getGet('tahun'));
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

        $tahunEfektif = $tahun !== '' ? $tahun : (string) $tahunSekarang;
        $tanggalAwal = $tanggalDari !== '' && $tanggalSampai !== ''
            ? $tanggalDari : $tahunEfektif . '-01-01';
        $tanggalAkhir = $tanggalDari !== '' && $tanggalSampai !== ''
            ? $tanggalSampai : $tahunEfektif . '-12-31';

        $agendaPublik = [];
        if ($kesalahanFilter === null) {
            $workspace = db_connect()->table('workspace')
                ->where('kode_workspace', 'OFFICE')
                ->where('status_aktif', 1)
                ->get()->getRowArray();

            if ($workspace) {
                try {
                    $kejadian = (new LayananAgenda())->kejadianKalender(
                        (int) $workspace['id'],
                        $tanggalAwal,
                        $tanggalAkhir
                    );

                    foreach ($kejadian as $item) {
                        if (($item['status_agenda'] ?? 'TERJADWAL') === 'DIBATALKAN') {
                            continue;
                        }

                        $agendaPublik[] = [
                            'judul_agenda' => $item['judul_agenda'] ?? '',
                            'nama_jenis' => $item['nama_jenis'] ?? 'Agenda',
                            'deskripsi' => $item['deskripsi'] ?? '',
                            'tanggal_mulai' => $item['tanggal_mulai'] ?? '',
                            'tanggal_selesai' => $item['tanggal_selesai'] ?? '',
                            'waktu_mulai' => $item['waktu_mulai'] ?? null,
                            'waktu_selesai' => $item['waktu_selesai'] ?? null,
                            'sepanjang_hari' => (int) ($item['sepanjang_hari'] ?? 0),
                            'lokasi' => $item['lokasi'] ?? '',
                        ];
                    }
                } catch (Throwable $e) {
                    log_message('error', 'Memuat agenda publik gagal: {pesan}', ['pesan' => $e->getMessage()]);
                }
            }
        }

        usort($agendaPublik, static function (array $a, array $b): int {
            return ($a['tanggal_mulai'] . ' ' . ($a['waktu_mulai'] ?? '00:00:00'))
                <=> ($b['tanggal_mulai'] . ' ' . ($b['waktu_mulai'] ?? '00:00:00'));
        });

        return view('atlas/agenda/publik', [
            'judul' => 'Agenda Publik',
            'daftarAgenda' => $agendaPublik,
            'filterTahun' => $tahun,
            'tanggalDari' => $tanggalDari,
            'tanggalSampai' => $tanggalSampai,
            'kesalahanFilter' => $kesalahanFilter,
        ]);
    }

    private function tanggalValid(string $tanggal): bool
    {
        $objek = \DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
        return $objek !== false && $objek->format('Y-m-d') === $tanggal;
    }
}
