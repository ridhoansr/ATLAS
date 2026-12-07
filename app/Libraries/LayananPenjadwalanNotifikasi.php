<?php

namespace App\Libraries;

use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Menyusun antrean pengingat Agenda dan Tugas.
 * Seluruh waktu operasional menggunakan zona Asia/Jakarta.
 */
class LayananPenjadwalanNotifikasi
{
    private $db;
    private DateTimeZone $zona;

    public function __construct()
    {
        $this->db = db_connect();
        $this->zona = new DateTimeZone('Asia/Jakarta');
    }

    public function susunAntrean(): array
    {
        $sekarang = new DateTimeImmutable('now', $this->zona);
        $agenda = $this->susunPengingatAgenda($sekarang);
        $tugas = $this->susunPengingatTugas($sekarang);

        return [
            'agenda' => $agenda,
            'tugas' => $tugas,
            'total_baru' => $agenda + $tugas,
        ];
    }

    private function susunPengingatAgenda(DateTimeImmutable $sekarang): int
    {
        $awal = $sekarang->format('Y-m-d');
        $akhir = $sekarang->modify('+90 days')->format('Y-m-d');
        $layananAgenda = new LayananAgenda();
        $kejadian = $layananAgenda->kejadianKalender(1, $awal, $akhir);
        // Ambil seluruh agenda aktif lintas workspace; kejadianKalender dibatasi workspace.
        $agendaInduk = $this->db->table('agenda')
            ->where('dihapus_pada', null)
            ->where('tanggal_mulai <=', $akhir)
            ->groupStart()->where('tanggal_akhir_pengulangan', null)
                ->orWhere('tanggal_akhir_pengulangan >=', $awal)->groupEnd()
            ->get()->getResultArray();

        $baru = 0;
        $pengulangan = new LayananPengulanganAgenda();
        foreach ($agendaInduk as $induk) {
            $kejadianAgenda = $pengulangan->hasilkan($induk, $awal, $akhir);
            $tanggalAsli = array_column($kejadianAgenda, 'tanggal_mulai_asli');
            if (!$tanggalAsli) continue;
            $pengecualian = $this->db->table('kejadian_agenda')
                ->where('agenda_id', (int) $induk['id'])
                ->whereIn('tanggal_mulai_asli', $tanggalAsli)
                ->get()->getResultArray();
            $kejadianAgenda = $pengulangan->terapkanPengecualian($kejadianAgenda, $pengecualian);
            $pengingat = $this->db->table('pengingat_agenda')
                ->where('agenda_id', (int) $induk['id'])
                ->where('status_aktif', 1)->get()->getResultArray();
            if (!$pengingat) continue;

            $peserta = $this->db->table('peserta_agenda')
                ->select('pengguna_id')->where('agenda_id', (int) $induk['id'])
                ->get()->getResultArray();
            $penerima = array_map('intval', array_column($peserta, 'pengguna_id'));
            if (!$penerima) continue;

            foreach ($kejadianAgenda as $item) {
                if (($item['status_agenda'] ?? 'TERJADWAL') !== 'TERJADWAL') continue;
                $jamMulai = $item['waktu_mulai'] ?: '00:00:00';
                $waktuMulai = new DateTimeImmutable($item['tanggal_mulai'] . ' ' . $jamMulai, $this->zona);
                foreach ($pengingat as $pengaturan) {
                    $waktuKirim = $waktuMulai->modify('-' . (int) $pengaturan['menit_sebelum'] . ' minutes');
                    if ($waktuKirim <= $sekarang) continue;
                    foreach ($penerima as $penggunaId) {
                        $kode = 'AGENDA:' . $induk['id'] . ':' . $item['tanggal_mulai_asli']
                            . ':' . $pengaturan['menit_sebelum'] . ':' . $penggunaId;
                        $baru += $this->masukkanAntrean(
                            $penggunaId, (int) $induk['workspace_id'], 'AGENDA', (int) $induk['id'],
                            (string) $item['tanggal_mulai_asli'], $kode,
                            'Pengingat agenda',
                            'Agenda "' . $induk['judul_agenda'] . '" akan dimulai pada '
                                . $waktuMulai->format('d-m-Y H:i') . ' WIB.',
                            site_url('office/agenda'), $waktuKirim
                        );
                    }
                }
            }
        }

        return $baru;
    }

    private function susunPengingatTugas(DateTimeImmutable $sekarang): int
    {
        $batas = $sekarang->modify('+2 days')->format('Y-m-d');
        $tugas = $this->db->table('tugas')
            ->where('dihapus_pada', null)
            ->where('tenggat_waktu IS NOT NULL', null, false)
            ->where('tenggat_waktu >=', $sekarang->format('Y-m-d'))
            ->where('tenggat_waktu <=', $batas)
            ->get()->getResultArray();

        $baru = 0;
        $zona = $this->zona;
        foreach ($tugas as $item) {
            $ringkasan = (new LayananHierarkiTugas())->ringkasan((int) $item['id'], (int) $item['workspace_id']);
            if (($ringkasan['status'] ?? '') === 'SELESAI') continue;

            $waktuTenggat = new DateTimeImmutable($item['tenggat_waktu'] . ' 23:59:00', $zona);
            $jadwal = [
                '1d' => $waktuTenggat->modify('-1 day'),
                '1h' => $waktuTenggat->modify('-1 hour'),
                'due' => $waktuTenggat,
            ];
            $penerima = (new LayananNotifikasi())->penerimaTugas(
                (int) $item['workspace_id'], (int) $item['dibuat_oleh']
            );

            foreach ($jadwal as $kodeWaktu => $waktuKirim) {
                if ($waktuKirim <= $sekarang) continue;
                foreach ($penerima as $penggunaId) {
                    $kode = 'TUGAS:' . $item['id'] . ':TENGGAT:' . $kodeWaktu . ':' . $penggunaId;
                    $baru += $this->masukkanAntrean(
                        $penggunaId, (int) $item['workspace_id'], 'TUGAS', (int) $item['id'],
                        $item['tenggat_waktu'], $kode,
                        'Pengingat tenggat tugas',
                        'Tugas "' . $item['judul_tugas'] . '" memiliki tenggat '
                            . $waktuTenggat->format('d-m-Y H:i') . ' WIB.',
                        site_url('office/tugas'), $waktuKirim
                    );
                }
            }
        }

        return $baru;
    }

    private function masukkanAntrean(
        int $penggunaId,
        int $workspaceId,
        string $modul,
        int $sumberId,
        ?string $identitasKejadian,
        string $kodeUnik,
        string $judul,
        string $pesan,
        string $url,
        DateTimeImmutable $jadwal
    ): int {
        $ada = $this->db->table('antrean_notifikasi')
            ->where('kode_unik', $kodeUnik)->countAllResults();
        if ($ada > 0) return 0;

        $berhasil = $this->db->table('antrean_notifikasi')->insert([
            'pengguna_id' => $penggunaId,
            'workspace_id' => $workspaceId,
            'sumber_modul' => $modul,
            'sumber_id' => $sumberId,
            'identitas_kejadian' => $identitasKejadian,
            'kode_unik' => $kodeUnik,
            'judul' => $judul,
            'pesan' => $pesan,
            'url_tujuan' => $url,
            'jadwal_kirim' => $jadwal->format('Y-m-d H:i:s'),
            'status_antrean' => 'MENUNGGU',
            'jumlah_percobaan' => 0,
            'dibuat_pada' => (new DateTimeImmutable('now', $this->zona))->format('Y-m-d H:i:s'),
        ]);

        return $berhasil ? 1 : 0;
    }
}
