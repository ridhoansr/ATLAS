<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<style>
    .saldo-section{border:1px solid #e5ebf3;border-radius:18px;background:#fff;padding:20px}
    .saldo-section-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:18px}
    .saldo-section-title{font-weight:800;color:#183452;margin:0;font-size:1.08rem}
    .saldo-section-subtitle{color:#7b8795;font-size:.88rem;margin-top:4px}
    .saldo-item{border:1px solid #e5ebf3;background:#fbfcfe;border-radius:16px;padding:16px;height:100%}
    .saldo-item label{font-size:.82rem;font-weight:700;color:#657181}
    .saldo-total{border-radius:14px;padding:14px 16px;background:#f1f5fa;border:1px solid #e4ebf3}
    .saldo-total small{display:block;color:#718096;font-weight:600}
    .saldo-total strong{display:block;color:#183d66;font-size:1.25rem;font-variant-numeric:tabular-nums;margin-top:3px}
    .rekonsiliasi-box{border-radius:18px;padding:22px;background:linear-gradient(120deg,#102b52,#1e5482);color:white}
    .rekonsiliasi-box .muted{color:#d5e2f0}
    .rekonsiliasi-box .difference{font-size:clamp(1.7rem,4vw,2.4rem);font-weight:800;font-variant-numeric:tabular-nums}
    .saldo-divider{border:0;border-top:1px solid #e8edf3;margin:22px 0}
</style>

<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
    <div>
        <h4 class="mb-1 fw-bold" style="color:#183452">Rekonsiliasi Saldo</h4>
        <div class="text-muted small">Bandingkan total saldo aplikasi dengan saldo riil seluruh rekening dan tempat penyimpanan.</div>
    </div>
    <span class="badge rounded-pill text-bg-light border px-3 py-2"><i class="bi bi-arrow-repeat me-1"></i>Selisih dihitung realtime</span>
</div>

<form method="post" action="<?= site_url('home/saku-baiman/rekening/rekonsiliasi') ?>" id="rekonsiliasiForm">
    <?= csrf_field() ?>

    <section class="saldo-section mb-4">
        <div class="saldo-section-head">
            <div>
                <h5 class="saldo-section-title"><i class="bi bi-wallet2 me-2"></i>Saldo Aplikasi</h5>
                <div class="saldo-section-subtitle">Data dari Saku Baiman. Perhitungan saldo berjalan berasal dari transaksi aplikasi, sedangkan daftar rekening dapat dikelola di bawah.</div>
            </div>
            <span class="badge rounded-pill text-bg-primary-subtle text-primary-emphasis px-3 py-2">Data Saku Baiman</span>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6 col-xl-4">
                <div class="saldo-total h-100">
                    <small>Sisa Saldo Berjalan (otomatis)</small>
                    <strong><?= saku_rupiah($summary['balance']) ?></strong>
                    <div class="small text-muted mt-1">Periode <?= esc($summary['period']) ?></div>
                </div>
            </div>
            <div class="col-md-6 col-xl-4">
                <div class="saldo-total h-100">
                    <small>Total Saldo Aplikasi</small>
                    <strong id="appTotalDisplay"><?= saku_rupiah($totalApp) ?></strong>
                    <div class="small text-muted mt-1">Sisa saldo berjalan + seluruh field di bawah</div>
                </div>
            </div>
        </div>

        <div class="saldo-section-head mb-3">
            <div>
                <h6 class="fw-bold mb-1">Daftar Rekening / Tempat Penyimpanan</h6>
                <div class="saldo-section-subtitle">Sama seperti pengaturan saldo aplikasi yang sudah digunakan sebelumnya.</div>
            </div>
            <button type="button" class="btn-soft" id="addAppField"><i class="bi bi-plus-circle me-1"></i>Tambah Field</button>
        </div>

        <div id="appFields" class="row g-3">
            <?php foreach ($accounts as $account): ?>
                <div class="col-md-6 col-xl-4 saldo-field">
                    <div class="saldo-item">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <label class="mb-0">Nama Rekening</label>
                            <button type="button" class="btn btn-sm btn-outline-danger remove-field" title="Hapus field"><i class="bi bi-trash"></i></button>
                        </div>
                        <input type="text" class="form-control mb-2 saldo-name" name="app_name[]" value="<?= esc($account['name']) ?>" maxlength="40" required placeholder="Nama rekening/tempat">
                        <label class="mb-2">Saldo (Rp)</label>
                        <input type="number" step="0.01" class="form-control saldo-value app-value" name="app_value[]" value="<?= esc((string) $account['balance']) ?>" required>
                    </div>
                </div>
            <?php endforeach ?>
        </div>
    </section>

    <section class="saldo-section mb-4">
        <div class="saldo-section-head">
            <div>
                <h5 class="saldo-section-title"><i class="bi bi-bank me-2"></i>Saldo Riil di Bank / Tempat Penyimpanan</h5>
                <div class="saldo-section-subtitle">Masukkan saldo aktual berdasarkan rekening bank, uang tunai, atau tempat penyimpanan lainnya. Data tersimpan terpisah di database.</div>
            </div>
            <span class="badge rounded-pill text-bg-success-subtle text-success-emphasis px-3 py-2">Data riil / manual</span>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6 col-xl-4">
                <div class="saldo-total">
                    <small>Total Saldo Riil</small>
                    <strong id="realTotalDisplay"><?= saku_rupiah($totalReal) ?></strong>
                    <div class="small text-muted mt-1">Jumlah seluruh field saldo riil di bawah</div>
                </div>
            </div>
        </div>

        <div class="saldo-section-head mb-3">
            <div>
                <h6 class="fw-bold mb-1">Daftar Saldo Riil</h6>
                <div class="saldo-section-subtitle">Bisa menambah, mengubah nama, mengubah nominal, atau menghapus field.</div>
            </div>
            <button type="button" class="btn-soft" id="addRealField"><i class="bi bi-plus-circle me-1"></i>Tambah Field</button>
        </div>

        <div id="realFields" class="row g-3">
            <?php foreach ($realAccounts as $account): ?>
                <div class="col-md-6 col-xl-4 saldo-field">
                    <div class="saldo-item">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <label class="mb-0">Nama Rekening / Tempat</label>
                            <button type="button" class="btn btn-sm btn-outline-danger remove-field" title="Hapus field"><i class="bi bi-trash"></i></button>
                        </div>
                        <input type="text" class="form-control mb-2 saldo-name" name="real_name[]" value="<?= esc($account['name']) ?>" maxlength="40" required placeholder="Contoh: BRI, BCA, Cash">
                        <label class="mb-2">Saldo (Rp)</label>
                        <input type="number" step="0.01" class="form-control saldo-value real-value" name="real_value[]" value="<?= esc((string) $account['balance']) ?>" required>
                    </div>
                </div>
            <?php endforeach ?>
        </div>
    </section>

    <section class="rekonsiliasi-box mb-3">
        <div class="d-flex align-items-start justify-content-between flex-wrap gap-3">
            <div>
                <div class="small text-uppercase muted fw-semibold" style="letter-spacing:1px">Hasil Rekonsiliasi Saldo</div>
                <div class="difference mt-2" id="differenceDisplay"><?= saku_rupiah($totalDifference) ?></div>
                <div class="mt-2" id="statusDisplay">
                    <?php if (abs($totalDifference) < 0.005): ?>
                        <span class="badge bg-success">Cocok</span>
                    <?php elseif ($totalDifference > 0): ?>
                        <span class="badge bg-warning text-dark">Saldo riil lebih besar</span>
                    <?php else: ?>
                        <span class="badge bg-danger">Saldo riil lebih kecil</span>
                    <?php endif ?>
                </div>
                <div class="small muted mt-2" id="differenceDescription">Selisih = Total Saldo Riil 6Ó1 Total Saldo Aplikasi</div>
            </div>
            <div class="text-end">
                <div class="small muted">Total Saldo Aplikasi</div>
                <div class="fw-bold fs-5" id="appTotalSummary"><?= saku_rupiah($totalApp) ?></div>
                <div class="small muted mt-2">Total Saldo Riil</div>
                <div class="fw-bold fs-5" id="realTotalSummary"><?= saku_rupiah($totalReal) ?></div>
            </div>
        </div>
    </section>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 rounded-4" style="background:#f7f9fc;border:1px solid #e5ebf3">
        <div class="small text-muted"><i class="bi bi-cloud-check me-1"></i>Perubahan nama dan saldo disimpan otomatis tanpa memuat ulang halaman.</div>
        <div id="saveStatus" class="small fw-semibold text-secondary" role="status" aria-live="polite">Data tersimpan.</div>
    </div>
</form>

<script>
(() => {
    const appFields = document.getElementById('appFields');
    const realFields = document.getElementById('realFields');
    const openingBalance = <?= json_encode((float) $summary['balance']) ?>;
    const money = new Intl.NumberFormat('id-ID', {style:'currency', currency:'IDR', maximumFractionDigits:0});

    const rupiah = value => money.format(Number.isFinite(value) ? value : 0);
    const sumFields = (container, selector) => {
        let total = 0;
        container.querySelectorAll(selector).forEach(input => {
            const value = Number(input.value);
            if (Number.isFinite(value)) total += value;
        });
        return total;
    };

    function updateReconciliation() {
        const appTotal = openingBalance + sumFields(appFields, '.app-value');
        const realTotal = sumFields(realFields, '.real-value');
        const difference = realTotal - appTotal;

        document.getElementById('appTotalDisplay').textContent = rupiah(appTotal);
        document.getElementById('realTotalDisplay').textContent = rupiah(realTotal);
        document.getElementById('appTotalSummary').textContent = rupiah(appTotal);
        document.getElementById('realTotalSummary').textContent = rupiah(realTotal);
        document.getElementById('differenceDisplay').textContent = rupiah(difference);

        const status = document.getElementById('statusDisplay');
        if (Math.abs(difference) < 0.005) {
            status.innerHTML = '<span class="badge bg-success">Cocok</span>';
        } else if (difference > 0) {
            status.innerHTML = '<span class="badge bg-warning text-dark">Saldo riil lebih besar</span>';
        } else {
            status.innerHTML = '<span class="badge bg-danger">Saldo riil lebih kecil</span>';
        }
    }

    let saveTimer = null;
    let saving = false;
    let saveAgain = false;
    const form = document.getElementById('rekonsiliasiForm');
    const saveStatus = document.getElementById('saveStatus');

    function setSaveStatus(message, state = 'secondary') {
        saveStatus.textContent = message;
        saveStatus.className = 'small fw-semibold text-' + state;
    }

    function dataValid() {
        for (const container of [appFields, realFields]) {
            const rows = container.querySelectorAll('.saldo-field');
            if (!rows.length || rows.length > 30) return false;
            for (const row of rows) {
                const name = row.querySelector('.saldo-name')?.value.trim();
                const value = row.querySelector('.saldo-value')?.value.trim();
                if (!name || value === '' || !Number.isFinite(Number(value))) return false;
            }
        }
        return true;
    }

    function jadwalkanSimpan() {
        window.clearTimeout(saveTimer);
        setSaveStatus('Ada perubahan, menunggu penyimpanan...', 'warning');
        saveTimer = window.setTimeout(simpanOtomatis, 800);
    }

    async function simpanOtomatis() {
        if (!dataValid()) {
            setSaveStatus('Lengkapi nama dan saldo setiap field untuk menyimpan.', 'warning');
            return;
        }
        if (saving) {
            saveAgain = true;
            return;
        }

        saving = true;
        setSaveStatus('Menyimpan...', 'primary');
        try {
            const namaToken = document.querySelector('meta[name="csrf-name"]')?.content;
            const hashToken = document.querySelector('meta[name="csrf-hash"]')?.content;
            const data = new FormData(form);
            if (namaToken && hashToken) data.set(namaToken, hashToken);

            const response = await fetch(form.action, {
                method: 'POST',
                body: data,
                headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}
            });
            const hasil = await response.json();
            if (hasil.csrf_hash && namaToken) {
                document.querySelector('meta[name="csrf-hash"]').content = hasil.csrf_hash;
                const inputToken = form.querySelector('input[name="' + namaToken + '"]');
                if (inputToken) inputToken.value = hasil.csrf_hash;
            }
            if (!response.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Penyimpanan gagal.');
            setSaveStatus('Tersimpan otomatis.', 'success');
        } catch (error) {
            setSaveStatus(error.message || 'Gagal menyimpan. Periksa koneksi lalu ubah data untuk mencoba kembali.', 'danger');
        } finally {
            saving = false;
            if (saveAgain) {
                saveAgain = false;
                simpanOtomatis();
            }
        }
    }

    function bindRows(container) {
        container.querySelectorAll('.saldo-field').forEach(row => {
            row.querySelector('.remove-field').addEventListener('click', () => {
                row.remove();
                updateReconciliation();
                jadwalkanSimpan();
            });
            row.querySelectorAll('.saldo-value, .saldo-name').forEach(input => {
                input.addEventListener('input', () => {
                    updateReconciliation();
                    jadwalkanSimpan();
                });
            });
        });
    }

    function addField(container, type) {
        if (container.querySelectorAll('.saldo-field').length >= 30) {
            setSaveStatus('Maksimal 30 field untuk setiap bagian.', 'warning');
            return;
        }
        const isApp = type === 'app';
        const name = isApp ? 'app_name[]' : 'real_name[]';
        const value = isApp ? 'app_value[]' : 'real_value[]';
        const valueClass = isApp ? 'app-value' : 'real-value';
        const placeholder = isApp ? 'Nama rekening/tempat' : 'Contoh: BRI, BCA, Cash';
        const col = document.createElement('div');
        col.className = 'col-md-6 col-xl-4 saldo-field';
        col.innerHTML = `
            <div class="saldo-item">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <label class="mb-0">Nama Rekening / Tempat</label>
                    <button type="button" class="btn btn-sm btn-outline-danger remove-field" title="Hapus field"><i class="bi bi-trash"></i></button>
                </div>
                <input type="text" class="form-control mb-2 saldo-name" name="${name}" maxlength="40" required placeholder="${placeholder}">
                <label class="mb-2">Saldo (Rp)</label>
                <input type="number" step="0.01" class="form-control saldo-value ${valueClass}" name="${value}" value="0" required>
            </div>`;
        container.appendChild(col);
        bindRows(container);
        col.querySelector('.saldo-name').focus();
        updateReconciliation();
        setSaveStatus('Isi nama rekening agar field baru dapat disimpan.', 'warning');
    }

    bindRows(appFields);
    bindRows(realFields);
    document.getElementById('addAppField').addEventListener('click', () => addField(appFields, 'app'));
    document.getElementById('addRealField').addEventListener('click', () => addField(realFields, 'real'));
    form.addEventListener('submit', event => {
        event.preventDefault();
        simpanOtomatis();
    });
    updateReconciliation();
            });
            row.querySelectorAll('.saldo-value, .saldo-name').forEach(input => {
                input.addEventListener('input', updateReconciliation);
            });
        });
    }

    function addField(container, type) {
        if (container.querySelectorAll('.saldo-field').length >= 30) {
            alert('Maksimal 30 field untuk setiap section.');
            return;
        }
        const isApp = type === 'app';
        const name = isApp ? 'app_name[]' : 'real_name[]';
        const value = isApp ? 'app_value[]' : 'real_value[]';
        const valueClass = isApp ? 'app-value' : 'real-value';
        const placeholder = isApp ? 'Nama rekening/tempat' : 'Contoh: BRI, BCA, Cash';
        const col = document.createElement('div');
        col.className = 'col-md-6 col-xl-4 saldo-field';
        col.innerHTML = `
            <div class="saldo-item">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <label class="mb-0">Nama Rekening / Tempat</label>
                    <button type="button" class="btn btn-sm btn-outline-danger remove-field" title="Hapus field"><i class="bi bi-trash"></i></button>
                </div>
                <input type="text" class="form-control mb-2 saldo-name" name="${name}" maxlength="40" required placeholder="${placeholder}">
                <label class="mb-2">Saldo (Rp)</label>
                <input type="number" step="0.01" class="form-control saldo-value ${valueClass}" name="${value}" value="0" required>
            </div>`;
        container.appendChild(col);
        col.querySelector('.remove-field').addEventListener('click', () => { col.remove(); updateReconciliation(); });
        col.querySelectorAll('.saldo-value, .saldo-name').forEach(input => input.addEventListener('input', updateReconciliation));
        col.querySelector('.saldo-name').focus();
        updateReconciliation();
    }

    bindRows(appFields);
    bindRows(realFields);
    document.getElementById('addAppField').addEventListener('click', () => addField(appFields, 'app'));
    document.getElementById('addRealField').addEventListener('click', () => addField(realFields, 'real'));
    document.getElementById('rekonsiliasiForm').addEventListener('submit', event => {
        if (!appFields.querySelector('.saldo-field') || !realFields.querySelector('.saldo-field')) {
            event.preventDefault();
            alert('Setiap section minimal harus memiliki satu field rekening/tempat penyimpanan.');
        }
    });
    updateReconciliation();
})();
</script>
<?= $this->endSection() ?>
