<?php
/** @var array $data */
/** @var array $kategori */
$fmt = static fn ($nilai) => 'Rp ' . number_format((float) $nilai, 0, ',', '.');
$tahun = (int) ($data['periode']['tahun'] ?? date('Y'));
$namaPeriode = ($data['periode']['status'] ?? '') === 'DITUTUP' ? 'Ditutup' : 'Terbuka';
$saldoDipilih = array_sum(array_map(static fn ($item) => (float) $item['saldo_akhir_hitung'], $kategori));
?>
<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><title>Laporan Saving <?= esc($tahun) ?></title>
<style>
@page{margin:24px 28px}body{font-family:DejaVu Sans,sans-serif;color:#243247;font-size:10px}.header{border-bottom:2px solid #24476b;padding-bottom:12px;margin-bottom:14px}.header h1{font-size:20px;margin:0 0 4px;color:#183653}.muted{color:#64748b}.summary{width:100%;border-collapse:collapse;margin:10px 0 18px}.summary td{border:1px solid #d9e1ea;padding:9px;width:33.33%}.summary strong{display:block;font-size:13px;margin-top:4px}.category{margin-top:18px;page-break-inside:avoid}.category h2{font-size:14px;margin:0 0 8px;color:#183653}table.transactions{width:100%;border-collapse:collapse}.transactions th{background:#edf2f7;color:#334155;font-size:9px;text-align:left}.transactions th,.transactions td{border:1px solid #d7dee8;padding:7px 6px}.transactions .num{text-align:right;white-space:nowrap}.transactions .opening{background:#f8fafc;font-weight:bold}.footer{margin-top:18px;font-size:8px;color:#64748b;text-align:right}
</style></head><body>
<div class="header"><h1>ATLAS — Saving</h1><div class="muted">Laporan Pengelolaan Kas Bidang · Tahun <?= esc($tahun) ?> · Periode <?= esc($namaPeriode) ?></div></div>
<table class="summary"><tr><td>Saldo Gabungan Seluruh Kategori<strong><?= esc($fmt($data['saldo_gabungan'] ?? 0)) ?></strong></td><td>Saldo Kategori Terpilih<strong><?= esc($fmt($saldoDipilih)) ?></strong></td><td>Jumlah Kategori Dicetak<strong><?= count($kategori) ?></strong></td></tr></table>
<?php foreach ($kategori as $item): ?><section class="category"><h2><?= esc($item['nama_kategori']) ?></h2>
<table class="transactions"><thead><tr><th style="width:13%">Tanggal</th><th>Item / Keterangan</th><th class="num" style="width:16%">Masuk (Rp)</th><th class="num" style="width:16%">Keluar (Rp)</th><th class="num" style="width:18%">Saldo (Rp)</th></tr></thead><tbody>
<tr class="opening"><td><?= esc(date('d/m/Y', strtotime($item['tanggal_saldo_awal']))) ?></td><td>Saldo Awal</td><td class="num"><?= esc($fmt($item['saldo_awal'])) ?></td><td class="num">—</td><td class="num"><?= esc($fmt($item['saldo_awal'])) ?></td></tr>
<?php foreach ($item['transaksi'] as $transaksi): ?><tr><td><?= esc(date('d/m/Y', strtotime($transaksi['tanggal']))) ?></td><td><?= esc($transaksi['item']) ?></td><td class="num"><?= (float) $transaksi['masuk'] > 0 ? esc($fmt($transaksi['masuk'])) : '—' ?></td><td class="num"><?= (float) $transaksi['keluar'] > 0 ? esc($fmt($transaksi['keluar'])) : '—' ?></td><td class="num"><?= esc($fmt($transaksi['saldo'])) ?></td></tr><?php endforeach ?>
</tbody></table></section><?php endforeach ?>
<div class="footer">Dicetak dari ATLAS · <?= esc(date('d/m/Y H:i')) ?></div></body></html>