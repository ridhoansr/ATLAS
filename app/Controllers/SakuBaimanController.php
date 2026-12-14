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
}
