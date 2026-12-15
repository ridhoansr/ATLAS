<?= $this->extend('atlas/layout') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h4 class="mb-1">Rekonsiliasi Saldo</h4><div class="text-muted small">Bandingkan total saldo Saku Baiman dengan total saldo riil dari beberapa bank dan kas.</div></div>
    <a href="<?= site_url('rekening') ?>" class="btn-soft"><i class="bi bi-arrow-left me-1"></i>Kembali ke Rekening</a>
</div>

<?php if (session()->getFlashdata('success')): ?><div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div><?php endif ?>
<?php if (session()->getFlashdata('error')): ?><div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div><?php endif ?>

<?php if ($tableError): ?>
    <div class="alert alert-warning"><strong>Tabel rekonsiliasi belum tersedia.</strong><br>Jalankan file <code>sql/instalasi_rekonsiliasi.sql</code> melalui phpMyAdmin, kemudian muat ulang halaman ini.</div>
<?php else: ?>
<div class="row g-3 mb-3">
    <div class="col-md-6"><div class="card-saku panel h-100"><div class="small-muted">Total saldo menurut aplikasi</div><div class="display-6 fw-bold text-primary mt-1"><?= saku_rupiah($application['total']) ?></div><div class="small-muted mt-2">Kas utama + seluruh rekening terdaftar · Periode perhitungan <?= esc($application['period']) ?></div></div></div>
    <div class="col-md-6"><div class="card-saku panel h-100"><div class="small-muted">Saldo aplikasi terdiri dari</div><div class="d-flex justify-content-between mt-2"><span>Kas utama</span><strong><?= saku_rupiah($application['cash_balance']) ?></strong></div><div class="d-flex justify-content-between mt-2"><span>Seluruh rekening</span><strong><?= saku_rupiah($application['account_balance']) ?></strong></div></div></div>
</div>

<div class="card-saku panel mb-3">
    <div class="panel-head"><div><h5 class="panel-title">Input Saldo Riil</h5><div class="panel-subtitle">Masukkan saldo aktual setiap bank dan kas. Total akan dijumlahkan otomatis.</div></div><span class="badge-soft badge-income">Input manual</span></div>
    <form method="post" action="<?= site_url('rekening/rekonsiliasi/simpan') ?>" id="reconciliationForm">
        <?= csrf_field() ?>
        <div id="realSources" class="row g-3">
            <?php
            $oldNames = old('source_name'); $oldValues = old('real_balance');
            $oldNames = is_array($oldNames) ? $oldNames : [''];
            $oldValues = is_array($oldValues) ? $oldValues : [''];
            foreach ($oldNames as $i => $oldName):
            ?>
            <div class="col-md-6 col-xl-4 real-source">
                <div class="rounded-4 p-3 h-100" style="border:1px solid #e5ebf3;background:#fbfcfe">
                    <div class="d-flex justify-content-between align-items-center mb-2"><label class="form-label mb-0">Sumber saldo riil</label><button type="button" class="btn btn-sm btn-outline-danger remove-source" title="Hapus sumber"><i class="bi bi-trash"></i></button></div>
                    <input type="text" class="form-control mb-2" name="source_name[]" maxlength="60" required placeholder="Contoh: Bank BRI" value="<?= esc((string) $oldName) ?>">
                    <label class="form-label">Saldo aktual (Rp)</label>
                    <input type="number" step="0.01" class="form-control real-amount" name="real_balance[]" required placeholder="Masukkan saldo aktual" value="<?= esc((string) ($oldValues[$i] ?? '')) ?>">
                </div>
            </div>
            <?php endforeach ?>
        </div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
            <button type="button" class="btn-soft" id="addSource"><i class="bi bi-plus-circle me-1"></i>Tambah Bank / Kas</button>
            <div class="text-end"><div class="small-muted">Total saldo riil</div><div class="h4 fw-bold mb-0" id="realTotal">Rp0</div></div>
        </div>
        <div class="mt-3 pt-3" style="border-top:1px solid #e5ebf3"><button type="submit" class="btn-saku" onclick="return confirm('Simpan pemeriksaan ini? Hasil rekonsiliasi sebelumnya akan digantikan.')"><i class="bi bi-check2-circle me-1"></i>Simpan Pemeriksaan</button><div class="small-muted mt-2">Semua sumber saldo wajib diisi. Pemeriksaan baru menggantikan hasil sebelumnya. Penyimpanan tidak mengubah transaksi atau saldo rekening aplikasi.</div></div>
    </form>
</div>

<?php if ($latest): ?>
<div class="card-saku panel">
    <div class="panel-head"><div><h5 class="panel-title">Hasil Rekonsiliasi Terakhir</h5><div class="panel-subtitle">Diperiksa <?= esc($latest['checked_at']) ?> · Saldo aplikasi periode <?= esc($latest['application_period']) ?></div></div><span class="badge-soft <?= $latest['status'] === 'cocok' ? 'badge-income' : 'badge-expense' ?>"><?= $latest['status'] === 'cocok' ? 'Cocok' : 'Terdapat Selisih' ?></span></div>
    <div class="row g-3 mb-3">
        <div class="col-md-4"><div class="small-muted">Total saldo aplikasi</div><div class="h5 fw-bold"><?= saku_rupiah($latest['total_app_balance']) ?></div></div>
        <div class="col-md-4"><div class="small-muted">Total saldo riil</div><div class="h5 fw-bold"><?= saku_rupiah($latest['total_real_balance']) ?></div></div>
        <div class="col-md-4"><div class="small-muted">Selisih (riil − aplikasi)</div><div class="h5 fw-bold <?= (float) $latest['total_difference'] == 0.0 ? 'text-success' : 'text-danger' ?>"><?= saku_rupiah($latest['total_difference']) ?></div></div>
    </div>
    <h6 class="panel-title">Rincian sumber saldo riil</h6>
    <div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>Sumber</th><th class="text-end">Saldo riil</th></tr></thead><tbody><?php foreach ($details as $detail): ?><tr><td><?= esc($detail['source_name']) ?></td><td class="text-end fw-semibold"><?= saku_rupiah($detail['real_balance']) ?></td></tr><?php endforeach ?></tbody><tfoot><tr><th>Total saldo riil</th><th class="text-end"><?= saku_rupiah($latest['total_real_balance']) ?></th></tr></tfoot></table></div>
    <div class="small-muted">Catatan: hasil sebelumnya digantikan saat pemeriksaan baru disimpan. Untuk menjaga audit aktivitas, sistem mencatat tindakan penggantian di Log Aktivitas.</div>
</div>
<?php endif ?>
<?php endif ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(() => {
    const wrap = document.getElementById('realSources');
    if (!wrap) return;
    const total = document.getElementById('realTotal');
    const fmt = new Intl.NumberFormat('id-ID', {style:'currency', currency:'IDR', maximumFractionDigits:0});
    const update = () => {
        let sum = 0;
        wrap.querySelectorAll('.real-amount').forEach(el => { if (el.value.trim() !== '' && Number.isFinite(Number(el.value))) sum += Number(el.value); });
        total.textContent = fmt.format(sum);
    };
    const bind = row => {
        row.querySelector('.remove-source').addEventListener('click', () => { if (wrap.querySelectorAll('.real-source').length > 1) { row.remove(); update(); } else { alert('Minimal satu sumber saldo riil harus tersedia.'); } });
        row.querySelector('.real-amount').addEventListener('input', update);
    };
    wrap.querySelectorAll('.real-source').forEach(bind);
    document.getElementById('addSource').addEventListener('click', () => {
        const col = document.createElement('div'); col.className = 'col-md-6 col-xl-4 real-source';
        col.innerHTML = `<div class="rounded-4 p-3 h-100" style="border:1px solid #e5ebf3;background:#fbfcfe"><div class="d-flex justify-content-between align-items-center mb-2"><label class="form-label mb-0">Sumber saldo riil</label><button type="button" class="btn btn-sm btn-outline-danger remove-source" title="Hapus sumber"><i class="bi bi-trash"></i></button></div><input type="text" class="form-control mb-2" name="source_name[]" maxlength="60" required placeholder="Contoh: Bank BNI"><label class="form-label">Saldo aktual (Rp)</label><input type="number" step="0.01" class="form-control real-amount" name="real_balance[]" required placeholder="Masukkan saldo aktual"></div>`;
        wrap.appendChild(col); bind(col); col.querySelector('input[name="source_name[]"]').focus(); update();
    });
    update();
})();
</script>
<?= $this->endSection() ?>
