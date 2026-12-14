<!doctype html>
<html lang="id"><head><meta charset="UTF-8"><style>
@page{margin:24px 22px}body{font-family:DejaVu Sans,sans-serif;color:#263449;font-size:8px}h1{font-size:15px;margin:0 0 5px}h2{font-size:10px;margin:14px 0 6px}.muted{color:#66758a}.header{border-bottom:2px solid #2aa9bd;padding-bottom:9px;margin-bottom:10px}.meta{width:100%;margin-bottom:10px}.meta td{padding:3px 5px;border:0}.summary{width:100%;margin:8px 0 12px}.summary td{border:1px solid #d8e0e9;padding:7px}.summary strong{font-size:10px}table.data{width:100%;border-collapse:collapse}table.data th,table.data td{border:1px solid #cfd8e3;padding:5px 4px}table.data th{background:#edf2f7;text-align:center}td.num{text-align:right;white-space:nowrap}.level-1{font-weight:bold;background:#f7f9fc}.level-2{font-weight:bold;background:#fbfcfe}.footer{margin-top:14px;padding-top:6px;border-top:1px solid #d8e0e9;font-size:7px;color:#718096}
</style></head><body>
<div class="header"><h1>ATLAS — LAPORAN REALISASI KEUANGAN</h1><div class="muted">Rekapitulasi pagu dan realisasi berdasarkan dokumen DPA terpilih</div></div>
<table class="meta">
<tr><td width="22%">Nomor DPA</td><td><strong><?= esc($dpa['nomor_dpa']) ?></strong></td><td width="18%">Tahun Anggaran</td><td><?= esc($dpa['tahun_anggaran']) ?></td></tr>
<tr><td>Nama Dokumen</td><td colspan="3"><?= esc($dpa['nama_dokumen'] ?: '-') ?></td></tr>
<tr><td>Versi yang digunakan</td><td colspan="3"><?= esc($versi['nomor_versi'] ?? '-') ?> — <?= esc($versi['jenis_versi'] ?? '-') ?> (<?= esc($versi['status_versi'] ?? '-') ?>)</td></tr>
</table>
<table class="summary"><tr>
<td width="33%"><span class="muted">Total Pagu</span><br><strong><?= esc($formatRupiah($totalPagu)) ?></strong></td>
<td width="33%"><span class="muted">Total Realisasi</span><br><strong><?= esc($formatRupiah($totalRealisasi)) ?></strong></td>
<td width="34%"><span class="muted">Sisa Anggaran</span><br><strong><?= esc($formatRupiah($totalPagu-$totalRealisasi)) ?></strong></td>
</tr></table>
<h2>Rincian Rekening Lengkap</h2>
<table class="data"><thead><tr><th width="17%">Kode Rekening</th><th>Uraian</th><th width="15%">Pagu</th><th width="15%">Realisasi</th><th width="15%">Sisa</th><th width="9%">%</th></tr></thead><tbody>
<?php foreach ($rekening as $r): ?>
<tr class="level-<?= (int) $r['tingkat'] ?>"><td><?= esc($r['kode_rekening']) ?></td><td><?= str_repeat('&nbsp;&nbsp;', max(0, (int)$r['tingkat'] - 1)) ?><?= esc($r['uraian_rekening']) ?></td><td class="num"><?= esc($formatRupiah($r['jumlah_anggaran'])) ?></td><td class="num"><?= esc($formatRupiah($r['realisasi'])) ?></td><td class="num"><?= esc($formatRupiah($r['sisa'])) ?></td><td class="num"><?= $r['persentase'] === null ? '-' : esc(number_format((float)$r['persentase'], 2, ',', '.')) . '%' ?></td></tr>
<?php endforeach ?>
<?php if (!$rekening): ?><tr><td colspan="6">Belum ada rincian rekening pada versi yang disetujui.</td></tr><?php endif ?>
</tbody></table>
<div class="footer">Dicetak dari ATLAS pada <?= esc(date('d-m-Y H:i:s')) ?>. Laporan ini menampilkan seluruh baris rekening dari versi DPA yang disetujui dan dipilih aplikasi.</div>
</body></html>