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
        if (!preg_match('/^\\d{4}-(0[1-9]|1[0-2])-\\d{2}$/', $tanggal)) {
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

}
