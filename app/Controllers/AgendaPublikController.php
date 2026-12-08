<?php

namespace App\\Controllers;

use App\\Libraries\\LayananAgenda;
use Throwable;

class AgendaPublikController extends BaseController
{
    /**
     * Halaman baca-saja untuk agenda OFFICE yang dapat dilihat publik.
     * Hanya memilih atribut yang telah disetujui untuk dipublikasikan.
     */
    public function index()
    {
        $workspace = db_connect()->table('workspace')
            ->where('kode_workspace', 'OFFICE')
            ->where('status_aktif', 1)
            ->get()->getRowArray();

        $agendaPublik = [];
        if ($workspace) {
            try {
                $tanggalAwal = date('Y-m-d');
                $tanggalAkhir = date('Y-m-d', strtotime('+6 months'));

                $kejadian = (new LayananAgenda())->kejadianKalender(
                    (int) $workspace['id'],
                    $tanggalAwal,
                    $tanggalAkhir
                );

                foreach ($kejadian as $item) {
                    // Agenda yang dibatalkan tidak ditampilkan pada halaman publik.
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

        usort($agendaPublik, static function (array $a, array $b): int {
            return ($a['tanggal_mulai'] . ' ' . ($a['waktu_mulai'] ?? '00:00:00'))
                <=> ($b['tanggal_mulai'] . ' ' . ($b['waktu_mulai'] ?? '00:00:00'));
        });

        return view('atlas/agenda/publik', [
            'judul' => 'Agenda Publik',
            'daftarAgenda' => $agendaPublik,
        ]);
    }
}
