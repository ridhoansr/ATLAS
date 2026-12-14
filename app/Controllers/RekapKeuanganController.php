<?php
namespace App\Controllers;

class RekapKeuanganController extends DashboardKeuanganController
{
    private const SESSION_IDLE_SECONDS = 1800; // 30 minutes
    private const MAX_ATTEMPTS = 5;
    private const LOCK_SECONDS = 900; // 15 minutes

    public function index()
    {
        $this->setPrivateHeaders();

        if (!$this->rekapSessionIsValid()) {
            return view('rekap/login', ['title' => 'Akses Rekap']);
        }

        session()->set('rekap_last_activity', time());
        $period = $this->validPeriod((string) ($this->request->getGet('periode') ?: date('Y-m')));
        $selected = (int) ($this->request->getGet('kategori') ?? 0);
        $data = $this->dashboardData($period, $selected);
        $data['title'] = 'Rekap';
        $data['activeMenu'] = 'rekap';
        $data['isRekap'] = true;

        return view('dashboard/index', $data);
    }

    public function login()
    {
        $this->setPrivateHeaders();

        if ($this->rekapSessionIsValid()) {
            return redirect()->to(site_url('rekap'));
        }

        $password = (string) $this->request->getPost('password');
        $hash = (string) env('rekap.passwordHash', '');
        $cacheKey = 'saku_rekap_login_' . hash('sha256', (string) $this->request->getIPAddress());
        $state = cache()->get($cacheKey);
        if (!is_array($state)) {
            $state = ['attempts' => 0, 'locked_until' => 0];
        }

        if ((int) ($state['locked_until'] ?? 0) > time()) {
            return redirect()->to(site_url('rekap'))->with('error', 'Terlalu banyak percobaan. Silakan coba kembali setelah 15 menit.');
        }

        if ($hash === '') {
            return redirect()->to(site_url('rekap'))->with('error', 'Akses Rekap belum dikonfigurasi. Hubungi administrator.');
        }

        if ($password !== '' && password_verify($password, $hash)) {
            cache()->delete($cacheKey);
            session()->regenerate(true);
            session()->set([
                'rekap_authenticated' => true,
                'rekap_authenticated_at' => time(),
                'rekap_last_activity' => time(),
            ]);

            return redirect()->to(site_url('rekap'))->with('success', 'Akses Rekap berhasil dibuka.');
        }

        $attempts = (int) ($state['attempts'] ?? 0) + 1;
        if ($attempts >= self::MAX_ATTEMPTS) {
            $state = ['attempts' => self::MAX_ATTEMPTS, 'locked_until' => time() + self::LOCK_SECONDS];
            cache()->save($cacheKey, $state, self::LOCK_SECONDS);
            return redirect()->to(site_url('rekap'))->with('error', 'Terlalu banyak percobaan. Akses dikunci selama 15 menit.');
        }

        $state['attempts'] = $attempts;
        $state['locked_until'] = 0;
        cache()->save($cacheKey, $state, self::LOCK_SECONDS);

        return redirect()->to(site_url('rekap'))->with('error', 'Password Rekap tidak sesuai. Silakan coba kembali.');
    }

    public function logout()
    {
        $this->setPrivateHeaders();
        session()->remove(['rekap_authenticated', 'rekap_authenticated_at', 'rekap_last_activity']);

        return redirect()->to(site_url('rekap'))->with('success', 'Anda telah keluar dari Rekap.');
    }

    private function rekapSessionIsValid(): bool
    {
        if (session()->get('rekap_authenticated') !== true) {
            return false;
        }

        $lastActivity = (int) session()->get('rekap_last_activity');
        if ($lastActivity < 1 || (time() - $lastActivity) > self::SESSION_IDLE_SECONDS) {
            session()->remove(['rekap_authenticated', 'rekap_authenticated_at', 'rekap_last_activity']);
            session()->setFlashdata('warning', 'Sesi Rekap telah berakhir. Silakan masukkan password kembali.');
            return false;
        }

        return true;
    }

    private function setPrivateHeaders(): void
    {
        $this->response
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setHeader('Pragma', 'no-cache')
            ->setHeader('Expires', '0')
            ->setHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->setHeader('Referrer-Policy', 'same-origin');
    }
}
