<?php

use App\Libraries\LayananPengulanganAgenda;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class LayananPengulanganAgendaTest extends CIUnitTestCase
{
    public function testPengulanganBulananMelewatiTanggalYangTidakAda(): void
    {
        $layanan = new LayananPengulanganAgenda();
        $hasil = $layanan->hasilkan([
            'id' => 1,
            'judul_agenda' => 'Agenda bulanan',
            'tanggal_mulai' => '2026-01-31',
            'tanggal_selesai' => '2026-01-31',
            'aturan_pengulangan' => 'BULANAN',
            'interval_pengulangan' => 1,
        ], '2026-01-01', '2026-04-30');

        $tanggal = array_column($hasil, 'tanggal_mulai');
        $this->assertSame(['2026-01-31', '2026-03-31'], $tanggal);
    }

    public function testPengulanganTahunanTanggalKabisat(): void
    {
        $layanan = new LayananPengulanganAgenda();
        $hasil = $layanan->hasilkan([
            'tanggal_mulai' => '2024-02-29',
            'tanggal_selesai' => '2024-02-29',
            'aturan_pengulangan' => 'TAHUNAN',
            'interval_pengulangan' => 1,
        ], '2024-01-01', '2028-12-31');

        $this->assertSame(
            ['2024-02-29', '2028-02-29'],
            array_column($hasil, 'tanggal_mulai')
        );
    }

    public function testPengulanganMingguanDenganPilihanHari(): void
    {
        $layanan = new LayananPengulanganAgenda();
        $hasil = $layanan->hasilkan([
            'tanggal_mulai' => '2026-12-07',
            'tanggal_selesai' => '2026-12-07',
            'aturan_pengulangan' => 'MINGGUAN',
            'interval_pengulangan' => 1,
            'hari_pengulangan' => '1,3,5',
        ], '2026-12-07', '2026-12-13');

        $this->assertSame(
            ['2026-12-07', '2026-12-09', '2026-12-11'],
            array_column($hasil, 'tanggal_mulai')
        );
    }

    public function testJumlahPengulanganDihitungSejakAwalSeri(): void
    {
        $layanan = new LayananPengulanganAgenda();
        $hasil = $layanan->hasilkan([
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-01',
            'aturan_pengulangan' => 'HARIAN',
            'interval_pengulangan' => 1,
            'jumlah_pengulangan' => 5,
        ], '2026-12-04', '2026-12-20');

        $this->assertSame(['2026-12-04', '2026-12-05'], array_column($hasil, 'tanggal_mulai'));
    }

    public function testPengecualianTidakMengubahTanggalAsliSeri(): void
    {
        $layanan = new LayananPengulanganAgenda();
        $kejadian = [[
            'tanggal_mulai_asli' => '2026-12-07',
            'tanggal_mulai' => '2026-12-07',
            'tanggal_selesai' => '2026-12-07',
            'status_agenda' => 'TERJADWAL',
        ]];

        $hasil = $layanan->terapkanPengecualian($kejadian, [[
            'tanggal_mulai_asli' => '2026-12-07',
            'tanggal_mulai' => '2026-12-08',
            'status_kejadian' => 'DITUNDA',
            'dibatalkan' => 0,
        ]]);

        $this->assertSame('2026-12-07', $hasil[0]['tanggal_mulai_asli']);
        $this->assertSame('2026-12-08', $hasil[0]['tanggal_mulai']);
        $this->assertSame('DITUNDA', $hasil[0]['status_agenda']);
    }
}
