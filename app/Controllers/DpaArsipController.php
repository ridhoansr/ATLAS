<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use Throwable;

class DpaArsipController extends BaseController
{
    private function workspaceId(): int
    {
        return strtoupper((string) session()->get('workspace_kode')) === 'OFFICE'
            ? (int) session()->get('workspace_id') : 0;
    }

    private function boleh(string $aksi): bool
    {
        return (new \App\Libraries\LayananHakAkses())->boleh(
            (int) session()->get('pengguna_id'),
            $this->workspaceId(),
            $aksi
        );
    }

    private function json(array $data, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON($data + ['csrfHash' => csrf_hash()]);
    }

    public function index()
    {
        if (!$this->boleh('realisasi.arsip.lihat')) {
            return redirect()->to(site_url('office/realisasi-keuangan'))
                ->with('pesan_gagal', 'Anda tidak memiliki izin mengelola arsip DPA.');
        }

        return view('atlas/realisasi-keuangan/arsip', ['judul' => 'Arsip DPA']);
    }

    public function daftar(): ResponseInterface
    {
        if (!$this->boleh('realisasi.arsip.lihat')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin melihat arsip DPA.'], 403);
        }

        $tahun = trim((string) $this->request->getGet('tahun'));
        $q = trim((string) $this->request->getGet('q'));
        $builder = db_connect()->table('dpa d')
            ->select('d.id, d.nomor_dpa, d.tahun_anggaran, d.nama_dokumen, d.diarsipkan_pada, p.nama_lengkap AS nama_pengarsip, COUNT(DISTINCT v.id) AS jumlah_versi')
            ->join('pengguna p', 'p.id = d.diarsipkan_oleh', 'left')
            ->join('dpa_versi v', 'v.dpa_id = d.id', 'left')
            ->where('d.workspace_id', $this->workspaceId())
            ->where('d.status_aktif', 0)
            ->where('d.dihapus_pada', null)
            ->groupBy('d.id');
        if ($tahun !== '' && ctype_digit($tahun)) $builder->where('d.tahun_anggaran', (int) $tahun);
        if ($q !== '') $builder->groupStart()->like('d.nomor_dpa', $q)->orLike('d.nama_dokumen', $q)->groupEnd();

        return $this->json(['berhasil' => true, 'data' => $builder->orderBy('d.tahun_anggaran', 'DESC')->orderBy('d.nomor_dpa')->get()->getResultArray()]);
    }

    public function arsipkan(int $id): ResponseInterface
    {
        if (!$this->boleh('realisasi.arsip.ubah')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengarsipkan DPA.'], 403);
        $db = db_connect();
        $dpa = $db->table('dpa')->where('id', $id)->where('workspace_id', $this->workspaceId())->where('dihapus_pada', null)->get()->getRowArray();
        if (!$dpa) return $this->json(['berhasil' => false, 'pesan' => 'DPA tidak ditemukan.'], 404);
        if ((int) $dpa['status_aktif'] !== 1) return $this->json(['berhasil' => false, 'pesan' => 'DPA sudah berada di arsip.'], 409);

        $tertunda = $db->table('dpa_impor')->where('dpa_id', $id)
            ->whereIn('status_impor', ['DIUNGGAH', 'EKSTRAKSI_GAGAL', 'HASIL_EKSTRAKSI', 'MENUNGGU_PEMERIKSAAN'])
            ->countAllResults();
        if ($tertunda > 0) return $this->json(['berhasil' => false, 'pesan' => 'DPA belum dapat diarsipkan karena masih ada dokumen yang menunggu pemeriksaan. Selesaikan pemeriksaan terlebih dahulu.'], 409);

        $waktu = date('Y-m-d H:i:s');
        $db->transBegin();
        try {
            $db->table('dpa')->where('id', $id)->update([
                'status_aktif' => 0, 'diarsipkan_pada' => $waktu,
                'diarsipkan_oleh' => (int) session()->get('pengguna_id'), 'diubah_pada' => $waktu,
            ]);
            $db->table('dpa_arsip_riwayat')->insert([
                'dpa_id' => $id, 'aksi' => 'ARSIPKAN', 'keterangan' => 'DPA diarsipkan secara manual.',
                'dilakukan_oleh' => (int) session()->get('pengguna_id'), 'dibuat_pada' => $waktu,
            ]);
            if ($db->transStatus() === false) throw new \RuntimeException('Perubahan arsip gagal disimpan.');
            $db->transCommit();
            return $this->json(['berhasil' => true, 'pesan' => 'DPA beserta seluruh versinya berhasil diarsipkan.']);
        } catch (Throwable $e) {
            $db->transRollback();
            log_message('error', 'Mengarsipkan DPA gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'DPA gagal diarsipkan.'], 500);
        }
    }

    public function pulihkan(int $id): ResponseInterface
    {
        if (!$this->boleh('realisasi.arsip.ubah')) return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin memulihkan DPA.'], 403);
        $db = db_connect();
        $dpa = $db->table('dpa')->where('id', $id)->where('workspace_id', $this->workspaceId())
            ->where('status_aktif', 0)->where('dihapus_pada', null)->get()->getRowArray();
        if (!$dpa) return $this->json(['berhasil' => false, 'pesan' => 'Arsip DPA tidak ditemukan.'], 404);

        $waktu = date('Y-m-d H:i:s');
        $db->transBegin();
        try {
            $db->table('dpa')->where('id', $id)->update([
                'status_aktif' => 1, 'diarsipkan_pada' => null, 'diarsipkan_oleh' => null, 'diubah_pada' => $waktu,
            ]);
            $db->table('dpa_arsip_riwayat')->insert([
                'dpa_id' => $id, 'aksi' => 'PULIHKAN', 'keterangan' => 'DPA dipulihkan dari arsip.',
                'dilakukan_oleh' => (int) session()->get('pengguna_id'), 'dibuat_pada' => $waktu,
            ]);
            if ($db->transStatus() === false) throw new \RuntimeException('Pemulihan arsip gagal disimpan.');
            $db->transCommit();
            return $this->json(['berhasil' => true, 'pesan' => 'DPA berhasil dipulihkan ke daftar aktif.']);
        } catch (Throwable $e) {
            $db->transRollback();
            log_message('error', 'Memulihkan DPA gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'DPA gagal dipulihkan.'], 500);
        }
    }

    public function pdf(int $id)
    {
        if (!$this->boleh('realisasi.pdf.unduh')) return redirect()->to(site_url('office/realisasi-keuangan/arsip'));

        $db = db_connect();
        $dpa = $db->table('dpa d')->select('d.*, p.nama_lengkap AS nama_pengarsip')
            ->join('pengguna p', 'p.id = d.diarsipkan_oleh', 'left')
            ->where('d.id', $id)->where('d.workspace_id', $this->workspaceId())
            ->where('d.status_aktif', 0)->where('d.dihapus_pada', null)->get()->getRowArray();
        if (!$dpa) return redirect()->to(site_url('office/realisasi-keuangan/arsip'))->with('pesan_gagal', 'Arsip DPA tidak ditemukan.');

        $versi = $db->table('dpa_versi')->where('dpa_id', $id)->orderBy('nomor_versi')->get()->getResultArray();
        $versiLengkap = [];
        foreach ($versi as $v) {
            $kegiatan = $db->table('dpa_kegiatan')->where('dpa_versi_id', $v['id'])->get()->getRowArray();
            $baris = [];
            if ($kegiatan) {
                $subkegiatan = $db->table('dpa_subkegiatan')
                    ->where('dpa_kegiatan_id', $kegiatan['id'])
                    ->orderBy('urutan')->orderBy('id')->get()->getResultArray();

                foreach ($subkegiatan as $sub) {
                    $baris[] = [
                        'baris_tipe' => 'SUB',
                        'kode_subkegiatan' => $sub['kode_subkegiatan'],
                        'uraian_subkegiatan' => $sub['uraian_subkegiatan'],
                    ];
                    $rekening = $db->table('dpa_rekening')
                        ->where('dpa_subkegiatan_id', $sub['id'])
                        ->orderBy('urutan')->orderBy('id')->get()->getResultArray();
                    foreach ($rekening as $r) {
                        $baris[] = $r + ['baris_tipe' => 'REKENING'];
                    }
                }
            }
            $versiLengkap[] = ['versi' => $v, 'kegiatan' => $kegiatan, 'rekening' => $baris];
        }

        $riwayat = $db->table('dpa_arsip_riwayat r')->select('r.*, p.nama_lengkap')
            ->join('pengguna p', 'p.id = r.dilakukan_oleh', 'left')
            ->where('r.dpa_id', $id)->orderBy('r.dibuat_pada')->get()->getResultArray();

        $formatRupiah = static fn($nilai) => 'Rp ' . number_format((float) $nilai, 0, ',', '.');
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('atlas/realisasi-keuangan/arsip_pdf', [
            'dpa' => $dpa,
            'versiLengkap' => $versiLengkap,
            'riwayat' => $riwayat,
            'formatRupiah' => $formatRupiah,
        ]), 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        $nama = 'arsip-dpa-' . preg_replace('/[^A-Za-z0-9_-]/', '-', (string) $dpa['nomor_dpa'])
            . '-' . $dpa['tahun_anggaran'] . '.pdf';
        return $this->response->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $nama . '"')
            ->setBody($pdf->output());
    }
}
