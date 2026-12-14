<!doctype html>
<html lang="id"><head><meta charset="UTF-8"><style>
@page{margin:22px 20px}body{font-family:DejaVu Sans,sans-serif;color:#263449;font-size:8px;line-height:1.45}h1{font-size:16px;margin:0 0 4px}h2{font-size:12px;margin:18px 0 7px;color:#24466d}h3{font-size:9px;margin:10px 0 5px}.muted{color:#68778a}.header{border-bottom:2px solid #32b8cf;padding-bottom:10px;margin-bottom:12px}.meta{width:100%;margin:6px 0 12px}.meta td{border:0;padding:3px 2px}table.data{width:100%;border-collapse:collapse;margin:6px 0 12px}table.data th,table.data td{border:1px solid #d4dde7;padding:5px 4px}table.data th{background:#edf2f7;text-align:center}td.num{text-align:right;white-space:nowrap}.level-1{font-weight:bold;background:#f1f5f9}.level-2{font-weight:bold;background:#f8fafc}.footer{margin-top:18px;border-top:1px solid #dce3eb;padding-top:7px;color:#68778a;font-size:7px}
</style></head><body>
<div class="header"><h1>ATLAS — DOKUMEN ARSIP DPA</h1><div class="muted">Dokumen lengkap beserta seluruh versi, kegiatan, subkegiatan, dan rekening</div></div>
<table class="meta">
<tr><td width="23%">Nomor DPA Induk</td><td><strong><?= esc($dpa['nomor_dpa']) ?></strong></td></tr>
<tr><td>Tahun Anggaran</td><td><?= esc($dpa['tahun_anggaran']) ?></td></tr>
<tr><td>Nama Dokumen</td><td><?= esc($dpa['nama_dokumen'] ?: '-') ?></td></tr>
<tr><td>Status</td><td>DIARSIPKAN</td></tr>
<tr><td>Waktu Pengarsipan</td><td><?= esc($dpa['diarsipkan_pada'] ?: '-') ?></td></tr>
<tr><td>Diarsipkan Oleh</td><td><?= esc($dpa['nama_pengarsip'] ?: '-') ?></td></tr>
</table>
<?php foreach ($versiLengkap as $item): $v=$item['versi']; ?>
<h2>VERSI <?= esc($v['nomor_versi']) ?> — <?= esc($v['jenis_versi']) ?> (<?= esc($v['status_versi']) ?>)</h2>
<table class="meta">
<tr><td width="23%">Nomor Dokumen</td><td><?= esc($v['nomor_dokumen'] ?: '-') ?></td></tr>
<tr><td>Tanggal Dokumen</td><td><?= esc($v['tanggal_dokumen'] ?: '-') ?></td></tr>
<tr><td>Tanggal Berlaku</td><td><?= esc($v['tanggal_berlaku'] ?: '-') ?></td></tr>
<tr><td>Catatan Versi</td><td><?= esc($v['catatan'] ?: '-') ?></td></tr>
</table>
<?php if ($item['kegiatan']): ?>
<h3>Kegiatan: <?= esc($item['kegiatan']['kode_kegiatan']) ?> — <?= esc($item['kegiatan']['uraian_kegiatan']) ?></h3>
<table class="data"><thead><tr><th width="18%">Kode Rekening</th><th>Uraian Rekening</th><th width="18%">Pagu Anggaran</th><th width="9%">Tingkat</th></tr></thead><tbody>
<?php foreach ($item['rekening'] as $r): ?>
<?php if ($r['baris_tipe'] === 'SUB'): ?><tr class="level-1"><td colspan="4">Subkegiatan <?= esc($r['kode_subkegiatan']) ?> — <?= esc($r['uraian_subkegiatan']) ?></td></tr>
<?php else: ?><tr class="level-<?= (int)$r['tingkat'] ?>"><td><?= esc($r['kode_rekening']) ?></td><td><?= str_repeat('&nbsp;&nbsp;', max(0,(int)$r['tingkat']-1)) ?><?= esc($r['uraian_rekening']) ?></td><td class="num"><?= esc($formatRupiah($r['jumlah_anggaran'])) ?></td><td class="num"><?= esc($r['tingkat']) ?></td></tr><?php endif ?>
<?php endforeach ?>
</tbody></table>
<?php else: ?><p class="muted">Belum terdapat rincian kegiatan dan rekening pada versi ini.</p><?php endif ?>
<?php endforeach ?>
<h2>Riwayat Pengarsipan</h2>
<table class="data"><thead><tr><th>Tanggal</th><th>Aksi</th><th>Pengguna</th><th>Keterangan</th></tr></thead><tbody>
<?php foreach ($riwayat as $r): ?><tr><td><?= esc($r['dibuat_pada']) ?></td><td><?= esc($r['aksi']) ?></td><td><?= esc($r['nama_lengkap'] ?: '-') ?></td><td><?= esc($r['keterangan'] ?: '-') ?></td></tr><?php endforeach ?>
<?php if (!$riwayat): ?><tr><td colspan="4">Belum ada riwayat pengarsipan.</td></tr><?php endif ?>
</tbody></table>
<div class="footer">Dicetak dari ATLAS pada <?= esc(date('d-m-Y H:i:s')) ?>. Data historis ditampilkan sesuai snapshot masing-masing versi DPA.</div>
</body></html>