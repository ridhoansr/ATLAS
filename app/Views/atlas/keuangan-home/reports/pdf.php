<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
@page{margin:28px 30px 38px}
body{font-family:DejaVu Sans,sans-serif;font-size:9px;color:#26374d;line-height:1.45}
.brand{background:#142b4a;color:#fff;padding:15px 18px;border-radius:8px}
.brand-name{font-size:19px;font-weight:bold;letter-spacing:1px}.tagline{font-size:8px;color:#bfeaf1;letter-spacing:2px;margin-top:3px}
.report-title{font-size:14px;color:#142b4a;font-weight:bold;margin:17px 0 2px}.period{color:#718096;font-size:9px;margin-bottom:12px}
.summary{width:100%;border-collapse:separate;border-spacing:7px 0;margin:8px 0 16px}.summary td{width:50%;padding:11px 13px;border-radius:7px;background:#eef4fb;border:1px solid #dce7f3}
.summary .label{font-size:8px;color:#718096;text-transform:uppercase;letter-spacing:1px}.summary .value{font-size:14px;font-weight:bold;color:#142b4a;margin-top:4px}.summary .income{background:#e7f6ef;border-color:#d1ecdf}.summary .expense{background:#fff0eb;border-color:#f4ded6}
h2{font-size:11px;color:#142b4a;margin:16px 0 7px;border-left:3px solid #16b8c4;padding-left:8px}
table.data{width:100%;border-collapse:collapse;margin:0 0 12px}table.data th{background:#142b4a;color:#fff;text-align:left;padding:7px 6px;font-size:8px}table.data td{border-bottom:1px solid #e1e8f0;padding:6px;vertical-align:top}table.data tr:nth-child(even) td{background:#f5f8fc}.num{text-align:right;white-space:nowrap}.kind{font-size:7px;font-weight:bold;color:#285c99}.muted{color:#718096}.total td{background:#eaf2fb!important;font-weight:bold;color:#142b4a}.empty{text-align:center;color:#718096;padding:15px!important}
.footer{position:fixed;bottom:-22px;left:0;right:0;text-align:center;font-size:7px;color:#8090a3;border-top:1px solid #e4ebf2;padding-top:6px}
</style>
</head>
<body>
<div class="brand"><div class="brand-name">SAKU BAIMAN</div><div class="tagline">BARASIH &nbsp; • &nbsp; AMAN &nbsp; • &nbsp; NYAMAN</div></div>
<div class="report-title">Laporan Keuangan Bulanan</div>
<div class="period">Periode <?= esc($data['periodLabel']) ?> · Dibuat pada <?= date('d-m-Y H:i') ?> WITA</div>
<table class="summary"><tr>
<td class="income"><div class="label">Total Pemasukan</div><div class="value"><?= saku_rupiah($data['income']) ?></div></td>
<td class="expense"><div class="label">Total Pengeluaran</div><div class="value"><?= saku_rupiah($data['expense']) ?></div></td>
</tr></table>
<h2>Rincian Transaksi</h2>
<table class="data">
<thead><tr><th style="width:8%">Tanggal</th><th style="width:9%">Jenis</th><th style="width:17%">Deskripsi</th><th style="width:18%">Nama Item</th><th style="width:15%">Kategori</th><th style="width:15%">Subkategori</th><th style="width:18%;text-align:right">Nominal</th></tr></thead>
<tbody>
<?php foreach ($data['transactions'] as $transaction): ?>
    <?php $items = $data['itemsByTransaction'][(int) $transaction['id']] ?? []; ?>
    <?php if (!$items): ?>
        <tr><td><?= saku_date($transaction['transaction_date']) ?></td><td><?= $transaction['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran' ?></td><td><?= esc($transaction['description']) ?></td><td><?= esc($transaction['description']) ?></td><td>-</td><td>-</td><td class="num"><?= saku_rupiah($transaction['total_amount']) ?></td></tr>
    <?php else: ?>
        <?php foreach ($items as $index => $item): ?>
        <tr><td><?= $index === 0 ? saku_date($transaction['transaction_date']) : '<span class="muted">↳</span>' ?></td><td><?= $index === 0 ? ($transaction['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran') : '' ?></td><td><?= $index === 0 ? esc($transaction['description']) : '<span class="muted">Item lanjutan</span>' ?></td><td><?= esc($item['item_name']) ?></td><td><?= esc($item['category_name']) ?></td><td><?= esc($item['subcategory_name']) ?></td><td class="num"><?= saku_rupiah($item['amount']) ?></td></tr>
        <?php endforeach; ?>
        <tr class="total"><td colspan="6" class="num">Total transaksi #<?= (int) $transaction['id'] ?></td><td class="num"><?= saku_rupiah($transaction['total_amount']) ?></td></tr>
    <?php endif; ?>
<?php endforeach; ?>
<?php if (!$data['transactions']): ?><tr><td colspan="7" class="empty">Belum ada transaksi pada periode ini.</td></tr><?php endif; ?>
</tbody></table>
<h2>Realisasi Anggaran</h2>
<table class="data"><thead><tr><th>Kategori</th><th>Subkategori</th><th class="num">Pagu</th><th class="num">Realisasi</th><th class="num">Sisa</th></tr></thead><tbody>
<?php foreach ($data['budgets'] as $budget): ?>
<tr><td><?= esc($budget['category_name']) ?></td><td><?= esc($budget['subcategory_name']) ?></td><td class="num"><?= saku_rupiah($budget['budget']) ?></td><td class="num"><?= saku_rupiah($budget['realization']) ?></td><td class="num"><?= saku_rupiah((float) $budget['budget'] - (float) $budget['realization']) ?></td></tr>
<?php endforeach; ?>
<?php if (!$data['budgets']): ?><tr><td colspan="5" class="empty">Belum ada anggaran pada periode ini.</td></tr><?php endif; ?>
</tbody></table>
<div class="footer">SAKU BAIMAN · Laporan pribadi · Data dihasilkan dari transaksi dan anggaran pada aplikasi</div>
</body></html>
