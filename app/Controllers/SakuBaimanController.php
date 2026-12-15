<?php

namespace App\Controllers;

/**
 * Basis bersama Controller modul Saku Baiman di ATLAS.
 */
abstract class SakuBaimanController extends BaseController
{
    protected function db()
    {
        return db_connect();
    }

    protected function validPeriod(string $periode): string
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode) === 1
            ? $periode
            : date('Y-m');
    }

    /**
     * Memeriksa apakah periode dari suatu tanggal masih dalam keadaan ditutup.
     * Periode yang sudah dibuka kembali tidak lagi dianggap tertutup.
     */
    protected function isPeriodClosed(string $tanggal): bool
    {
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])-\d{2}$/', $tanggal)) {
            return false;
        }

        $periode = substr($tanggal, 0, 7);

        $penutupan = $this->db()->table('book_closings')
            ->select('id')
            ->where('period', $periode)
            ->where('reopened_at', null)
            ->get()
            ->getRowArray();

        return $penutupan !== null;
    }

    /**
     * Mencatat aktivitas modul Saku Baiman ke log audit utama ATLAS.
     * Kegagalan pencatatan log tidak boleh membatalkan transaksi utama.
     */
    protected function audit(string $action, string $entityType, ?int $entityId = null, array $details = []): void
    {
        $session = session();
        $userId = $session->get('pengguna_id') ?? $session->get('user_id');
        $username = $session->get('nama_pengguna')
            ?? $session->get('username')
            ?? ($userId ? 'pengguna-' . $userId : 'sistem');

        try {
            $this->db()->table('audit_logs')->insert([
                'user_id' => $userId ? (int) $userId : null,
                'username_snapshot' => mb_substr((string) $username, 0, 40),
                'action' => mb_substr($action, 0, 80),
                'entity_type' => mb_substr($entityType, 0, 80),
                'entity_id' => $entityId,
                'details' => $details
                    ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    : null,
                'ip_address' => $this->request->getIPAddress(),
                'user_agent' => mb_substr(
                    (string) $this->request->getUserAgent()->getAgentString(),
                    0,
                    255
                ),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\\Throwable $e) {
            log_message('error', 'Gagal mencatat audit Saku Baiman: {message}', [
                'message' => $e->getMessage(),
            ]);
        }
    }

}
