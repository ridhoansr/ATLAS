<?php

namespace App\Controllers;

use App\Models\PenggunaModel;

/**
 * Autentikasi dan entry point khusus PWA ATLAS Home.
 * Token perangkat disimpan dalam bentuk hash di database dan cookie HttpOnly.
 */
class HomePwaController extends BaseController
{
    private const NAMA_COOKIE = 'atlas_home_device';
    private const MASA_PERANGKAT = 31536000; // 365 hari

    public function index()
    {
        $perangkat = $this->perangkatDariCookie();
        if ($perangkat) {
            $pengguna = (new PenggunaModel())->find((int) $perangkat['pengguna_id']);
            if ($pengguna && (int) $pengguna['status_aktif'] === 1) {
                return view('atlas/pwa/home/pin', [
                    'judul' => 'Buka ATLAS Home',
                    'namaPengguna' => $pengguna['nama_lengkap'],
                    'pesan' => session()->getFlashdata('pesan_gagal'),
                    'pesanSukses' => session()->getFlashdata('pesan_sukses'),
                    'pesanInfo' => session()->getFlashdata('pesan_info'),
                ]);
            }
            $this->hapusCookiePerangkat();
        }

        if (session()->get('pengguna_id') && strtoupper((string) session()->get('workspace_kode')) === 'HOME') {
            return view('atlas/pwa/home/aktivasi', [
                'judul' => 'Aktivasi ATLAS Home',
                'namaPengguna' => session()->get('nama_lengkap'),
                'pesan' => session()->getFlashdata('pesan_gagal'),
                'pesanSukses' => session()->getFlashdata('pesan_sukses'),
            ]);
        }

        if (session()->get('pengguna_id')) {
            return redirect()->to(site_url('workspace'))
                ->with('pesan_info', 'Pilih workspace HOME untuk mengaktifkan PWA ATLAS Home.');
        }

        return view('atlas/pwa/home/perangkat-tidak-aktif', ['judul' => 'Aktivasi ATLAS Home']);
    }

    /** Aktivasi hanya dapat dilakukan setelah login akun dan memilih workspace HOME. */
    public function aktivasi()
    {
        $penggunaId = (int) session()->get('pengguna_id');
        if ($penggunaId < 1 || strtoupper((string) session()->get('workspace_kode')) !== 'HOME') {
            return redirect()->to(site_url('masuk'))->with('pesan_gagal', 'Silakan masuk dan pilih workspace HOME terlebih dahulu.');
        }

        $pin = (string) $this->request->getPost('pin_home');
        $konfirmasi = (string) $this->request->getPost('konfirmasi_pin_home');
        if (! preg_match('/^\d{6}$/', $pin)) {
            return redirect()->back()->withInput()->with('pesan_gagal', 'PIN Home harus terdiri dari tepat 6 digit angka.');
        }
        if (! hash_equals($pin, $konfirmasi)) {
            return redirect()->back()->withInput()->with('pesan_gagal', 'Konfirmasi PIN tidak sama.');
        }

        $db = db_connect();
        $akses = $db->table('pengguna_workspace pw')
            ->select('w.id, w.kode_workspace, w.nama_workspace')
            ->join('workspace w', 'w.id = pw.workspace_id')
            ->where('pw.pengguna_id', $penggunaId)
            ->where('w.kode_workspace', 'HOME')
            ->where('w.status_aktif', 1)
            ->get()->getRowArray();
        if (! $akses) {
            return redirect()->to(site_url('workspace'))->with('pesan_gagal', 'Akses workspace HOME tidak ditemukan.');
        }

        $pengguna = (new PenggunaModel())->find($penggunaId);
        if (! $pengguna || (int) $pengguna['status_aktif'] !== 1) {
            return redirect()->to(site_url('masuk'))->with('pesan_gagal', 'Akun tidak aktif atau tidak ditemukan.');
        }

        $token = bin2hex(random_bytes(32));
        $db->transBegin();
        (new PenggunaModel())->update($penggunaId, [
            'pin_home_hash' => password_hash($pin, PASSWORD_DEFAULT),
            'pin_home_gagal' => 0,
            'pin_home_diblokir_sampai' => null,
            'diperbarui_pada' => date('Y-m-d H:i:s'),
        ]);
        $db->table('perangkat_pwa_home')->insert([
            'pengguna_id' => $penggunaId,
            'token_hash' => hash('sha256', $token),
            'nama_perangkat' => $this->namaPerangkat(),
            'agen_pengguna' => mb_substr((string) $this->request->getUserAgent()->getAgentString(), 0, 255),
            'alamat_ip' => $this->request->getIPAddress(),
            'terakhir_digunakan_pada' => date('Y-m-d H:i:s'),
            'kedaluwarsa_pada' => date('Y-m-d H:i:s', time() + self::MASA_PERANGKAT),
            'dibuat_pada' => date('Y-m-d H:i:s'),
        ]);

        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()->with('pesan_gagal', 'Aktivasi perangkat gagal. Tidak ada perubahan yang disimpan.');
        }
        $db->transCommit();

        session()->regenerate(true);
        session()->set([
            'pengguna_id' => $penggunaId,
            'nama_lengkap' => $pengguna['nama_lengkap'],
            'nama_pengguna' => $pengguna['nama_pengguna'],
            'email' => $pengguna['email'],
            'workspace_id' => (int) $akses['id'],
            'workspace_kode' => 'HOME',
            'workspace_nama' => $akses['nama_workspace'],
            'akses_melalui_pwa_home' => true,
        ]);

        $redirect = redirect()->to(site_url('home/pwa'))->with('pesan_sukses', 'Perangkat berhasil diaktifkan. Berikutnya Anda cukup menggunakan PIN 6 digit.');
        $this->setCookiePerangkat($token, $redirect);
        return $redirect;
    }

    /** Verifikasi PIN untuk perangkat yang sudah terdaftar. */
    public function buka()
    {
        $perangkat = $this->perangkatDariCookie();
        if (! $perangkat) {
            $redirect = redirect()->to(site_url('home/pwa'))->with('pesan_gagal', 'Perangkat belum terdaftar atau masa aktivasi telah berakhir. Silakan aktivasi ulang.');
            $this->hapusCookiePerangkat($redirect);
            return $redirect;
        }

        $db = db_connect();
        $pengguna = (new PenggunaModel())->find((int) $perangkat['pengguna_id']);
        if (! $pengguna || (int) $pengguna['status_aktif'] !== 1 || empty($pengguna['pin_home_hash'])) {
            return redirect()->to(site_url('home/pwa'))->with('pesan_gagal', 'Akun tidak aktif atau PIN Home belum tersedia.');
        }

        if (! empty($pengguna['pin_home_diblokir_sampai']) && strtotime($pengguna['pin_home_diblokir_sampai']) > time()) {
            return redirect()->to(site_url('home/pwa'))->with('pesan_gagal', 'Akses PIN sementara dikunci. Silakan coba kembali setelah masa penguncian berakhir.');
        }

        $pin = (string) $this->request->getPost('pin_home');
        if (! preg_match('/^\d{6}$/', $pin) || ! password_verify($pin, $pengguna['pin_home_hash'])) {
            $gagal = (int) ($pengguna['pin_home_gagal'] ?? 0) + 1;
            $perubahan = ['pin_home_gagal' => $gagal];
            if ($gagal >= 5) {
                $perubahan['pin_home_gagal'] = 0;
                $perubahan['pin_home_diblokir_sampai'] = date('Y-m-d H:i:s', time() + 300);
            }
            $db->table('pengguna')->where('id', $pengguna['id'])->update($perubahan);
            return redirect()->to(site_url('home/pwa'))->with('pesan_gagal', 'PIN tidak sesuai. Periksa kembali PIN Anda.');
        }

        $akses = $db->table('pengguna_workspace pw')
            ->select('w.id, w.nama_workspace')
            ->join('workspace w', 'w.id = pw.workspace_id')
            ->where('pw.pengguna_id', (int) $pengguna['id'])
            ->where('w.kode_workspace', 'HOME')
            ->where('w.status_aktif', 1)
            ->get()->getRowArray();
        if (! $akses) {
            return redirect()->to(site_url('home/pwa'))->with('pesan_gagal', 'Akun tidak lagi memiliki akses ke workspace HOME.');
        }

        $db->table('pengguna')->where('id', $pengguna['id'])->update([
            'pin_home_gagal' => 0,
            'pin_home_diblokir_sampai' => null,
        ]);
        $db->table('perangkat_pwa_home')->where('id', $perangkat['id'])->update([
            'terakhir_digunakan_pada' => date('Y-m-d H:i:s'),
        ]);

        session()->regenerate(true);
        session()->set([
            'pengguna_id' => (int) $pengguna['id'],
            'nama_lengkap' => $pengguna['nama_lengkap'],
            'nama_pengguna' => $pengguna['nama_pengguna'],
            'email' => $pengguna['email'],
            'workspace_id' => (int) $akses['id'],
            'workspace_kode' => 'HOME',
            'workspace_nama' => $akses['nama_workspace'],
            'akses_melalui_pwa_home' => true,
        ]);

        return redirect()->to(site_url('home/saku-baiman'));
    }

    /** Menampilkan daftar perangkat PWA milik pengguna yang sedang masuk. */
    public function perangkat()
    {
        $penggunaId = (int) session()->get('pengguna_id');
        $perangkatSaatIni = $this->perangkatDariCookie();
        $daftar = db_connect()->table('perangkat_pwa_home')
            ->where('pengguna_id', $penggunaId)
            ->orderBy('dibuat_pada', 'DESC')
            ->get()->getResultArray();
        return view('atlas/pwa/home/perangkat', [
            'judul' => 'Perangkat PWA Home',
            'daftarPerangkat' => $daftar,
            'perangkatSaatIniId' => (int) ($perangkatSaatIni['id'] ?? 0),
        ]);
    }

    /** Mencabut perangkat tertentu milik pengguna yang sedang masuk. */
    public function cabutPerangkat(int $id)
    {
        $penggunaId = (int) session()->get('pengguna_id');
        $db = db_connect();
        $perangkat = $db->table('perangkat_pwa_home')
            ->where('id', $id)->where('pengguna_id', $penggunaId)
            ->get()->getRowArray();
        if (! $perangkat || ! empty($perangkat['dicabut_pada'])) {
            return redirect()->back()->with('pesan_gagal', 'Perangkat tidak ditemukan atau sudah dicabut.');
        }

        $perangkatSaatIni = $this->perangkatDariCookie();
        $adalahPerangkatSaatIni = $perangkatSaatIni && (int) $perangkatSaatIni['id'] === $id;
        $db->table('perangkat_pwa_home')->where('id', $id)->update(['dicabut_pada' => date('Y-m-d H:i:s')]);
        if ($adalahPerangkatSaatIni) {
            session()->destroy();
            $redirect = redirect()->to(site_url('home/pwa'))->with('pesan_info', 'Perangkat ini telah dicabut. Aktivasi ulang diperlukan untuk menggunakannya kembali.');
            $this->hapusCookiePerangkat($redirect);
            return $redirect;
        }
        return redirect()->back()->with('pesan_sukses', 'Akses perangkat berhasil dicabut.');
    }

    private function perangkatDariCookie(): ?array
    {
        $token = (string) $this->request->getCookie(self::NAMA_COOKIE);
        if (! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return db_connect()->table('perangkat_pwa_home')
            ->where('token_hash', hash('sha256', $token))
            ->where('dicabut_pada', null)
            ->where('kedaluwarsa_pada >', date('Y-m-d H:i:s'))
            ->get()->getRowArray() ?: null;
    }

    private function setCookiePerangkat(string $token, $response = null): void
    {
        $response = $response ?? $this->response;
        $response->setCookie(
            self::NAMA_COOKIE,
            $token,
            self::MASA_PERANGKAT,
            '',
            $this->jalurCookie(),
            '',
            $this->request->isSecure(),
            true,
            'Lax'
        );
    }

    private function hapusCookiePerangkat($response = null): void
    {
        $response = $response ?? $this->response;
        $response->deleteCookie(self::NAMA_COOKIE, '', $this->jalurCookie());
    }

    private function jalurCookie(): string
    {
        $jalur = (string) (parse_url(base_url('home/'), PHP_URL_PATH) ?: '/home/');
        return rtrim($jalur, '/') . '/';
    }

    private function namaPerangkat(): string
    {
        $agen = $this->request->getUserAgent();
        if ($agen->isMobile()) return 'Perangkat Mobile';
        return 'Browser Desktop';
    }
}
