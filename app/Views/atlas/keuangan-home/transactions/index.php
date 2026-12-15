<?= $this->extend('atlas/layout') ?><?= $this->section('konten') ?>
<div class="card-saku panel">
    <div class="panel-head flex-wrap">
        <div>
            <h5 class="panel-title">Daftar Transaksi</h5>
            <div class="panel-subtitle">Kelola pemasukan dan pengeluaran.</div>
        </div>
        <div class="page-actions">
            <a class="btn-saku" href="<?= saku_url('transaksi/tambah?jenis=income') ?>"><i class="bi bi-plus-circle"></i>Tambah Pemasukan</a>
            <a class="btn-saku" href="<?= saku_url('transaksi/tambah?jenis=expense') ?>"><i class="bi bi-plus-circle"></i>Tambah Pengeluaran</a>
        </div>
    </div>

    <form class="filter-row mb-3" method="get">
        <input class="form-control" type="month" name="periode" value="<?= esc($period) ?>">
        <button class="btn-soft"><i class="bi bi-funnel"></i>Filter</button>
        <a class="btn-soft" href="<?= saku_url('transaksi') ?>">Reset</a>
    </form>

    <div class="table-responsive">
        <table class="table table-saku align-middle">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Jenis</th>
                    <th>Deskripsi</th>
                    <th>Kategori</th>
                    <th>Subkategori</th>
                    <th>Item</th>
                    <th class="text-end">Total</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <?php
                    $categoryNames = array_filter(array_map('trim', explode('|||', (string) ($r['category_names'] ?? ''))));
                    $subcategoryNames = array_filter(array_map('trim', explode('|||', (string) ($r['subcategory_names'] ?? ''))));
                ?>
                <tr>
                    <td class="text-nowrap"><?= saku_date($r['transaction_date']) ?></td>
                    <td><span class="badge-soft <?= $r['type'] === 'income' ? 'badge-income' : 'badge-expense' ?>"><?= $r['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran' ?></span></td>
                    <td>
                        <strong><?= esc($r['description']) ?></strong>
                        <?php if ($r['source'] === 'recurring'): ?><div class="small-muted"><?= $r['type'] === 'income' ? 'Pemasukan tetap' : 'Pengeluaran tetap' ?></div><?php endif ?>
                    </td>
                    <td class="transaction-taxonomy-cell">
                        <?php if ($categoryNames): ?>
                            <?php foreach ($categoryNames as $name): ?>
                                <span class="transaction-taxonomy-chip"><?= esc($name) ?></span>
                            <?php endforeach ?>
                        <?php else: ?><span class="small-muted">—</span><?php endif ?>
                    </td>
                    <td class="transaction-taxonomy-cell">
                        <?php if ($subcategoryNames): ?>
                            <?php foreach ($subcategoryNames as $name): ?>
                                <span class="transaction-taxonomy-chip transaction-subcategory-chip"><?= esc($name) ?></span>
                            <?php endforeach ?>
                        <?php else: ?><span class="small-muted">—</span><?php endif ?>
                    </td>
                    <td class="text-nowrap"><?= (int) $r['item_count'] ?> item</td>
                    <td class="text-end fw-bold text-nowrap"><?= saku_rupiah($r['total_amount']) ?></td>
                    <td class="text-end">
                        <div class="d-inline-flex gap-1">
                            <a class="btn-soft" href="<?= saku_url('transaksi/' . $r['id']) ?>" title="Detail"><i class="bi bi-eye"></i></a>
                            <?php if ($r['source'] !== 'recurring'): ?>
                                <a class="btn-soft" href="<?= saku_url('transaksi/' . $r['id'] . '/edit') ?>" title="Edit"><i class="bi bi-pencil"></i></a>
                                <form method="post" action="<?= saku_url('transaksi/' . $r['id'] . '/hapus') ?>" data-konfirmasi="Hapus transaksi ini secara permanen?" data-konfirmasi-teks="Saldo, laporan, dan anggaran akan dihitung ulang." data-konfirmasi-aksi="Ya, hapus">
                                    <?= csrf_field() ?>
                                    <button class="btn-danger-soft" type="submit" title="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                            <?php else: ?>
                                <form method="post" action="<?= saku_url('transaksi/' . $r['id'] . '/batalkan') ?>" data-konfirmasi="Batalkan transaksi tetap ini?" data-konfirmasi-teks="Transaksi dan rinciannya akan dihapus. Jadwal pada Pemasukan Tetap atau Pengeluaran Tetap akan kembali aktif untuk diproses." data-konfirmasi-aksi="Ya, batalkan">
                                    <?= csrf_field() ?>
                                    <button class="btn-danger-soft" type="submit" title="Batalkan transaksi"><i class="bi bi-arrow-counterclockwise"></i> Batalkan</button>
                                </form>
                            <?php endif ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach ?>
            <?php if (!$rows): ?>
                <tr><td colspan="8"><div class="empty-state"><i class="bi bi-receipt"></i>Belum ada transaksi.</div></td></tr>
            <?php endif ?>
            </tbody>
        </table>
    </div>
</div>

<style>
.transaction-taxonomy-cell { min-width: 125px; max-width: 210px; }
.transaction-taxonomy-chip {
    display: inline-block;
    margin: 2px 4px 2px 0;
    padding: 4px 9px;
    border: 1px solid #dbe7f5;
    border-radius: 999px;
    background: #f2f6fc;
    color: #315a88;
    font-size: .78rem;
    line-height: 1.35;
    white-space: normal;
}
.transaction-subcategory-chip {
    border-color: #d8eee8;
    background: #eff9f6;
    color: #267568;
}
</style>
<?= $this->endSection() ?>
