<?php

/**
 * Helper format tampilan modul Saku Baiman.
 * Seluruh fungsi di sini hanya untuk penyajian data, bukan perhitungan saldo.
 */

if (! function_exists('saku_rupiah')) {
    /**
     * Format nominal menjadi Rupiah tanpa angka desimal.
     */
    function saku_rupiah($nilai): string
    {
        $angka = is_numeric($nilai) ? (float) $nilai : 0.0;

        return 'Rp ' . number_format($angka, 0, ',', '.');
    }
}

if (! function_exists('saku_date')) {
    /**
     * Format tanggal basis data menjadi tanggal Indonesia.
     */
    function saku_date(?string $tanggal): string
    {
        if ($tanggal === null || trim($tanggal) === '') {
            return '-';
        }

        try {
            $date = new DateTimeImmutable($tanggal);
            return $date->format('d/m/Y');
        } catch (Throwable $e) {
            return esc($tanggal);
        }
    }
}

if (! function_exists('saku_month_name')) {
    /**
     * Mengambil nama bulan dalam Bahasa Indonesia.
     */
    function saku_month_name(int $bulan): string
    {
        $namaBulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        return $namaBulan[$bulan] ?? '-';
    }
}
