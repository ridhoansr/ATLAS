<?php

namespace App\Libraries;

use App\Models\TugasModel;
use DateTimeImmutable;
use RuntimeException;
use Throwable;

/**
 * Layanan bisnis modul Agenda OFFICE.
 * Seluruh akses data dibatasi pada workspace aktif.
 */
class LayananAgenda
{
    private $db;
    private LayananPengulanganAgenda $pengulangan;

    public function __construct()
    {
        $this->db = db_connect();
        $this->pengulangan = new LayananPengulanganAgenda();
    }

    /**
     * Mengambil kejadian kalender pada rentang tanggal tertentu.
     * Kejadian berulang dibentuk saat diminta, bukan disimpan satu per satu.
     */
    public function kejadianKalender(int $workspaceId, string $dari, string $sampai, array $filter = []): array
    {
        $this->validasiRentang($dari, $sampai);
        $builder = $this->db->table('agenda a')
            ->select('a.*, j.nama_jenis, j.warna')
            ->join('jenis_agenda j', 'j.id = a.jenis_agenda_id', 'left')
            ->where('a.workspace_id', $workspaceId)
            ->where('a.dihapus_pada', null)
            ->where('a.tanggal_mulai <=', $sampai)
            ->groupStart()
                ->where('a.tanggal_akhir_pengulangan', null)
                ->orWhere('a.tanggal_akhir_pengulangan >=', $dari)
            ->groupEnd();

        // Status kejadian dapat berbeda dari status seri; filter status diterapkan setelah pengecualian.
        $filterInduk = $filter;
        unset($filterInduk['status']);
        $this->terapkanFilterAgenda($builder, $filterInduk);
        $agenda = $builder->orderBy('a.tanggal_mulai', 'ASC')->get()->getResultArray();
        $hasil = [];

        foreach ($agenda as $induk) {
            $kejadian = $this->pengulangan->hasilkan($induk, $dari, $sampai);
            if (!$kejadian) {
                continue;
            }

            $asli = array_column($kejadian, 'tanggal_mulai_asli');
            $pengecualian = $this->db->table('kejadian_agenda')
                ->where('agenda_id', (int) $induk['id'])
                ->whereIn('tanggal_mulai_asli', $asli)
                ->get()->getResultArray();

            foreach ($this->pengulangan->terapkanPengecualian($kejadian, $pengecualian) as $item) {
                $item['jenis_agenda_id'] = $induk['jenis_agenda_id'];
                $item['nama_jenis'] = $induk['nama_jenis'] ?? null;
                $item['warna'] = $induk['warna'] ?? null;
                $item['lokasi'] = $induk['lokasi'];
                $item['penanggung_jawab_id'] = $induk['penanggung_jawab_id'];
                $item['agenda_induk_id'] = $induk['agenda_induk_id'];
                $item['deskripsi'] = $induk['deskripsi'];
                $item['catatan_internal'] = $induk['catatan_internal'];
                $hasil[] = $item;
            }
        }

        if (!empty($filter['penanggung_jawab_id'])) {
            $hasil = array_values(array_filter($hasil, static fn($x) =>
                (int) $x['penanggung_jawab_id'] === (int) $filter['penanggung_jawab_id']));
        }

        if (!empty($filter['status'])) {
            $status = strtoupper((string) $filter['status']);
            $hasil = array_values(array_filter($hasil, static fn($x) => $x['status_agenda'] === $status));
        }

        if (!empty($filter['peserta_id'])) {
            $peserta = (int) $filter['peserta_id'];
            $agendaPeserta = $this->db->table('peserta_agenda')
                ->select('agenda_id')->where('pengguna_id', $peserta)->get()->getResultArray();
            $idAgenda = array_map('intval', array_column($agendaPeserta, 'agenda_id'));
            $hasil = array_values(array_filter($hasil, static fn($x) => in_array((int) $x['agenda_id'], $idAgenda, true)));
        }

        usort($hasil, static function (array $a, array $b): int {
            $waktuA = $a['tanggal_mulai'] . ' ' . ($a['waktu_mulai'] ?? '00:00:00');
            $waktuB = $b['tanggal_mulai'] . ' ' . ($b['waktu_mulai'] ?? '00:00:00');
            return $waktuA <=> $waktuB;
        });

        return $hasil;
    }

    /**
     * Daftar agenda induk untuk tampilan daftar dan pagination.
     */
    public function daftar(int $workspaceId, array $filter = [], int $halaman = 1, int $perHalaman = 20): array
    {
        $halaman = max(1, $halaman);
        $perHalaman = min(100, max(5, $perHalaman));
        $builder = $this->db->table('agenda a')
            ->select('a.*, j.nama_jenis, j.warna, p.nama_lengkap AS nama_penanggung_jawab')
            ->join('jenis_agenda j', 'j.id = a.jenis_agenda_id', 'left')
            ->join('pengguna p', 'p.id = a.penanggung_jawab_id', 'left')
            ->where('a.workspace_id', $workspaceId)
            ->where('a.dihapus_pada', null);

        $this->terapkanFilterAgenda($builder, $filter);
        if (!empty($filter['tahun']) && ctype_digit((string) $filter['tahun'])) {
            $tahun = (int) $filter['tahun'];
            $awalTahun = $tahun . '-01-01';
            $akhirTahun = $tahun . '-12-31';
            $builder->groupStart()
                ->groupStart()
                    ->where('a.aturan_pengulangan !=', 'TIDAK')
                    ->where('a.tanggal_mulai <=', $akhirTahun)
                    ->groupStart()
                        ->where('a.tanggal_akhir_pengulangan', null)
                        ->orWhere('a.tanggal_akhir_pengulangan >=', $awalTahun)
                    ->groupEnd()
                ->groupEnd()
                ->orGroupStart()
                    ->where('a.aturan_pengulangan', 'TIDAK')
                    ->where('a.tanggal_mulai <=', $akhirTahun)
                    ->where('a.tanggal_selesai >=', $awalTahun)
                ->groupEnd()
            ->groupEnd();
        }
        if (!empty($filter['tanggal_dari'])) $builder->where('a.tanggal_selesai >=', $filter['tanggal_dari']);
        if (!empty($filter['tanggal_sampai'])) $builder->where('a.tanggal_mulai <=', $filter['tanggal_sampai']);

        $kelompok = strtoupper((string) ($filter['kelompok'] ?? ''));
        $hariIni = date('Y-m-d');
        if ($kelompok === 'SELESAI') {
            $builder->where('a.status_agenda', 'SELESAI');
        } elseif ($kelompok === 'DATANG') {
            $builder->where('a.status_agenda !=', 'SELESAI')
                ->where('a.tanggal_mulai >', $hariIni);
        } elseif ($kelompok === 'BERLANGSUNG') {
            // Agenda yang telah lewat tetap aktif sampai Admin menandainya selesai.
            $builder->where('a.status_agenda !=', 'SELESAI')
                ->where('a.tanggal_mulai <=', $hariIni);
        }

        $total = (clone $builder)->countAllResults();
        $data = $builder->orderBy('a.tanggal_mulai', 'ASC')
            ->orderBy('a.waktu_mulai', 'ASC')
            ->limit($perHalaman, ($halaman - 1) * $perHalaman)
            ->get()->getResultArray();

        return [
            'data' => $data,
            'pagination' => [
                'halaman' => $halaman,
                'per_halaman' => $perHalaman,
                'total_data' => $total,
                'total_halaman' => (int) ceil($total / $perHalaman),
            ],
        ];
    }

    /**
     * Menyimpan agenda baru beserta peserta, pengingat, dan relasi tugas.
     */
    public function simpan(array $data, int $workspaceId, int $penggunaId): int
    {
        $data = $this->normalisasiData($data);
        $this->validasiReferensi($data, $workspaceId);
        $relasi = $this->ambilDataRelasi($data);
        $this->hapusDataRelasi($data);
        $sekarang = date('Y-m-d H:i:s');

        $this->db->transBegin();
        try {
            $data['workspace_id'] = $workspaceId;
            $data['dibuat_oleh'] = $penggunaId;
            $data['diubah_oleh'] = $penggunaId;
            $data['dibuat_pada'] = $sekarang;
            $data['diubah_pada'] = $sekarang;
            if (!$this->db->table('agenda')->insert($data)) {
                throw new RuntimeException('Agenda gagal disimpan.');
            }
            $id = (int) $this->db->insertID();
            if ($id < 1) throw new RuntimeException('ID agenda tidak berhasil dibuat.');

            $this->simpanRelasi($id, $relasi, $penggunaId, $sekarang);
            $this->catatRiwayat($id, 'DIBUAT', null, $data, $penggunaId, $sekarang);

            if ($this->db->transStatus() === false) throw new RuntimeException('Penyimpanan agenda gagal.');
            $this->db->transCommit();
            return (int) $id;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }


    /**
     * Mengambil daftar agenda yang telah diarsipkan pada workspace aktif.
     */
    public function daftarArsip(int $workspaceId): array
    {
        return $this->db->table('agenda a')
            ->select('a.id, a.judul_agenda, a.tanggal_mulai, a.tanggal_selesai, a.dihapus_pada, j.nama_jenis, p.nama_lengkap AS nama_penanggung_jawab')
            ->join('jenis_agenda j', 'j.id = a.jenis_agenda_id', 'left')
            ->join('pengguna p', 'p.id = a.penanggung_jawab_id', 'left')
            ->where('a.workspace_id', $workspaceId)
            ->where('a.dihapus_pada IS NOT NULL', null, false)
            ->orderBy('a.dihapus_pada', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Memulihkan agenda yang diarsipkan tanpa mengubah kejadian dan riwayatnya.
     */
    public function pulihkan(int $agendaId, int $workspaceId, int $penggunaId): void
    {
        $agenda = $this->db->table('agenda')
            ->where('id', $agendaId)
            ->where('workspace_id', $workspaceId)
            ->where('dihapus_pada IS NOT NULL', null, false)
            ->get()->getRowArray();

        if (!$agenda) {
            throw new RuntimeException('Agenda arsip tidak ditemukan atau sudah dipulihkan.');
        }

        $sekarang = date('Y-m-d H:i:s');
        $this->db->transBegin();
        try {
            $this->db->table('agenda')->where('id', $agendaId)
                ->where('workspace_id', $workspaceId)
                ->update([
                    'dihapus_pada' => null,
                    'diubah_oleh' => $penggunaId,
                    'diubah_pada' => $sekarang,
                ]);

            $this->catatRiwayat($agendaId, 'AGENDA_DIPULIHKAN', $agenda, [
                'dihapus_pada' => null,
            ], $penggunaId, $sekarang);

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Agenda gagal dipulihkan.');
            }
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Menandai seluruh agenda/seri sebagai selesai tanpa mengarsipkan atau menghapusnya.
     */
    public function tandaiSelesai(int $agendaId, int $workspaceId, int $penggunaId): void
    {
        $lama = $this->ambilAgenda($agendaId, $workspaceId);
        if (($lama['status_agenda'] ?? '') === 'SELESAI') {
            throw new RuntimeException('Agenda sudah ditandai selesai.');
        }

        $sekarang = date('Y-m-d H:i:s');
        $this->db->transBegin();
        try {
            $this->db->table('agenda')->where('id', $agendaId)
                ->where('workspace_id', $workspaceId)
                ->update([
                    'status_agenda' => 'SELESAI',
                    'diubah_oleh' => $penggunaId,
                    'diubah_pada' => $sekarang,
                ]);
            $this->catatRiwayat($agendaId, 'AGENDA_DITANDAI_SELESAI', $lama, [
                'status_agenda' => 'SELESAI',
            ], $penggunaId, $sekarang);

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Agenda gagal ditandai selesai.');
            }
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Mengambil detail agenda beserta relasi dan riwayatnya.
     */
    public function detail(int $agendaId, int $workspaceId): array
    {
        $agenda = $this->ambilAgenda($agendaId, $workspaceId);
        $agenda['jenis'] = $this->db->table('jenis_agenda')
            ->where('id', $agenda['jenis_agenda_id'])->get()->getRowArray();
        $agenda['nama_jenis'] = $agenda['jenis']['nama_jenis'] ?? null;
        $agenda['peserta'] = $this->db->table('peserta_agenda pa')
            ->select('pa.pengguna_id, p.nama_lengkap, pa.peran_peserta')
            ->join('pengguna p', 'p.id = pa.pengguna_id')
            ->where('pa.agenda_id', $agendaId)->orderBy('p.nama_lengkap')->get()->getResultArray();
        $agenda['pengingat'] = $this->db->table('pengingat_agenda')
            ->select('menit_sebelum, penerima, status_aktif')
            ->where('agenda_id', $agendaId)->where('status_aktif', 1)
            ->orderBy('menit_sebelum', 'DESC')->get()->getResultArray();
        $agenda['tugas'] = $this->db->table('relasi_agenda_tugas rt')
            ->select('t.id, t.judul_tugas')
            ->join('tugas t', 't.id = rt.tugas_id')
            ->where('rt.agenda_id', $agendaId)->where('t.workspace_id', $workspaceId)
            ->where('t.dihapus_pada', null)->get()->getResultArray();
        $agenda['riwayat'] = $this->db->table('riwayat_agenda r')
            ->select('r.*, p.nama_lengkap, ka.tanggal_mulai_asli')
            ->join('pengguna p', 'p.id = r.dilakukan_oleh', 'left')
            ->join('kejadian_agenda ka', 'ka.id = r.kejadian_agenda_id', 'left')
            ->where('r.agenda_id', $agendaId)
            ->orderBy('r.dibuat_pada', 'DESC')->limit(50)->get()->getResultArray();

        return $agenda;
    }

    /**
     * Data pilihan formulir dibatasi pada workspace aktif.
     */
    public function dataFormulir(int $workspaceId): array
    {
        return [
            'jenis' => $this->db->table('jenis_agenda')
                ->where('workspace_id', $workspaceId)->where('status_aktif', 1)
                ->orderBy('nama_jenis')->get()->getResultArray(),
            'pengguna' => $this->db->table('pengguna p')
                ->select('p.id, p.nama_lengkap, p.email')
                ->join('pengguna_workspace pw', 'pw.pengguna_id = p.id')
                ->where('pw.workspace_id', $workspaceId)->where('p.status_aktif', 1)
                ->orderBy('p.nama_lengkap')->get()->getResultArray(),
            'tugas' => $this->db->table('tugas')
                ->select('id, judul_tugas')->where('workspace_id', $workspaceId)
                ->where('dihapus_pada', null)->orderBy('judul_tugas')->get()->getResultArray(),
        ];
    }

    /**
     * Mengubah seluruh rangkaian, termasuk kejadian mendatang.
     * Riwayat perubahan tetap dicatat sebelum data induk diperbarui.
     */
    public function ubahSeluruhRangkaian(
        int $agendaId,
        array $perubahan,
        int $workspaceId,
        int $penggunaId
    ): void {
        $lama = $this->ambilAgenda($agendaId, $workspaceId);
        $baru = $this->normalisasiData(array_merge($lama, $perubahan));
        $this->validasiReferensi($baru, $workspaceId);
        $relasi = $this->ambilDataRelasi($baru);
        $this->hapusDataRelasi($baru);
        unset($baru['id'], $baru['workspace_id'], $baru['agenda_induk_id'],
            $baru['dibuat_oleh'], $baru['dibuat_pada'], $baru['dihapus_pada']);
        $sekarang = date('Y-m-d H:i:s');

        $this->db->transBegin();
        try {
            $baru['diubah_oleh'] = $penggunaId;
            $baru['diubah_pada'] = $sekarang;
            $this->db->table('agenda')->where('id', $agendaId)
                ->where('workspace_id', $workspaceId)->update($baru);

            $this->db->table('peserta_agenda')->where('agenda_id', $agendaId)->delete();
            $this->db->table('pengingat_agenda')->where('agenda_id', $agendaId)->delete();
            $this->db->table('relasi_agenda_tugas')->where('agenda_id', $agendaId)->delete();
            $this->simpanRelasi($agendaId, $relasi, $penggunaId, $sekarang);

            $this->catatRiwayat($agendaId, 'SELURUH_RANGKAIAN_DIUBAH', $lama, [
                'agenda' => $baru, 'relasi' => $relasi,
            ], $penggunaId, $sekarang);
            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Perubahan seluruh rangkaian gagal disimpan.');
            }
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Mengarsipkan seluruh seri tanpa menghapus kejadian maupun riwayat.
     */
    public function hapusSeluruhRangkaian(int $agendaId, int $workspaceId, int $penggunaId): void
    {
        $lama = $this->ambilAgenda($agendaId, $workspaceId);
        $sekarang = date('Y-m-d H:i:s');
        $this->db->transBegin();
        try {
            $this->db->table('agenda')->where('id', $agendaId)
                ->where('workspace_id', $workspaceId)
                ->update(['dihapus_pada' => $sekarang, 'diubah_oleh' => $penggunaId, 'diubah_pada' => $sekarang]);
            $this->catatRiwayat($agendaId, 'SELURUH_RANGKAIAN_DIARSIPKAN', $lama, [
                'dihapus_pada' => $sekarang,
            ], $penggunaId, $sekarang);
            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Agenda gagal diarsipkan.');
            }
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Mengubah satu kejadian. Aturan seri induk tidak ikut berubah.
     */
    public function ubahSatuKejadian(
        int $agendaId,
        string $tanggalAsli,
        array $perubahan,
        int $workspaceId,
        int $penggunaId
    ): void {
        $agenda = $this->ambilAgenda($agendaId, $workspaceId);
        $this->validasiTanggal($tanggalAsli);
        $kejadian = $this->pengulangan->hasilkan($agenda, $tanggalAsli, $tanggalAsli);
        if (!$kejadian) throw new RuntimeException('Kejadian tidak ditemukan pada rangkaian agenda.');

        $izinKolom = ['tanggal_mulai', 'tanggal_selesai', 'waktu_mulai', 'waktu_selesai', 'status_kejadian'];
        $data = [];
        foreach ($izinKolom as $kolom) {
            if (array_key_exists($kolom, $perubahan)) $data[$kolom] = $perubahan[$kolom] ?: null;
        }
        if (isset($data['status_kejadian'])) {
            $data['status_kejadian'] = strtoupper((string) $data['status_kejadian']);
            $this->validasiStatus($data['status_kejadian']);
        }
        if (isset($data['tanggal_mulai'], $data['tanggal_selesai'])
            && $data['tanggal_selesai'] < $data['tanggal_mulai']) {
            throw new RuntimeException('Tanggal selesai tidak boleh sebelum tanggal mulai.');
        }

        $lama = $this->db->table('kejadian_agenda')->where('agenda_id', $agendaId)
            ->where('tanggal_mulai_asli', $tanggalAsli)->get()->getRowArray();

        $this->db->transBegin();
        try {
            $baris = [
                'agenda_id' => $agendaId,
                'tanggal_mulai_asli' => $tanggalAsli,
                'tanggal_mulai' => array_key_exists('tanggal_mulai', $data)
                    ? $data['tanggal_mulai'] : ($lama['tanggal_mulai'] ?? $tanggalAsli),
                'tanggal_selesai' => array_key_exists('tanggal_selesai', $data)
                    ? $data['tanggal_selesai'] : ($lama['tanggal_selesai'] ?? $kejadian[0]['tanggal_selesai']),
                'waktu_mulai' => array_key_exists('waktu_mulai', $data)
                    ? $data['waktu_mulai'] : ($lama['waktu_mulai'] ?? $agenda['waktu_mulai']),
                'waktu_selesai' => array_key_exists('waktu_selesai', $data)
                    ? $data['waktu_selesai'] : ($lama['waktu_selesai'] ?? $agenda['waktu_selesai']),
                'status_kejadian' => array_key_exists('status_kejadian', $data)
                    ? $data['status_kejadian'] : ($lama['status_kejadian'] ?? null),
                'dibatalkan' => (int) ($perubahan['dibatalkan'] ?? ($lama['dibatalkan'] ?? 0)),
                'alasan_perubahan' => trim((string) ($perubahan['alasan_perubahan'] ?? '')) ?: null,
                'diubah_oleh' => $penggunaId,
                'diubah_pada' => date('Y-m-d H:i:s'),
            ];
            if ($lama) {
                $this->db->table('kejadian_agenda')->where('id', $lama['id'])->update($baris);
                $idKejadian = (int) $lama['id'];
            } else {
                $baris['dibuat_pada'] = date('Y-m-d H:i:s');
                $this->db->table('kejadian_agenda')->insert($baris);
                $idKejadian = (int) $this->db->insertID();
            }
            $this->catatRiwayat(
                $agendaId, 'KEJADIAN_DIUBAH', $lama, $baris, $penggunaId,
                date('Y-m-d H:i:s'), $idKejadian
            );
            if ($this->db->transStatus() === false) throw new RuntimeException('Perubahan kejadian gagal disimpan.');
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Memisahkan rangkaian mulai tanggal efektif.
     * Seri lama ditutup sehari sebelum tanggal efektif; sejarah sebelumnya
     * tidak ditulis ulang. Pengecualian mulai tanggal efektif dipindahkan.
     */
    public function ubahKejadianDanBerikutnya(
        int $agendaId,
        string $tanggalEfektif,
        array $perubahan,
        int $workspaceId,
        int $penggunaId
    ): int {
        $lama = $this->ambilAgenda($agendaId, $workspaceId);
        $this->validasiTanggal($tanggalEfektif);

        if ($tanggalEfektif <= $lama['tanggal_mulai']) {
            throw new RuntimeException('Tanggal efektif harus setelah awal rangkaian. Gunakan perubahan seluruh rangkaian untuk mengubah dari awal.');
        }

        $kejadian = $this->pengulangan->hasilkan($lama, $tanggalEfektif, $tanggalEfektif);
        if (!$kejadian) throw new RuntimeException('Tanggal efektif bukan tanggal kejadian pada rangkaian ini.');

        $baru = array_merge($lama, $perubahan);
        // Relasi seri diteruskan kecuali pengguna secara eksplisit menggantinya.
        if (!array_key_exists('peserta', $perubahan)) {
            $baru['peserta'] = array_column(
                $this->db->table('peserta_agenda')->select('pengguna_id')->where('agenda_id', $agendaId)->get()->getResultArray(),
                'pengguna_id'
            );
        }
        if (!array_key_exists('pengingat', $perubahan)) {
            $baru['pengingat'] = array_column(
                $this->db->table('pengingat_agenda')->select('menit_sebelum')
                    ->where('agenda_id', $agendaId)->where('status_aktif', 1)->get()->getResultArray(),
                'menit_sebelum'
            );
        }
        if (!array_key_exists('tugas', $perubahan)) {
            $baru['tugas'] = array_column(
                $this->db->table('relasi_agenda_tugas')->select('tugas_id')->where('agenda_id', $agendaId)->get()->getResultArray(),
                'tugas_id'
            );
        }
        unset($baru['id'], $baru['agenda_induk_id'], $baru['workspace_id'], $baru['dihapus_pada']);
        $durasiHari = (int) (new DateTimeImmutable($kejadian[0]['tanggal_mulai']))
            ->diff(new DateTimeImmutable($kejadian[0]['tanggal_selesai']))->format('%a');
        if (!array_key_exists('tanggal_mulai', $perubahan)) {
            $baru['tanggal_mulai'] = $tanggalEfektif;
        }
        if (!array_key_exists('tanggal_selesai', $perubahan)) {
            $baru['tanggal_selesai'] = (new DateTimeImmutable($tanggalEfektif))
                ->modify('+' . $durasiHari . ' day')->format('Y-m-d');
        }
        if (!empty($lama['jumlah_pengulangan'])) {
            $sisa = (int) $lama['jumlah_pengulangan'] - ((int) $kejadian[0]['nomor_kejadian'] - 1);
            $baru['jumlah_pengulangan'] = max(1, $sisa);
        }
        $baru = $this->normalisasiData($baru);
        $this->validasiReferensi($baru, $workspaceId);
        $relasiBaru = $this->ambilDataRelasi($baru);
        $this->hapusDataRelasi($baru);

        $tanggalPenutup = (new DateTimeImmutable($tanggalEfektif))->modify('-1 day')->format('Y-m-d');
        $sekarang = date('Y-m-d H:i:s');

        $this->db->transBegin();
        try {
            $snapshotLama = $lama;
            $this->db->table('agenda')->where('id', $agendaId)->update([
                'tanggal_akhir_pengulangan' => $tanggalPenutup,
                'diubah_oleh' => $penggunaId,
                'diubah_pada' => $sekarang,
            ]);

            $baru['workspace_id'] = $workspaceId;
            $baru['agenda_induk_id'] = $agendaId;
            $baru['dibuat_oleh'] = $penggunaId;
            $baru['diubah_oleh'] = $penggunaId;
            $baru['dibuat_pada'] = $sekarang;
            $baru['diubah_pada'] = $sekarang;
            if (!$this->db->table('agenda')->insert($baru)) {
                throw new RuntimeException('Rangkaian lanjutan gagal dibuat.');
            }
            $idBaru = (int) $this->db->insertID();
            if ($idBaru < 1) throw new RuntimeException('ID rangkaian lanjutan tidak berhasil dibuat.');

            $this->simpanRelasi($idBaru, $relasiBaru, $penggunaId, $sekarang);

            // Pengecualian pada tanggal efektif dan setelahnya mengikuti seri baru.
            $pengecualian = $this->db->table('kejadian_agenda')
                ->where('agenda_id', $agendaId)
                ->where('tanggal_mulai_asli >=', $tanggalEfektif)
                ->get()->getResultArray();
            foreach ($pengecualian as $item) {
                $salinan = $item;
                unset($salinan['id']);
                $salinan['agenda_id'] = (int) $idBaru;
                $this->db->table('kejadian_agenda')->insert($salinan);
                $this->db->table('kejadian_agenda')->where('id', $item['id'])->delete();
            }

            $this->catatRiwayat($agendaId, 'RANGKAIAN_DIPISAH', $snapshotLama, [
                'tanggal_efektif' => $tanggalEfektif,
                'tanggal_akhir_lama' => $tanggalPenutup,
                'agenda_lanjutan_id' => (int) $idBaru,
            ], $penggunaId, $sekarang);
            $this->catatRiwayat($idBaru, 'RANGKAIAN_DILANJUTKAN', null, [
                'agenda_induk_id' => $agendaId,
                'tanggal_efektif' => $tanggalEfektif,
                'perubahan' => $perubahan,
            ], $penggunaId, $sekarang);

            if ($this->db->transStatus() === false) throw new RuntimeException('Pemisahan rangkaian agenda gagal.');
            $this->db->transCommit();
            return $idBaru;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function ubahStatus(int $agendaId, string $tanggalAsli, string $status, int $workspaceId, int $penggunaId): void
    {
        $this->validasiStatus($status);
        $this->ubahSatuKejadian($agendaId, $tanggalAsli, ['status_kejadian' => $status], $workspaceId, $penggunaId);
    }

    private function ambilAgenda(int $id, int $workspaceId): array
    {
        $agenda = $this->db->table('agenda')->where('id', $id)
            ->where('workspace_id', $workspaceId)->where('dihapus_pada', null)
            ->get()->getRowArray();
        if (!$agenda) throw new RuntimeException('Agenda tidak ditemukan pada workspace aktif.');
        return $agenda;
    }

    private function normalisasiData(array $data): array
    {
        $data['judul_agenda'] = trim((string) ($data['judul_agenda'] ?? ''));
        $data['deskripsi'] = trim((string) ($data['deskripsi'] ?? '')) ?: null;
        $data['lokasi'] = trim((string) ($data['lokasi'] ?? '')) ?: null;
        $data['catatan_internal'] = trim((string) ($data['catatan_internal'] ?? '')) ?: null;
        $data['jenis_agenda_id'] = !empty($data['jenis_agenda_id']) ? (int) $data['jenis_agenda_id'] : null;
        $data['penanggung_jawab_id'] = !empty($data['penanggung_jawab_id']) ? (int) $data['penanggung_jawab_id'] : null;
        $data['tanggal_mulai'] = (string) ($data['tanggal_mulai'] ?? '');
        $data['tanggal_selesai'] = (string) ($data['tanggal_selesai'] ?? '');
        $data['waktu_mulai'] = !empty($data['sepanjang_hari']) || empty($data['waktu_mulai']) ? null : $data['waktu_mulai'];
        $data['waktu_selesai'] = !empty($data['sepanjang_hari']) || empty($data['waktu_selesai']) ? null : $data['waktu_selesai'];
        $data['tanggal_akhir_pengulangan'] = !empty($data['tanggal_akhir_pengulangan']) ? $data['tanggal_akhir_pengulangan'] : null;
        $data['jumlah_pengulangan'] = !empty($data['jumlah_pengulangan']) ? (int) $data['jumlah_pengulangan'] : null;
        $data['sepanjang_hari'] = (int) !empty($data['sepanjang_hari']);
        $data['aturan_pengulangan'] = strtoupper((string) ($data['aturan_pengulangan'] ?? 'TIDAK'));
        $data['interval_pengulangan'] = max(1, (int) ($data['interval_pengulangan'] ?? 1));
        $data['hari_pengulangan'] = isset($data['hari_pengulangan']) && is_array($data['hari_pengulangan'])
            ? json_encode(array_values(array_unique(array_map('intval', $data['hari_pengulangan']))))
            : ($data['hari_pengulangan'] ?? null);
        $data['status_agenda'] = strtoupper((string) ($data['status_agenda'] ?? 'TERJADWAL'));
        $data['peserta'] = array_values(array_unique(array_map('intval', (array) ($data['peserta'] ?? []))));
        $data['pengingat'] = array_values(array_unique(array_map('intval', (array) ($data['pengingat'] ?? []))));
        $data['tugas'] = array_values(array_unique(array_map('intval', (array) ($data['tugas'] ?? []))));

        $this->validasiTanggal($data['tanggal_mulai']);
        $this->validasiTanggal($data['tanggal_selesai']);
        if ($data['tanggal_selesai'] < $data['tanggal_mulai']) {
            throw new RuntimeException('Tanggal selesai tidak boleh sebelum tanggal mulai.');
        }
        if ($data['judul_agenda'] === '' || mb_strlen($data['judul_agenda']) > 200) {
            throw new RuntimeException('Judul agenda wajib diisi maksimal 200 karakter.');
        }
        $this->validasiStatus($data['status_agenda']);
        if (!in_array($data['aturan_pengulangan'], ['TIDAK', 'HARIAN', 'MINGGUAN', 'BULANAN', 'TAHUNAN'], true)) {
            throw new RuntimeException('Aturan pengulangan tidak valid.');
        }
        if ($data['aturan_pengulangan'] === 'TIDAK') {
            $data['tanggal_akhir_pengulangan'] = null;
            $data['jumlah_pengulangan'] = null;
            $data['hari_pengulangan'] = null;
        }
        return $data;
    }

    private function validasiReferensi(array $data, int $workspaceId): void
    {
        if (!empty($data['jenis_agenda_id'])) {
            $ada = $this->db->table('jenis_agenda')->where('id', $data['jenis_agenda_id'])
                ->where('workspace_id', $workspaceId)->where('status_aktif', 1)->countAllResults();
            if (!$ada) throw new RuntimeException('Jenis agenda tidak aktif atau bukan milik workspace ini.');
        }
        $pengguna = array_filter(array_merge(
            [$data['penanggung_jawab_id'] ?? null],
            $data['peserta'] ?? []
        ));
        foreach (array_unique(array_map('intval', $pengguna)) as $id) {
            $ada = $this->db->table('pengguna_workspace')->where('pengguna_id', $id)
                ->where('workspace_id', $workspaceId)->countAllResults();
            if (!$ada) throw new RuntimeException('Penanggung jawab atau peserta bukan anggota workspace OFFICE.');
        }
        foreach ($data['tugas'] ?? [] as $tugasId) {
            if (!(new TugasModel())->where('id', $tugasId)->where('workspace_id', $workspaceId)
                ->where('dihapus_pada', null)->first()) {
                throw new RuntimeException('Tugas tertaut tidak ditemukan pada workspace OFFICE.');
            }
        }
        foreach ($data['pengingat'] ?? [] as $menit) {
            if ($menit < 0 || $menit > 525600) throw new RuntimeException('Nilai pengingat harus antara 0 hingga 525600 menit.');
        }
    }

    private function ambilDataRelasi(array $data): array
    {
        return [
            'peserta' => $data['peserta'] ?? [],
            'pengingat' => $data['pengingat'] ?? [],
            'tugas' => $data['tugas'] ?? [],
        ];
    }

    private function hapusDataRelasi(array &$data): void
    {
        unset($data['peserta'], $data['pengingat'], $data['tugas']);
    }

    private function simpanRelasi(int $agendaId, array $data, int $penggunaId, string $sekarang): void
    {
        foreach ($data['peserta'] as $pesertaId) {
            $this->db->table('peserta_agenda')->insert([
                'agenda_id' => $agendaId, 'pengguna_id' => $pesertaId,
                'ditambahkan_oleh' => $penggunaId, 'dibuat_pada' => $sekarang,
            ]);
        }
        foreach ($data['pengingat'] as $menit) {
            $this->db->table('pengingat_agenda')->insert([
                'agenda_id' => $agendaId, 'menit_sebelum' => $menit,
                'penerima' => 'PESERTA', 'status_aktif' => 1, 'dibuat_pada' => $sekarang,
            ]);
        }
        foreach ($data['tugas'] as $tugasId) {
            $this->db->table('relasi_agenda_tugas')->insert([
                'agenda_id' => $agendaId, 'tugas_id' => $tugasId, 'dibuat_pada' => $sekarang,
            ]);
        }
    }

    private function salinRelasi(int $asal, int $tujuan, int $penggunaId, string $sekarang): void
    {
        foreach ($this->db->table('peserta_agenda')->where('agenda_id', $asal)->get()->getResultArray() as $item) {
            $this->db->table('peserta_agenda')->insert([
                'agenda_id' => $tujuan, 'pengguna_id' => $item['pengguna_id'],
                'peran_peserta' => $item['peran_peserta'], 'ditambahkan_oleh' => $penggunaId,
                'dibuat_pada' => $sekarang,
            ]);
        }
        foreach ($this->db->table('pengingat_agenda')->where('agenda_id', $asal)->get()->getResultArray() as $item) {
            $this->db->table('pengingat_agenda')->insert([
                'agenda_id' => $tujuan, 'menit_sebelum' => $item['menit_sebelum'],
                'penerima' => $item['penerima'], 'status_aktif' => $item['status_aktif'],
                'dibuat_pada' => $sekarang,
            ]);
        }
        foreach ($this->db->table('relasi_agenda_tugas')->where('agenda_id', $asal)->get()->getResultArray() as $item) {
            $this->db->table('relasi_agenda_tugas')->insert([
                'agenda_id' => $tujuan, 'tugas_id' => $item['tugas_id'], 'dibuat_pada' => $sekarang,
            ]);
        }
    }

    private function catatRiwayat(
        int $agendaId,
        string $aksi,
        ?array $lama,
        ?array $baru,
        int $penggunaId,
        ?string $waktu = null,
        ?int $kejadianAgendaId = null
    ): void {
        $this->db->table('riwayat_agenda')->insert([
            'agenda_id' => $agendaId,
            'kejadian_agenda_id' => $kejadianAgendaId,
            'jenis_aktivitas' => $aksi,
            'data_sebelumnya' => $lama ? json_encode($lama, JSON_UNESCAPED_UNICODE) : null,
            'data_baru' => $baru ? json_encode($baru, JSON_UNESCAPED_UNICODE) : null,
            'dilakukan_oleh' => $penggunaId,
            'dibuat_pada' => $waktu ?? date('Y-m-d H:i:s'),
        ]);
    }

    private function terapkanFilterAgenda($builder, array $filter): void
    {
        if (!empty($filter['jenis_agenda_id'])) $builder->where('a.jenis_agenda_id', (int) $filter['jenis_agenda_id']);
        if (!empty($filter['status'])) $builder->where('a.status_agenda', strtoupper($filter['status']));
        if (!empty($filter['kata_kunci'])) {
            $builder->groupStart()
                ->like('a.judul_agenda', $filter['kata_kunci'])
                ->orLike('a.deskripsi', $filter['kata_kunci'])
                ->orLike('a.lokasi', $filter['kata_kunci'])
            ->groupEnd();
        }
        if (!empty($filter['aturan_pengulangan'])) $builder->where('a.aturan_pengulangan', strtoupper($filter['aturan_pengulangan']));
        if (!empty($filter['penanggung_jawab_id'])) {
            $builder->where('a.penanggung_jawab_id', (int) $filter['penanggung_jawab_id']);
        }
        if (!empty($filter['peserta_id'])) {
            $builder->where(
                'a.id IN (SELECT pa.agenda_id FROM peserta_agenda pa WHERE pa.pengguna_id = ' .
                (int) $filter['peserta_id'] . ')',
                null,
                false
            );
        }
    }

    private function validasiStatus(string $status): void
    {
        if (!in_array(strtoupper($status), ['TERJADWAL', 'BERLANGSUNG', 'SELESAI', 'DITUNDA', 'DIBATALKAN'], true)) {
            throw new RuntimeException('Status agenda tidak valid.');
        }
    }

    private function validasiRentang(string $dari, string $sampai): void
    {
        $this->validasiTanggal($dari);
        $this->validasiTanggal($sampai);
        if ($sampai < $dari) throw new RuntimeException('Tanggal akhir tidak boleh sebelum tanggal awal.');
    }

    private function validasiTanggal(string $tanggal): void
    {
        $objek = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
        if (!$objek || $objek->format('Y-m-d') !== $tanggal) {
            throw new RuntimeException('Format tanggal tidak valid. Gunakan YYYY-MM-DD.');
        }
    }
}
