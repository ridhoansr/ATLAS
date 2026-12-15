<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<?php
$selectedCategoryId = (int) (old('category_id') ?: ($categories[0]['id'] ?? 0));
$selectedSubcategoryId = (int) (old('subcategory_id') ?: 0);
$subOptions = array_map(static fn ($subcategory) => [
    'id' => (int) $subcategory['id'],
    'category_id' => (int) $subcategory['category_id'],
    'name' => (string) $subcategory['name'],
], $subs);
$initialSubcategories = array_values(array_filter(
    $subs,
    static fn ($subcategory) => (int) $subcategory['category_id'] === $selectedCategoryId
));
?>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card-saku panel h-100">
            <h5 class="panel-title mb-3">Tambah Pengeluaran Tetap</h5>
            <form method="post" action="<?= site_url('pengeluaran-tetap/simpan') ?>">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="recurringTitle">Nama Tagihan</label>
                    <input id="recurringTitle" class="form-control" name="title" maxlength="180" required placeholder="Contoh: SPP" value="<?= esc(old('title') ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="recurringCategory">Kategori</label>
                    <select class="form-select" name="category_id" id="recurringCategory" required <?= empty($categories) ? 'disabled' : '' ?>>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>" <?= $selectedCategoryId === (int) $category['id'] ? 'selected' : '' ?>><?= esc($category['name']) ?></option>
                        <?php endforeach ?>
                    </select>
                    <?php if (empty($categories)): ?>
                        <div class="form-text text-danger">Belum ada kategori pengeluaran aktif.</div>
                    <?php endif ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="recurringSubcategory">Subkategori</label>
                    <select class="form-select" name="subcategory_id" id="recurringSubcategory" required <?= empty($initialSubcategories) ? 'disabled' : '' ?>>
                        <option value=""><?= empty($initialSubcategories) ? 'Belum ada subkategori untuk kategori ini' : 'Pilih subkategori' ?></option>
                        <?php foreach ($initialSubcategories as $subcategory): ?>
                            <option value="<?= (int) $subcategory['id'] ?>" <?= $selectedSubcategoryId === (int) $subcategory['id'] ? 'selected' : '' ?>><?= esc($subcategory['name']) ?></option>
                        <?php endforeach ?>
                    </select>
                    <div class="form-text" id="recurringSubcategoryHint">Daftar subkategori mengikuti kategori yang dipilih.</div>
                </div>
                <div class="row g-2">
                    <div class="col-7">
                        <label class="form-label" for="recurringAmount">Nominal Default</label>
                        <input id="recurringAmount" class="form-control" type="number" min="1" step="1" name="default_amount" value="<?= esc(old('default_amount') ?? '') ?>" required>
                    </div>
                    <div class="col-5">
                        <label class="form-label" for="recurringDueDay">Jatuh Tempo (tanggal)</label>
                        <input id="recurringDueDay" class="form-control" type="number" min="1" max="31" name="due_day" value="<?= esc(old('due_day') ?? '1') ?>" required>
                    </div>
                </div>
                <div class="mt-3">
                    <label class="form-label" for="recurringStartDate">Mulai Berlaku</label>
                    <input id="recurringStartDate" class="form-control" type="date" name="start_date" value="<?= esc(old('start_date') ?? date('Y-m-d')) ?>" required>
                </div>
                <div class="mt-3">
                    <label class="form-label" for="recurringNotes">Keterangan</label>
                    <textarea id="recurringNotes" class="form-control" name="notes" rows="2"><?= esc(old('notes') ?? '') ?></textarea>
                </div>
                <button class="btn-saku mt-3" <?= empty($categories) || empty($subs) ? 'disabled' : '' ?>>
                    <i class="bi bi-plus-lg"></i>Simpan
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card-saku panel h-100">
            <div class="panel-head">
                <div>
                    <h5 class="panel-title">Tagihan Periode <?= esc($period) ?></h5>
                    <div class="panel-subtitle">Tagihan dibuat otomatis setiap bulan sebagai belum dibayar.</div>
                </div>
                <form method="get">
                    <input class="form-control" type="month" name="periode" value="<?= esc($period) ?>" onchange="this.form.submit()" aria-label="Pilih periode tagihan">
                </form>
            </div>

            <?php foreach ($occurrences as $occurrence): ?>
                <div class="border rounded-3 p-3 mb-2">
                    <div class="d-flex justify-content-between gap-2">
                        <div>
                            <strong><?= esc($occurrence['title']) ?></strong>
                            <div class="small-muted">
                                <?= saku_date($occurrence['due_date']) ?> ·
                                <?= esc($occurrence['category_name']) ?> / <?= esc($occurrence['subcategory_name'] ?? '-') ?>
                            </div>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold"><?= saku_rupiah($occurrence['actual_amount'] ?: $occurrence['amount']) ?></div>
                            <?php if ($occurrence['status'] === 'paid'): ?>
                                <span class="badge-soft badge-income">Lunas</span>
                                <form method="post" action="<?= site_url('home/saku-baiman/pengeluaran-tetap/pembayaran/' . $occurrence['id'] . '/batal') ?>" class="mt-2" data-konfirmasi="Batalkan pembayaran <?= esc($occurrence['title'], 'attr') ?>?" data-konfirmasi-teks="Transaksi pengeluaran terkait akan dihapus dan tagihan kembali menjadi Belum Dibayar." data-konfirmasi-aksi="Ya, batalkan pembayaran">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn-danger-soft btn-sm"><i class="bi bi-arrow-counterclockwise"></i> Batalkan Pembayaran</button>
                                </form>
                            <?php elseif ($occurrence['status'] === 'skipped'): ?>
                                <span class="badge-soft badge-muted">Dibatalkan</span>
                            <?php else: ?>
                                <span class="badge-soft badge-expense">Belum Dibayar</span>
                            <?php endif ?>
                        </div>
                    </div>
                    <?php if ($occurrence['status'] === 'unpaid'): ?>
                        <form method="post" action="<?= site_url('pengeluaran-tetap/bayar/' . $occurrence['id']) ?>" class="row g-2 mt-2">
                            <?= csrf_field() ?>
                            <div class="col">
                                <input class="form-control form-control-sm" type="number" name="actual_amount" min="1" step="1" value="<?= esc($occurrence['amount']) ?>" required aria-label="Nominal pembayaran aktual">
                            </div>
                            <div class="col-auto">
                                <button class="btn-saku"><i class="bi bi-check2"></i>Tandai Dibayar</button>
                            </div>
                        </form>
                    <?php endif ?>
                </div>
            <?php endforeach ?>

            <?php if (!$occurrences): ?>
                <div class="empty-state"><i class="bi bi-calendar-check"></i>Belum ada tagihan periode ini.</div>
            <?php endif ?>
        </div>
    </div>
</div>

<div class="card-saku panel mt-3">
    <div class="panel-head">
        <div>
            <h5 class="panel-title">Master Pengeluaran Tetap</h5>
            <div class="panel-subtitle">Edit untuk mengubah tagihan berikutnya. Hapus tidak menghapus transaksi yang sudah dibayar.</div>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-saku align-middle">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Kategori</th>
                    <th>Nominal</th>
                    <th>Jatuh Tempo</th>
                    <th>Status</th>
                    <th style="min-width: 225px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($masters as $master): ?>
                    <tr>
                        <td class="fw-bold"><?= esc($master['title']) ?></td>
                        <td><?= esc($master['category_name'] . ' / ' . ($master['subcategory_name'] ?? '-')) ?></td>
                        <td class="text-nowrap"><?= saku_rupiah($master['default_amount']) ?></td>
                        <td class="text-nowrap">Tanggal <?= (int) $master['due_day'] ?></td>
                        <td>
                            <?= (int) $master['is_active']
                                ? '<span class="badge-soft badge-income">Aktif</span>'
                                : '<span class="badge-soft badge-muted">Nonaktif</span>' ?>
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    class="btn-soft js-edit-recurring"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editRecurringModal"
                                    data-id="<?= (int) $master['id'] ?>"
                                    data-title="<?= esc($master['title'], 'attr') ?>"
                                    data-category="<?= (int) $master['category_id'] ?>"
                                    data-subcategory="<?= (int) $master['subcategory_id'] ?>"
                                    data-amount="<?= esc($master['default_amount'], 'attr') ?>"
                                    data-day="<?= (int) $master['due_day'] ?>"
                                    data-notes="<?= esc($master['notes'] ?? '', 'attr') ?>"
                                >
                                    <i class="bi bi-pencil-square"></i>Edit
                                </button>

                                <form method="post" action="<?= site_url('pengeluaran-tetap/' . $master['id'] . '/status') ?>">
                                    <?= csrf_field() ?>
                                    <button class="btn-soft" type="submit">
                                        <i class="bi bi-power"></i><?= (int) $master['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                                    </button>
                                </form>

                                <form
                                    method="post"
                                    action="<?= site_url('pengeluaran-tetap/' . $master['id'] . '/hapus') ?>"
                                    data-confirm="Hapus master <?= esc($master['title'], 'attr') ?>? Transaksi yang sudah dibayar tetap tersimpan. Tagihan yang belum dibayar akan dibatalkan."
                                >
                                    <?= csrf_field() ?>
                                    <button class="btn-danger-soft" type="submit">
                                        <i class="bi bi-trash3"></i>Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach ?>
                <?php if (!$masters): ?>
                    <tr><td colspan="6"><div class="empty-state"><i class="bi bi-calendar2-check"></i>Belum ada master pengeluaran tetap.</div></td></tr>
                <?php endif ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Edit Master Pengeluaran Tetap -->
<div class="modal fade" id="editRecurringModal" tabindex="-1" aria-labelledby="editRecurringModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0" style="border-radius:18px;overflow:hidden">
            <form method="post" id="editRecurringForm" action="">
                <?= csrf_field() ?>
                <div class="modal-header border-0 pb-0">
                    <div>
                        <h5 class="modal-title panel-title" id="editRecurringModalLabel">Edit Pengeluaran Tetap</h5>
                        <div class="panel-subtitle">Perubahan berlaku untuk tagihan yang belum dibayar.</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="editRecurringTitle">Nama Tagihan</label>
                        <input class="form-control" id="editRecurringTitle" name="title" maxlength="180" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="editRecurringCategory">Kategori</label>
                        <select class="form-select" id="editRecurringCategory" name="category_id" required>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= (int) $category['id'] ?>"><?= esc($category['name']) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="editRecurringSubcategory">Subkategori</label>
                        <select class="form-select" id="editRecurringSubcategory" name="subcategory_id" required>
                            <option value="">Pilih subkategori</option>
                        </select>
                        <div class="form-text" id="editRecurringSubcategoryHint">Subkategori mengikuti kategori yang dipilih.</div>
                    </div>
                    <div class="row g-2">
                        <div class="col-7">
                            <label class="form-label" for="editRecurringAmount">Nominal Default</label>
                            <input class="form-control" type="number" id="editRecurringAmount" name="default_amount" min="1" step="1" required>
                        </div>
                        <div class="col-5">
                            <label class="form-label" for="editRecurringDueDay">Jatuh Tempo (tanggal)</label>
                            <input class="form-control" type="number" id="editRecurringDueDay" name="due_day" min="1" max="31" required>
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label" for="editRecurringNotes">Keterangan</label>
                        <textarea class="form-control" id="editRecurringNotes" name="notes" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn-soft" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn-saku"><i class="bi bi-check2-circle"></i>Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(() => {
    const allSubcategories = <?= json_encode($subOptions, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    function fillSubcategories(select, categoryId, selectedId, hint) {
        if (!select) return;
        const matching = allSubcategories.filter(item => String(item.category_id) === String(categoryId));
        select.replaceChildren();

        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = matching.length ? 'Pilih subkategori' : 'Belum ada subkategori untuk kategori ini';
        select.appendChild(placeholder);

        matching.forEach(item => {
            const option = document.createElement('option');
            option.value = String(item.id);
            option.textContent = item.name;
            if (String(item.id) === String(selectedId)) option.selected = true;
            select.appendChild(option);
        });

        select.disabled = matching.length === 0;
        if (hint) {
            hint.textContent = matching.length
                ? `${matching.length} subkategori tersedia untuk kategori ini.`
                : 'Tambahkan subkategori aktif melalui menu Kategori terlebih dahulu.';
        }
    }

    const addCategory = document.getElementById('recurringCategory');
    const addSubcategory = document.getElementById('recurringSubcategory');
    const addHint = document.getElementById('recurringSubcategoryHint');

    if (addCategory && addSubcategory) {
        const initiallySelected = <?= json_encode((string) $selectedSubcategoryId) ?>;
        fillSubcategories(addSubcategory, addCategory.value, initiallySelected, addHint);
        addCategory.addEventListener('change', () => fillSubcategories(addSubcategory, addCategory.value, '', addHint));
    }

    const editForm = document.getElementById('editRecurringForm');
    const editTitle = document.getElementById('editRecurringTitle');
    const editCategory = document.getElementById('editRecurringCategory');
    const editSubcategory = document.getElementById('editRecurringSubcategory');
    const editAmount = document.getElementById('editRecurringAmount');
    const editDueDay = document.getElementById('editRecurringDueDay');
    const editNotes = document.getElementById('editRecurringNotes');
    const editHint = document.getElementById('editRecurringSubcategoryHint');

    document.querySelectorAll('.js-edit-recurring').forEach(button => {
        button.addEventListener('click', () => {
            const data = button.dataset;
            editForm.action = `<?= site_url('pengeluaran-tetap') ?>/${encodeURIComponent(data.id)}/ubah`;
            editTitle.value = data.title || '';
            editCategory.value = data.category || '';
            editAmount.value = data.amount || '';
            editDueDay.value = data.day || '1';
            editNotes.value = data.notes || '';
            fillSubcategories(editSubcategory, editCategory.value, data.subcategory || '', editHint);
        });
    });

    if (editCategory) {
        editCategory.addEventListener('change', () => fillSubcategories(editSubcategory, editCategory.value, '', editHint));
    }
})();
</script>

<?= $this->endSection() ?>
