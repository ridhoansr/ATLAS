<?php

namespace App\Libraries;

use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Menyusun antrean pengingat Agenda dan Tugas.
 * Seluruh waktu operasional menggunakan zona Asia/Makassar.
 */
class LayananPenjadwalanNotifikasi
{
    private $db;
    private DateTimeZone $zona;

    public function __construct()
    {
        $this->db = db_connect();
        $this->zona = new DateTimeZone('Asia/Makassar');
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
        // Ambil seluruh agenda aktif lintas workspace, lalu bentuk kejadian tiap seri.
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
                                . $waktuMulai->format('d-m-Y H:i') . ' WITA.',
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
        // H-1 dihitung sebagai satu hari kalender sebelum tanggal tenggat.
        // Jendela dua hari memastikan antrean H-1 dapat disiapkan sebelum waktunya.
        $batas = $sekarang->modify('+2 days')->format('Y-m-d');
        $awal = $sekarang->format('Y-m-d');
        $baru = 0;
        $layananNotifikasi = new LayananNotifikasi();

        // Ambil tugas induk aktif, termasuk yang tidak memiliki tenggat,
        // karena item/sub-item di dalamnya dapat memiliki tenggat sendiri.
        $tugas = $this->db->table('tugas')
            ->where('dihapus_pada', null)
            ->get()->getResultArray();

        foreach ($tugas as $tugasInduk) {
            $ringkasan = (new LayananHierarkiTugas())->ringkasan(
                (int) $tugasInduk['id'],
                (int) $tugasInduk['workspace_id']
            );
            $penerima = $layananNotifikasi->penerimaTugas(
                (int) $tugasInduk['workspace_id'],
                (int) $tugasInduk['dibuat_oleh']
            );

            // Tugas utama: satu pengingat H-1 jika belum selesai/dibatalkan.
            if (
                !empty($tugasInduk['tenggat_waktu'])
                && $tugasInduk['tenggat_waktu'] >= $awal
                && $tugasInduk['tenggat_waktu'] <= $batas
                && !in_array(($ringkasan['status'] ?? ''), ['SELESAI', 'DIBATALKAN'], true)
            ) {
                $baru += $this->susunSatuPengingatTenggat(
                    $tugasInduk, (int) $tugasInduk['id'], 'TUGAS',
                    (string) $tugasInduk['judul_tugas'], $penerima, $sekarang
                );
            }

            // Item dan seluruh sub-item menggunakan penerima yang sama:
            // pembuat tugas serta seluruh Admin OFFICE pada workspace tersebut.
            $items = $this->db->table('item_tugas')
                ->where('tugas_id', (int) $tugasInduk['id'])
                ->where('dihapus_pada', null)
                ->where('tenggat_waktu IS NOT NULL', null, false)
                ->where('tenggat_waktu >=', $awal)
                ->where('tenggat_waktu <=', $batas)
                ->get()->getResultArray();

            foreach ($items as $item) {
                if (in_array($item['status'], ['SELESAI', 'DIBATALKAN'], true)) {
                    continue;
                }

                // Item induk dianggap selesai jika seluruh daun aktif di bawahnya selesai.
                $anakAktif = $this->db->table('item_tugas')
                    ->where('parent_id', (int) $item['id'])
                    ->where('dihapus_pada', null)
                    ->get()->getResultArray();
                if ($anakAktif) {
                    $daunBelumSelesai = $this->adaDaunBelumSelesai((int) $item['id']);
                    if (!$daunBelumSelesai) {
                        continue;
                    }
                }

                $baru += $this->susunSatuPengingatTenggat(
                    $tugasInduk,
                    (int) $item['id'],
                    'ITEM_TUGAS',
                    (string) $item['nama_item'],
                    $penerima,
                    $sekarang,
                    (string) $item['tenggat_waktu']
                );
            }
        }

        return $baru;
    }

    /**
     * Menyusun tepat satu pengingat H-1 untuk satu entitas bertenggat.
     */
    private function susunSatuPengingatTenggat(
        array $tugasInduk,
        int $sumberId,
        string $jenisSumber,
        string $judulSumber,
        array $penerima,
        DateTimeImmutable $sekarang,
        ?string $tanggalTenggat = null
    ): int {
        $tanggalTenggat = $tanggalTenggat ?: (string) $tugasInduk['tenggat_waktu'];
        if ($tanggalTenggat === '') return 0;

        $waktuTenggat = new DateTimeImmutable($tanggalTenggat . ' 23:59:00', $this->zona);
        $waktuKirim = $waktuTenggat->modify('-1 day');
        if ($waktuKirim <= $sekarang) return 0;

        $baru = 0;
        foreach ($penerima as $penggunaId) {
            $kode = 'TUGAS:' . $jenisSumber . ':' . $sumberId
                . ':TENGGAT:H1:' . $tanggalTenggat . ':' . $penggunaId;
            $baru += $this->masukkanAntrean(
                (int) $penggunaId,
                (int) $tugasInduk['workspace_id'],
                'TUGAS',
                $sumberId,
                $tanggalTenggat,
                $kode,
                'Pengingat tenggat tugas',
                ($jenisSumber === 'TUGAS' ? 'Tugas "' : 'Item tugas "') . $judulSumber
                    . '" memiliki tenggat besok, ' . $waktuTenggat->format('d-m-Y') . '.',
                site_url('office/tugas'),
                $waktuKirim
            );
        }

        return $baru;
    }

    /**
     * Memeriksa apakah suatu item induk masih memiliki daun yang belum selesai.
     */
    private function adaDaunBelumSelesai(int $itemId): bool
    {
        $anak = $this->db->table('item_tugas')
            ->where('parent_id', $itemId)
            ->where('dihapus_pada', null)
            ->get()->getResultArray();

        if (!$anak) {
            $item = $this->db->table('item_tugas')->where('id', $itemId)->get()->getRowArray();
            return $item && !in_array($item['status'], ['SELESAI', 'DIBATALKAN'], true);
        }

        foreach ($anak as $baris) {
            if ($this->adaDaunBelumSelesai((int) $baris['id'])) return true;
        }
        return false;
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
