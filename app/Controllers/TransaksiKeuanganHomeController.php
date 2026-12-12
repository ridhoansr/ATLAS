<?php

namespace App\Controllers;

use App\Libraries\LayananHakAkses;
use App\Libraries\LayananTransaksiKeuanganHome;
use CodeIgniter\HTTP\ResponseInterface;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class TransaksiKeuanganHomeController extends BaseController
{
    private function boleh(string $izin): bool
    {
        return (new LayananHakAkses())->boleh(
            (int) session()->get('pengguna_id'),
            (int) session()->get('workspace_id'),
            $izin
        );
    }

    private function json(array $data, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON($data + ['csrf_hash' => csrf_hash()]);
    }

    private function layanan(): LayananTransaksiKeuanganHome
    {
        return new LayananTransaksiKeuanganHome();
    }

    public function index()
    {
        if (!$this->boleh('keuangan.lihat')) {
            return redirect()->to(site_url('home'))->with('pesan_gagal', 'Anda tidak memiliki izin melihat transaksi keuangan.');
        }
        return view('atlas/keuangan-home/transaksi/index', ['judul' => 'Transaksi Keuangan', 'periode' => (string) $this->request->getGet('periode')]);
    }

    public function tambah()
    {
        if (!$this->boleh('keuangan.tambah')) {
            return redirect()->to(site_url('home/keuangan/transaksi'))->with('pesan_gagal', 'Anda tidak memiliki izin menambah transaksi.');
        }
        $jenisLama = (string) $this->request->getGet('jenis');
        $jenis = $jenisLama === 'income' ? 'pemasukan' : ($jenisLama === 'expense' ? 'pengeluaran' : $jenisLama);
        if (!in_array($jenis, ['pemasukan', 'pengeluaran'], true)) {
            $jenis = 'pengeluaran';
        }
        $master = $this->layanan()->dataForm((int) session()->get('pengguna_id'), (int) session()->get('workspace_id'), $jenis);
        return view('atlas/keuangan-home/transaksi/form', ['judul' => 'Transaksi Baru', 'transaksi' => null, 'rincian' => [], 'jenis' => $jenis, 'kategori' => $master['kategori'], 'subkategori' => $master['subkategori']]);
    }

    public function edit(int $id)
    {
        if (!$this->boleh('keuangan.ubah')) {
            return redirect()->to(site_url('home/keuangan/transaksi'))->with('pesan_gagal', 'Anda tidak memiliki izin mengubah transaksi.');
        }
        $transaksi = $this->layanan()->detail((int) session()->get('pengguna_id'), (int) session()->get('workspace_id'), $id);
        if (!$transaksi || $transaksi['sumber'] !== 'manual') {
            return redirect()->to(site_url('home/keuangan/transaksi'))->with('pesan_gagal', 'Transaksi tidak ditemukan atau dikelola melalui transaksi berkala.');
        }
        $master = $this->layanan()->dataForm((int) session()->get('pengguna_id'), (int) session()->get('workspace_id'), $transaksi['jenis']);
        return view('atlas/keuangan-home/transaksi/form', ['judul' => 'Edit Transaksi', 'transaksi' => $transaksi, 'rincian' => $transaksi['rincian'], 'jenis' => $transaksi['jenis'], 'kategori' => $master['kategori'], 'subkategori' => $master['subkategori']]);
    }

    public function halamanDetail(int $id)
    {
        if (!$this->boleh('keuangan.lihat')) {
            return redirect()->to(site_url('home/keuangan/transaksi'))->with('pesan_gagal', 'Anda tidak memiliki izin melihat transaksi.');
        }
        $transaksi = $this->layanan()->detail((int) session()->get('pengguna_id'), (int) session()->get('workspace_id'), $id);
        if (!$transaksi) {
            return redirect()->to(site_url('home/keuangan/transaksi'))->with('pesan_gagal', 'Transaksi tidak ditemukan.');
        }
        return view('atlas/keuangan-home/transaksi/detail', ['judul' => 'Detail Transaksi', 'transaksi' => $transaksi]);
    }

    public function data(): ResponseInterface
    {
        if (!$this->boleh('keuangan.lihat')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin melihat transaksi.'], 403);
        }
        try {
            $periode = trim((string) $this->request->getGet('periode'));
            return $this->json(['berhasil' => true, 'data' => $this->layanan()->daftar(
                (int) session()->get('pengguna_id'),
                (int) session()->get('workspace_id'),
                $periode
            )]);
        } catch (InvalidArgumentException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', 'Daftar transaksi HOME gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Daftar transaksi gagal dimuat.'], 500);
        }
    }

    public function formulir(): ResponseInterface
    {
        if (!$this->boleh('keuangan.tambah') && !$this->boleh('keuangan.ubah')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin mengelola transaksi.'], 403);
        }
        $jenis = (string) $this->request->getGet('jenis');
        return $this->json(['berhasil' => true, 'data' => $this->layanan()->dataForm(
            (int) session()->get('pengguna_id'),
            (int) session()->get('workspace_id'),
            $jenis
        )]);
    }

    public function detail(int $id): ResponseInterface
    {
        if (!$this->boleh('keuangan.lihat')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin melihat transaksi.'], 403);
        }
        $data = $this->layanan()->detail((int) session()->get('pengguna_id'), (int) session()->get('workspace_id'), $id);
        return $data
            ? $this->json(['berhasil' => true, 'data' => $data])
            : $this->json(['berhasil' => false, 'pesan' => 'Transaksi tidak ditemukan.'], 404);
    }

    public function simpan(): ResponseInterface
    {
        $id = (int) $this->request->getPost('id');
        $izin = $id > 0 ? 'keuangan.ubah' : 'keuangan.tambah';
        if (!$this->boleh($izin)) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin menyimpan transaksi.'], 403);
        }

        try {
            $buktiData = [];
            $file = $this->request->getFile('bukti') ?? $this->request->getFile('receipt');
            if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                if (!$file->isValid() || $file->hasMoved()
                    || !in_array(strtolower($file->getExtension()), ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true)
                    || $file->getSizeByUnit('mb') > 4) {
                    throw new InvalidArgumentException('Bukti harus berupa PDF/JPG/PNG/WebP dengan ukuran maksimal 4 MB.');
                }
                $direktori = WRITEPATH . 'uploads/bukti-keuangan';
                if (!is_dir($direktori) && !mkdir($direktori, 0750, true) && !is_dir($direktori)) {
                    throw new RuntimeException('Direktori penyimpanan bukti tidak dapat dibuat.');
                }
                $namaFile = $file->getRandomName();
                $file->move($direktori, $namaFile);
                $buktiData = ['bukti_path' => $namaFile, 'bukti_nama_asli' => $file->getClientName()];
            }

            $transaksiId = $this->layanan()->simpan(
                (int) session()->get('pengguna_id'),
                (int) session()->get('workspace_id'),
                (int) session()->get('pengguna_id'),
                $this->request->getPost(),
                $id > 0 ? $id : null,
                $buktiData
            );
            return $this->json(['berhasil' => true, 'pesan' => $id > 0 ? 'Transaksi berhasil diperbarui.' : 'Transaksi berhasil disimpan.', 'id' => $transaksiId]);
        } catch (InvalidArgumentException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 422);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 409);
        } catch (Throwable $e) {
            log_message('error', 'Simpan transaksi HOME gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Transaksi gagal disimpan.'], 500);
        }
    }

    public function bukti(int $id)
    {
        if (!$this->boleh('keuangan.lihat')) {
            return $this->response->setStatusCode(403);
        }
        $transaksi = $this->layanan()->detail(
            (int) session()->get('pengguna_id'),
            (int) session()->get('workspace_id'),
            $id
        );
        if (!$transaksi || empty($transaksi['bukti_path'])) {
            return $this->response->setStatusCode(404);
        }
        $namaFile = basename((string) $transaksi['bukti_path']);
        $lokasi = WRITEPATH . 'uploads/bukti-keuangan/' . $namaFile;
        if (!is_file($lokasi)) {
            return $this->response->setStatusCode(404);
        }
        return $this->response->download($lokasi, null);
    }

    public function hapus(int $id): ResponseInterface
    {
        if (!$this->boleh('keuangan.hapus')) {
            return $this->json(['berhasil' => false, 'pesan' => 'Anda tidak memiliki izin menghapus transaksi.'], 403);
        }
        try {
            $this->layanan()->hapus((int) session()->get('pengguna_id'), (int) session()->get('workspace_id'), $id);
            return $this->json(['berhasil' => true, 'pesan' => 'Transaksi berhasil dihapus.']);
        } catch (RuntimeException $e) {
            return $this->json(['berhasil' => false, 'pesan' => $e->getMessage()], 409);
        } catch (Throwable $e) {
            log_message('error', 'Hapus transaksi HOME gagal: {pesan}', ['pesan' => $e->getMessage()]);
            return $this->json(['berhasil' => false, 'pesan' => 'Transaksi gagal dihapus.'], 500);
        }
    }
}
