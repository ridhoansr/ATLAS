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
}
