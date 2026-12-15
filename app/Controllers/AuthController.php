<?php

namespace App\Controllers;

use App\Models\PenggunaModel;

class AuthController extends BaseController
{
    public function masuk()
    {
        if (session()->get('pengguna_id')) {
            return redirect()->to(site_url('workspace'));
        }

        return view('atlas/auth/masuk', ['judul' => 'Masuk']);
    }

    public function prosesMasuk()
    {
        $aturan = [
            'identitas' => 'required|max_length[150]',
            'kata_sandi' => 'required|max_length[255]',
        ];

        if (! $this->validate($aturan)) {
            return redirect()->back()->withInput()
                ->with('pesan_gagal', 'Nama pengguna/email dan kata sandi wajib diisi.');
        }

        $identitas = trim((string) $this->request->getPost('identitas'));
        $kataSandi = (string) $this->request->getPost('kata_sandi');

        $pengguna = (new PenggunaModel())
            ->groupStart()
                ->where('nama_pengguna', $identitas)
                ->orWhere('email', $identitas)
            ->groupEnd()
            ->where('status_aktif', 1)
            ->first();

        if (! $pengguna || ! password_verify($kataSandi, $pengguna['kata_sandi'])) {
            return redirect()->back()->withInput()
                ->with('pesan_gagal', 'Kredensial tidak sesuai atau akun tidak aktif.');
        }

        session()->regenerate(true);
        session()->set([
            'pengguna_id' => (int) $pengguna['id'],
            'nama_lengkap' => $pengguna['nama_lengkap'],
            'nama_pengguna' => $pengguna['nama_pengguna'],
            'email' => $pengguna['email'],
        ]);

        (new PenggunaModel())->update($pengguna['id'], [
            'login_terakhir' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(site_url('workspace'))
            ->with('pesan_sukses', 'Selamat datang di ATLAS.');
    }

    public function keluar()
    {
        session()->destroy();

        return redirect()->to(site_url('masuk'))
            ->with('pesan_info', 'Anda telah keluar dari ATLAS.');
    }
    public function ubahPassword()
    {
        $penggunaId = (int) session()->get('pengguna_id');
        $pengguna = (new PenggunaModel())->find($penggunaId);
        $json = static function (int $status, bool $berhasil, string $pesan) {
            return service('response')->setStatusCode($status)->setJSON(['berhasil'=>$berhasil,'pesan'=>$pesan,'csrf_hash'=>csrf_hash()]);
        };
        if (!$pengguna) return $json(404, false, 'Data akun tidak ditemukan. Silakan masuk kembali.');
        $passwordLama = (string) $this->request->getPost('password_lama');
        $passwordBaru = (string) $this->request->getPost('password_baru');
        if ($passwordLama === '' || $passwordBaru === '') return $json(422, false, 'Password lama dan password baru wajib diisi.');
        if (mb_strlen($passwordBaru) < 12 || mb_strlen($passwordBaru) > 255) return $json(422, false, 'Password baru harus terdiri dari 12 sampai 255 karakter.');
        if (!password_verify($passwordLama, $pengguna['kata_sandi'])) return $json(422, false, 'Password lama yang Anda masukkan tidak sesuai.');
        if (password_verify($passwordBaru, $pengguna['kata_sandi'])) return $json(422, false, 'Password baru harus berbeda dari password lama.');
        try {
            $berhasil = (new PenggunaModel())->update($penggunaId, ['kata_sandi'=>password_hash($passwordBaru, PASSWORD_DEFAULT),'diperbarui_pada'=>date('Y-m-d H:i:s')]);
            if (!$berhasil) return $json(500, false, 'Password gagal diperbarui. Silakan coba kembali.');
            return $json(200, true, 'Password berhasil diperbarui.');
        } catch (\\Throwable $e) {
            log_message('error', 'Gagal mengubah password akun: {pesan}', ['pesan'=>$e->getMessage()]);
            return $json(500, false, 'Terjadi kesalahan saat memperbarui password.');
        }
    }

}
