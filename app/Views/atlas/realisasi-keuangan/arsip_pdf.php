<!doctype html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
body{font-family:DejaVu Sans,sans-serif;color:#243247;font-size:10px;line-height:1.5}
h1{font-size:18px;margin:0 0 4px;color:#172b4d}h2{font-size:12px;margin:18px 0 7px;color:#24466d}
.muted{color:#68778a}.header{border-bottom:2px solid #32b8cf;padding-bottom:12px;margin-bottom:16px}
table{width:100%;border-collapse:collapse;margin-top:7px}th,td{border:1px solid #dce3eb;padding:7px;text-align:left}th{background:#f1f5f9}
.meta td{border:0;padding:3px 0}.footer{margin-top:24px;border-top:1px solid #dce3eb;padding-top:8px;color:#68778a;font-size:8px}
</style>
</head>
<body>
<div class="header"><h1>ATLAS — ARSIP DOKUMEN PELAKSANAAN ANGGARAN</h1><div class="muted">Laporan arsip DPA / DPPA workspace OFFICE</div></div>
<table class="meta">
<tr><td width="28%">Nomor DPA Induk</td><td><strong><?= esc($dpa['nomor_dpa']) ?></strong></td></tr>
<tr><td>Tahun Anggaran</td><td><?= esc($dpa['tahun_anggaran']) ?></td></tr>
<tr><td>Nama Dokumen</td><td><?= esc($dpa['nama_dokumen'] ?: '-') ?></td></tr>
<tr><td>Status</td><td>DIARSIPKAN</td></tr>
<tr><td>Waktu Arsip</td><td><?= esc($dpa['diarsipkan_pada'] ?: '-') ?></td></tr>
<tr><td>Diarsipkan Oleh</td><td><?= esc($dpa['nama_pengarsip'] ?: '-') ?></td></tr>
</table>
<h2>Daftar Versi DPA</h2>
<table><thead><tr><th>No. Versi</th><th>Jenis</th><th>Nomor Dokumen</th><th>Status</th><th>Catatan</th></tr></thead><tbody>
<?php foreach ($versi as $v): ?>
<tr><td><?= esc($v['nomor_versi']) ?></td><td><?= esc($v['jenis_versi']) ?></td><td><?= esc($v['nomor_dokumen'] ?? '-') ?></td><td><?= esc($v['status_versi']) ?></td><td><?= esc($v['catatan'] ?? '-') ?></td></tr>
<?php endforeach ?>
<?php if (!$versi): ?><tr><td colspan="5">Belum ada versi yang tercatat.</td></tr><?php endif ?>
</tbody></table>
<h2>Riwayat Pengarsipan</h2>
<table><thead><tr><th>Tanggal</th><th>Aksi</th><th>Pengguna</th><th>Keterangan</th></tr></thead><tbody>
<?php foreach ($riwayat as $r): ?>
<tr><td><?= esc($r['dibuat_pada']) ?></td><td><?= esc($r['aksi']) ?></td><td><?= esc($r['nama_lengkap'] ?: '-') ?></td><td><?= esc($r['keterangan'] ?: '-') ?></td></tr>
<?php endforeach ?>
<?php if (!$riwayat): ?><tr><td colspan="4">Belum ada riwayat pengarsipan.</td></tr><?php endif ?>
</tbody></table>
<div class="footer">Dicetak dari ATLAS pada <?= esc(date('d-m-Y H:i:s')) ?>. Dokumen ini merupakan ringkasan arsip; file PDF DPA asli tetap tersimpan pada penyimpanan aplikasi.</div>
</body></html>
