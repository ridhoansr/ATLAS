<?php

namespace App\Libraries;

use DateTimeImmutable;
use RuntimeException;

/**
 * Menyediakan data ringkasan dashboard OFFICE tanpa mengubah data modul.
 */
class LayananDashboardOffice
{
    private $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    public function ringkasan(int $workspaceId, int $tahun): array
    {
        if ($workspaceId < 1 || $tahun < 2000 || $tahun > 2200) {
            throw new RuntimeException('Workspace atau tahun anggaran tidak valid.');
        }

        return [
            'agenda' => $this->ringkasanAgenda($workspaceId),
            'anggaran' => $this->ringkasanAnggaran($workspaceId, $tahun),
            'saldo' => $this->ringkasanSaldo($workspaceId, $tahun),
            'tahun_anggaran' => $tahun,
        ];
    }

    private function ringkasanAgenda(int $workspaceId): array
    {
        $hariIni = date('Y-m-d');
        $tanggalKerja = [];
        $tanggal = new DateTimeImmutable($hariIni);
        $batas = $tanggal->modify('+20 days')->format('Y-m-d');
        $libur = (new LayananHariLibur())->kalender($hariIni, $batas);
        $tanggalLibur = array_fill_keys(array_column($libur, 'tanggal_libur'), true);

        while (count($tanggalKerja) < 5) {
            $tanggal = $tanggal->modify('+1 day');
            $hari = (int) $tanggal->format('N');
            $kunci = $tanggal->format('Y-m-d');
            if ($hari <= 5 && !isset($tanggalLibur[$kunci])) {
                $tanggalKerja[] = $kunci;
            }
        }

        $agendaHariIni = (new LayananAgenda())->kejadianKalender($workspaceId, $hariIni, $hariIni);
        $agendaMendatang = (new LayananAgenda())->kejadianKalender(
            $workspaceId, $tanggalKerja[0], $tanggalKerja[4]
        );
        $agendaHariIni = array_values(array_filter($agendaHariIni, static fn($a) =>
            strtoupper((string) ($a['status_agenda'] ?? '')) !== 'SELESAI'));
        $tanggalKerjaIndex = array_fill_keys($tanggalKerja, true);
        $agendaMendatang = array_values(array_filter($agendaMendatang, static fn($a) =>
            isset($tanggalKerjaIndex[$a['tanggal_mulai']])
            && strtoupper((string) ($a['status_agenda'] ?? '')) !== 'SELESAI'));

        $selesai = $this->db->table('agenda')
            ->where('workspace_id', $workspaceId)
            ->where('status_agenda', 'SELESAI')
            ->where('dihapus_pada', null)
            ->countAllResults();

        $selesaiTahun = $this->db->table('agenda')
            ->where('workspace_id', $workspaceId)
            ->where('status_agenda', 'SELESAI')
            ->where('dihapus_pada', null)
            ->where('tanggal_mulai >=', date('Y') . '-01-01')
            ->where('tanggal_mulai <=', date('Y') . '-12-31')
            ->countAllResults();

        return [
            'hari_ini' => count($agendaHariIni),
            'mendatang' => count($agendaMendatang),
            'selesai' => (int) $selesai,
            'total' => count($agendaHariIni) + count($agendaMendatang) + (int) $selesaiTahun,
            'agenda_hari_ini' => $agendaHariIni,
            'agenda_mendatang' => $agendaMendatang,
            'tanggal_kerja' => $tanggalKerja,
        ];
    }

    public function daftarAgenda(int $workspaceId, string $jenis): array
    {
        $ringkasan = $this->ringkasanAgenda($workspaceId);
        return match ($jenis) {
            'hari-ini' => $ringkasan['agenda_hari_ini'],
            'mendatang' => $ringkasan['agenda_mendatang'],
            'selesai' => $this->db->table('agenda a')
                ->select('a.id, a.judul_agenda, a.tanggal_mulai, a.tanggal_selesai, a.waktu_mulai, a.waktu_selesai, a.status_agenda, j.nama_jenis')
                ->join('jenis_agenda j', 'j.id = a.jenis_agenda_id', 'left')
                ->where('a.workspace_id', $workspaceId)
                ->where('a.status_agenda', 'SELESAI')
                ->where('a.dihapus_pada', null)
                ->orderBy('a.tanggal_mulai', 'DESC')->limit(100)->get()->getResultArray(),
            default => throw new RuntimeException('Jenis daftar agenda tidak valid.'),
        };
    }

    private function ringkasanAnggaran(int $workspaceId, int $tahun): array
    {
        $dpa = $this->db->table('dpa d')
            ->select('d.id, d.nomor_dpa, d.tahun_anggaran, v.jenis_versi,
                COALESCE(SUM(CASE WHEN r.rekening_induk_id IS NULL THEN r.jumlah_anggaran ELSE 0 END), 0) AS pagu', false)
            ->join('dpa_versi v', "v.id = (SELECT MAX(v2.id) FROM dpa_versi v2 WHERE v2.dpa_id = d.id AND v2.status_versi = 'DISETUJUI')", 'inner', false)
            ->join('dpa_kegiatan k', 'k.dpa_versi_id = v.id', 'left')
            ->join('dpa_subkegiatan s', 's.dpa_kegiatan_id = k.id', 'left')
            ->join('dpa_rekening r', 'r.dpa_subkegiatan_id = s.id', 'left')
            ->where('d.workspace_id', $workspaceId)
            ->where('d.tahun_anggaran', $tahun)
            ->where('d.status_aktif', 1)
            ->where('d.dihapus_pada', null)
            ->groupBy('d.id, d.nomor_dpa, d.tahun_anggaran, v.jenis_versi')
            ->orderBy('d.nomor_dpa')->get()->getResultArray();

        $ringkasan = [];
        $totalPagu = 0.0;
        $totalRealisasi = 0.0;
        foreach ($dpa as $item) {
            $barisRealisasi = $this->db->table('realisasi_keuangan t')
                ->select('COALESCE(SUM(t.nominal), 0) AS total', false)
                ->join('dpa_rekening r', 'r.id = t.dpa_rekening_id')
                ->join('dpa_subkegiatan s', 's.id = r.dpa_subkegiatan_id')
                ->join('dpa_kegiatan k', 'k.id = s.dpa_kegiatan_id')
                ->join('dpa_versi v', 'v.id = k.dpa_versi_id')
                ->where('v.dpa_id', (int) $item['id'])
                ->where('t.status_transaksi', 'AKTIF')
                ->get()->getRowArray();
            $realisasi = (float) ($barisRealisasi['total'] ?? 0);
            $pagu = (float) $item['pagu'];
            $jenis = strtoupper((string) $item['jenis_versi']);
            if (!isset($ringkasan[$jenis])) {
                $ringkasan[$jenis] = ['jenis' => $jenis, 'jumlah_dpa' => 0, 'pagu' => 0.0, 'realisasi' => 0.0];
            }
            $ringkasan[$jenis]['jumlah_dpa']++;
            $ringkasan[$jenis]['pagu'] += $pagu;
            $ringkasan[$jenis]['realisasi'] += $realisasi;
            $totalPagu += $pagu;
            $totalRealisasi += $realisasi;
        }

        $urutan = ['MURNI', 'PERGESERAN', 'PERUBAHAN'];
        $hasilJenis = [];
        foreach ($urutan as $jenis) {
            $baris = $ringkasan[$jenis] ?? ['jenis' => $jenis, 'jumlah_dpa' => 0, 'pagu' => 0.0, 'realisasi' => 0.0];
            $baris['sisa'] = $baris['pagu'] - $baris['realisasi'];
            $baris['persentase'] = $baris['pagu'] > 0 ? round(($baris['realisasi'] / $baris['pagu']) * 100, 2) : 0;
            $hasilJenis[] = $baris;
        }

        return [
            'total_pagu' => $totalPagu,
            'total_realisasi' => $totalRealisasi,
            'sisa_pagu' => $totalPagu - $totalRealisasi,
            'persentase' => $totalPagu > 0 ? round(($totalRealisasi / $totalPagu) * 100, 2) : 0,
            'per_dpa' => $hasilJenis,
            'daftar_dpa' => $dpa,
        ];
    }

    private function ringkasanSaldo(int $workspaceId, int $tahun): array
    {
        $periode = $this->db->table('saving_periode')
            ->where('workspace_id', $workspaceId)->where('tahun', $tahun)
            ->get()->getRowArray();
        if (!$periode) return ['kategori' => [], 'gabungan' => 0.0];

        $kategori = $this->db->table('saving_kategori k')
            ->select('k.id, k.nama_kategori, k.saldo_awal,
                COALESCE(SUM(t.masuk - t.keluar), 0) AS mutasi', false)
            ->join('saving_transaksi t', 't.kategori_id = k.id', 'left')
            ->where('k.periode_id', (int) $periode['id'])
            ->where('k.status_aktif', 1)
            ->groupBy('k.id, k.nama_kategori, k.saldo_awal')
            ->orderBy('k.urutan')->orderBy('k.id')->get()->getResultArray();

        $gabungan = 0.0;
        foreach ($kategori as &$item) {
            $item['saldo'] = (float) $item['saldo_awal'] + (float) $item['mutasi'];
            $gabungan += $item['saldo'];
        }
        unset($item);
        return ['kategori' => $kategori, 'gabungan' => $gabungan];
    }
}
