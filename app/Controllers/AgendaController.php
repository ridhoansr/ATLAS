<?php

namespace App\Controllers;

use App\Libraries\LayananAgenda;
use App\Libraries\LayananHakAkses;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;
use Throwable;

class AgendaController extends BaseController
{
    private function workspaceId(): int
    {
        return strtoupper((string) session()->get('workspace_kode')) === 'OFFICE'
            ? (int) session()->get('workspace_id') : 0;
    }

    private function json(array $data, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON($data);
    }

    private function boleh(string $aksi): bool
    {
        return $this->bolehKode('agenda.' . $aksi);
    }

    private function bolehKode(string $kode): bool
    {
        return (new LayananHakAkses())->boleh(
            (int) session()->get('pengguna_id'),
            $this->workspaceId(),
            $kode
        );
    }

    private function payload(): array
    {
        // FormData dari Fetch API harus dibaca sebagai POST, bukan dipaksa menjadi JSON.
        $jenisKonten = strtolower((string) $this->request->getHeaderLine('Content-Type'));

        if (str_contains($jenisKonten, 'application/json')) {
            $data = $this->request->getJSON(true);
            if (!is_array($data)) {
                throw new RuntimeException('Format data JSON agenda tidak valid.');
            }
        } else {
            $data = $this->request->getPost() ?? [];
        }

        // Token CSRF dan penanda formulir bukan kolom tabel agenda.
        unset($data[csrf_token()], $data['agenda_id']);
        return $data;
    }


    public function arsip()
    {
        if (!$this->bolehKode('agenda.arsip.lihat')) {
            return redirect()->to(site_url('office/agenda'))->with('pesan_gagal', 'Anda tidak memiliki izin melihat arsip agenda.');
        }

        return view('atlas/agenda/arsip', ['judul' => 'Arsip Agenda']);
    }

    public function dataArsip(): ResponseInterface
    {
        if (!$this->bolehKode('agenda.arsip.lihat')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin melihat arsip agenda.'], 403);
        }

        try {
            $data = (new LayananAgenda())->daftarArsip($this->workspaceId());
            return $this->json(['berhasil' => true, 'data' => $data]);
        } catch (Throwable $e) {
            log_message('error', 'Memuat arsip agenda gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Arsip agenda gagal dimuat.'], 500);
        }
    }

    public function pulihkan(int $id): ResponseInterface
    {
        if (!$this->bolehKode('agenda.arsip.pulihkan')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin memulihkan agenda.'], 403);
        }

        try {
            (new LayananAgenda())->pulihkan(
                $id,
                $this->workspaceId(),
                (int) session()->get('pengguna_id')
            );
            return $this->json(['berhasil' => true, 'pesan' => 'Agenda berhasil dipulihkan.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 404);
        } catch (Throwable $e) {
            log_message('error', 'Memulihkan agenda gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Agenda gagal dipulihkan.'], 500);
        }
    }

    public function index()
    {
        return view('atlas/agenda/index', ['judul' => 'Agenda OFFICE']);
    }

    public function dataKalender(): ResponseInterface
    {
        if (!$this->boleh('lihat')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin melihat agenda.'], 403);

        $dari = (string) $this->request->getGet('dari');
        $sampai = (string) $this->request->getGet('sampai');
        $tahun = (string) $this->request->getGet('tahun');
        if ($tahun !== '' && ctype_digit($tahun) && (int) $tahun >= 1900 && (int) $tahun <= 2200) {
            $awalTahun = $tahun . '-01-01';
            $akhirTahun = $tahun . '-12-31';
            if ($sampai < $awalTahun || $dari > $akhirTahun) {
                return $this->json(['berhasil' => true, 'data' => []]);
            }
            $dari = max($dari, $awalTahun);
            $sampai = min($sampai, $akhirTahun);
        }
        try {
            $data = (new LayananAgenda())->kejadianKalender(
                $this->workspaceId(),
                $dari,
                $sampai,
                [
                    'jenis_agenda_id' => $this->request->getGet('jenis_agenda_id'),
                    'status' => $this->request->getGet('status'),
                    'penanggung_jawab_id' => $this->request->getGet('penanggung_jawab_id'),
                    'peserta_id' => $this->request->getGet('peserta_id'),
                    'aturan_pengulangan' => $this->request->getGet('aturan_pengulangan'),
                    'kata_kunci' => trim((string) $this->request->getGet('q')),
                ]
            );
            return $this->json(['berhasil' => true, 'data' => $data]);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Memuat kalender agenda gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Data kalender gagal dimuat.'], 500);
        }
    }

    public function daftar(): ResponseInterface
    {
        if (!$this->boleh('lihat')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin melihat agenda.'], 403);
        try {
            $data = (new LayananAgenda())->daftar(
                $this->workspaceId(),
                [
                    'jenis_agenda_id' => $this->request->getGet('jenis_agenda_id'),
                    'status' => $this->request->getGet('status'),
                    'aturan_pengulangan' => $this->request->getGet('aturan_pengulangan'),
                    'penanggung_jawab_id' => $this->request->getGet('penanggung_jawab_id'),
                    'peserta_id' => $this->request->getGet('peserta_id'),
                    'kata_kunci' => trim((string) $this->request->getGet('q')),
                    'tanggal_dari' => $this->request->getGet('dari'),
                    'tanggal_sampai' => $this->request->getGet('sampai'),
                    'tahun' => ($this->request->getGet('dari') || $this->request->getGet('sampai')) ? null : ($this->request->getGet('tahun') ?: date('Y')),
                    'kelompok' => $this->request->getGet('kelompok') ?: 'BERLANGSUNG',
                ],
                (int) $this->request->getGet('halaman'),
                (int) ($this->request->getGet('per_halaman') ?: 20)
            );
            return $this->json(['berhasil' => true] + $data);
        } catch (Throwable $e) {
            log_message('error', 'Memuat daftar agenda gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Daftar agenda gagal dimuat.'], 500);
        }
    }

    public function dataFormulir(): ResponseInterface
    {
        if (!$this->boleh('lihat')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin melihat data formulir.'], 403);
        try {
            return $this->json(['berhasil' => true, 'data' => (new LayananAgenda())->dataFormulir($this->workspaceId())]);
        } catch (Throwable $e) {
            log_message('error', 'Memuat pilihan formulir agenda gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Pilihan formulir gagal dimuat.'], 500);
        }
    }

    public function detail(int $id): ResponseInterface
    {
        if (!$this->boleh('lihat')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin melihat agenda.'], 403);
        try {
            return $this->json(['berhasil' => true, 'data' => (new LayananAgenda())->detail($id, $this->workspaceId())]);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 404);
        } catch (Throwable $e) {
            log_message('error', 'Memuat detail agenda gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Detail agenda gagal dimuat.'], 500);
        }
    }

    public function ubahSeluruh(int $id): ResponseInterface
    {
        if (!$this->boleh('ubah')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengubah agenda.'], 403);
        try {
            (new LayananAgenda())->ubahSeluruhRangkaian(
                $id, $this->payload(), $this->workspaceId(), (int) session()->get('pengguna_id')
            );
            return $this->json(['berhasil' => true, 'pesan' => 'Seluruh rangkaian agenda berhasil diperbarui.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Mengubah seluruh rangkaian agenda gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Agenda gagal diperbarui.'], 500);
        }
    }

    public function hapus(int $id): ResponseInterface
    {
        if (!$this->boleh('hapus')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengarsipkan agenda.'], 403);
        try {
            (new LayananAgenda())->hapusSeluruhRangkaian(
                $id, $this->workspaceId(), (int) session()->get('pengguna_id')
            );
            return $this->json(['berhasil' => true, 'pesan' => 'Agenda berhasil diarsipkan.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 404);
        } catch (Throwable $e) {
            log_message('error', 'Mengarsipkan agenda gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Agenda gagal diarsipkan.'], 500);
        }
    }

    public function simpan(): ResponseInterface
    {
        if (!$this->boleh('tambah')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin menambah agenda.'], 403);
        try {
            $id = (new LayananAgenda())->simpan(
                $this->payload(),
                $this->workspaceId(),
                (int) session()->get('pengguna_id')
            );
            return $this->json(['berhasil' => true, 'pesan' => 'Agenda berhasil disimpan.', 'id' => $id], 201);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Menyimpan agenda gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Agenda gagal disimpan.'], 500);
        }
    }

    public function ubahKejadian(int $id): ResponseInterface
    {
        if (!$this->boleh('ubah')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengubah agenda.'], 403);
        $payload = $this->payload();
        try {
            (new LayananAgenda())->ubahSatuKejadian(
                $id,
                (string) ($payload['tanggal_mulai_asli'] ?? ''),
                $payload,
                $this->workspaceId(),
                (int) session()->get('pengguna_id')
            );
            return $this->json(['berhasil' => true, 'pesan' => 'Kejadian agenda berhasil diperbarui.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Mengubah kejadian agenda gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Perubahan kejadian gagal disimpan.'], 500);
        }
    }

    public function ubahBerikutnya(int $id): ResponseInterface
    {
        if (!$this->boleh('ubah')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengubah agenda.'], 403);
        $payload = $this->payload();
        $tanggalEfektif = (string) ($payload['tanggal_mulai_asli'] ?? '');
        unset($payload['tanggal_mulai_asli']);
        try {
            $idBaru = (new LayananAgenda())->ubahKejadianDanBerikutnya(
                $id,
                $tanggalEfektif,
                $payload,
                $this->workspaceId(),
                (int) session()->get('pengguna_id')
            );
            return $this->json([
                'berhasil' => true,
                'pesan' => 'Rangkaian agenda mulai tanggal efektif berhasil diperbarui.',
                'agenda_baru_id' => $idBaru,
            ]);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Memisahkan rangkaian agenda gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Rangkaian agenda gagal diperbarui.'], 500);
        }
    }

    public function tandaiSelesai(int $id): ResponseInterface
    {
        if (!$this->boleh('ubah')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin menyelesaikan agenda.'], 403);
        }

        try {
            (new LayananAgenda())->tandaiSelesai(
                $id,
                $this->workspaceId(),
                (int) session()->get('pengguna_id')
            );
            return $this->json(['berhasil' => true, 'pesan' => 'Agenda berhasil ditandai selesai.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Menandai agenda selesai gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Agenda gagal ditandai selesai.'], 500);
        }
    }

    public function ubahStatus(int $id): ResponseInterface
    {
        if (!$this->boleh('ubah')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengubah status agenda.'], 403);
        $payload = $this->payload();
        try {
            (new LayananAgenda())->ubahStatus(
                $id,
                (string) ($payload['tanggal_mulai_asli'] ?? ''),
                strtoupper((string) ($payload['status'] ?? '')),
                $this->workspaceId(),
                (int) session()->get('pengguna_id')
            );
            return $this->json(['berhasil' => true, 'pesan' => 'Status kejadian agenda berhasil diperbarui.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Mengubah status agenda gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Status agenda gagal diperbarui.'], 500);
        }
    }
}
