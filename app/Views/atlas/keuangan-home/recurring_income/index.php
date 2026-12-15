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
            <div class="panel-head">
                <div>
                    <h5 class="panel-title mb-1"><i class="bi bi-calendar-plus me-2 text-success"></i>Tambah Pemasukan Tetap</h5>
                    <div class="panel-subtitle">Buat jadwal pemasukan yang berulang setiap bulan.</div>
                </div>
            </div>
            <form method="post" action="<?= site_url('home/saku-baiman/pemasukan-tetap') ?>">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="recurringIncomeTitle">Nama Pemasukan</label>
                    <input id="recurringIncomeTitle" class="form-control" name="title" maxlength="180" required placeholder="Contoh: Gaji Bulanan" value="<?= esc(old('title') ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="recurringIncomeCategory">Kategori Pemasukan</label>
                    <select class="form-select" name="category_id" id="recurringIncomeCategory" required <?= empty($categories) ? 'disabled' : '' ?>>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>" <?= $selectedCategoryId === (int) $category['id'] ? 'selected' : '' ?>><?= esc($category['name']) ?></option>
                        <?php endforeach ?>
                    </select>
                    <?php if (empty($categories)): ?>
                        <div class="form-text text-danger">Belum ada kategori pemasukan aktif. Tambahkan melalui menu Kategori.</div>
                    <?php endif ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="recurringIncomeSubcategory">Subkategori</label>
                    <select class="form-select" name="subcategory_id" id="recurringIncomeSubcategory" required <?= empty($initialSubcategories) ? 'disabled' : '' ?>>
                        <option value=""><?= empty($initialSubcategories) ? 'Belum ada subkategori untuk kategori ini' : 'Pilih subkategori' ?></option>
                        <?php foreach ($initialSubcategories as $subcategory): ?>
                            <option value="<?= (int) $subcategory['id'] ?>" <?= $selectedSubcategoryId === (int) $subcategory['id'] ? 'selected' : '' ?>><?= esc($subcategory['name']) ?></option>
                        <?php endforeach ?>
                    </select>
                    <div class="form-text" id="recurringIncomeSubcategoryHint">Daftar subkategori mengikuti kategori pemasukan yang dipilih.</div>
                </div>
                <div class="row g-2">
                    <div class="col-7">
                        <label class="form-label" for="recurringIncomeAmount">Nominal Default</label>
                        <input id="recurringIncomeAmount" class="form-control" type="number" min="1" step="1" name="default_amount" value="<?= esc(old('default_amount') ?? '') ?>" required placeholder="Contoh: 5000000">
                    </div>
                    <div class="col-5">
                        <label class="form-label" for="recurringIncomeDueDay">Tanggal Diterima</label>
                        <input id="recurringIncomeDueDay" class="form-control" type="number" min="1" max="31" name="due_day" value="<?= esc(old('due_day') ?? '1') ?>" required>
                    </div>
                </div>
                <div class="mt-3">
                    <label class="form-label" for="recurringIncomeStartDate">Mulai Berlaku</label>
                    <input id="recurringIncomeStartDate" class="form-control" type="date" name="start_date" value="<?= esc(old('start_date') ?? date('Y-m-d')) ?>" required>
                </div>
                <div class="mt-3">
                    <label class="form-label" for="recurringIncomeNotes">Keterangan</label>
                    <textarea id="recurringIncomeNotes" class="form-control" name="notes" rows="2" placeholder="Keterangan tambahan (opsional)"><?= esc(old('notes') ?? '') ?></textarea>
                </div>
                <button class="btn-saku mt-3" <?= empty($categories) || empty($subs) ? 'disabled' : '' ?>>
                    <i class="bi bi-plus-lg"></i>Simpan Pemasukan Tetap
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card-saku panel h-100">
            <div class="panel-head flex-wrap">
                <div>
                    <h5 class="panel-title">Penerimaan Periode <?= esc($period) ?></h5>
                    <div class="panel-subtitle">Jadwal dibuat otomatis setiap bulan. Konfirmasi hanya setelah uang benar-benar diterima.</div>
                </div>
                <form method="get" class="filter-row">
                    <input class="form-control" type="month" name="periode" value="<?= esc($period) ?>" onchange="this.form.submit()" aria-label="Pilih periode pemasukan">
                </form>
            </div>

            <?php foreach ($occurrences as $occurrence): ?>
                <div class="border rounded-3 p-3 mb-2" style="border-color:#e6edf4!important;background:linear-gradient(120deg,#fff,#fbfefc)">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div class="min-w-0">
                            <strong><?= esc($occurrence['title']) ?></strong>
                            <div class="small-muted mt-1">
                                <i class="bi bi-calendar-event me-1"></i><?= saku_date($occurrence['due_date']) ?>
                                <span class="mx-1">·</span><?= esc($occurrence['category_name']) ?> / <?= esc($occurrence['subcategory_name'] ?? '-') ?>
                            </div>
                        </div>
                        <div class="text-end flex-shrink-0">
                            <div class="fw-bold text-success"><?= saku_rupiah($occurrence['actual_amount'] !== null ? $occurrence['actual_amount'] : $occurrence['amount']) ?></div>
                            <?php if ($occurrence['status'] === 'received'): ?>
                                <span class="badge-soft badge-income">Sudah Diterima</span>
                            <?php elseif ($occurrence['status'] === 'skipped'): ?>
                                <span class="badge-soft badge-muted">Dibatalkan</span>
                            <?php else: ?>
                                <span class="badge-soft badge-expense">Belum Diterima</span>
                            <?php endif ?>
                        </div>
                    </div>
                    <?php if ($occurrence['status'] === 'pending'): ?>
                        <form method="post" action="<?= site_url('home/saku-baiman/pemasukan-tetap/penerimaan/' . $occurrence['id']) ?>" class="row g-2 mt-2 align-items-center" data-konfirmasi="Konfirmasi penerimaan pemasukan?" data-konfirmasi-teks="Jadwal akan ditandai sudah diterima dan transaksi pemasukan akan dibuat." data-konfirmasi-aksi="Ya, tandai diterima">
                            <?= csrf_field() ?>
                            <div class="col">
                                <label class="visually-hidden" for="actualIncome<?= (int) $occurrence['id'] ?>">Nominal yang diterima</label>
                                <input id="actualIncome<?= (int) $occurrence['id'] ?>" class="form-control form-control-sm" type="number" name="actual_amount" min="1" step="1" value="<?= esc($occurrence['amount']) ?>" required>
                            </div>
                            <div class="col-auto">
                                <button class="btn-saku" type="submit"><i class="bi bi-check2-circle"></i>Tandai Diterima</button>
                            </div>
                        </form>
                    <?php elseif ($occurrence['status'] === 'received' && !empty($occurrence['transaction_id'])): ?>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
                            <div class="small-muted"><i class="bi bi-check-circle-fill text-success me-1"></i>Sudah masuk ke Transaksi (ID #<?= (int) $occurrence['transaction_id'] ?>).</div>
                            <form method="post" action="<?= site_url('home/saku-baiman/pemasukan-tetap/penerimaan/' . $occurrence['id'] . '/batal') ?>"
                                data-konfirmasi="Batalkan penerimaan ini?"
                                data-konfirmasi-teks="Transaksi pemasukan dan rinciannya akan dihapus. Jadwal akan kembali menjadi Belum Diterima."
                                data-konfirmasi-aksi="Ya, batalkan penerimaan">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn-danger-soft btn-sm"><i class="bi bi-arrow-counterclockwise"></i> Batalkan Penerimaan</button>
                            </form>
                        </div>
                    <?php endif ?>
                </div>
            <?php endforeach ?>

            <?php if (!$occurrences): ?>
                <div class="empty-state"><i class="bi bi-calendar2-week"></i>Belum ada jadwal pemasukan untuk periode ini.</div>
            <?php endif ?>
        </div>
    </div>
</div>

<div class="card-saku panel mt-3">
    <div class="panel-head flex-wrap">
        <div>
            <h5 class="panel-title">Master Pemasukan Tetap</h5>
            <div class="panel-subtitle">Edit nominal untuk jadwal yang belum diterima. Riwayat penerimaan sebelumnya tidak berubah.</div>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-saku align-middle">
            <thead>
                <tr>
                    <th>Nama Pemasukan</th>
                    <th>Kategori / Subkategori</th>
                    <th>Nominal Default</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th style="min-width:225px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($masters as $master): ?>
                    <tr>
                        <td class="fw-bold"><?= esc($master['title']) ?></td>
                        <td><?= esc($master['category_name'] . ' / ' . ($master['subcategory_name'] ?? '-')) ?></td>
                        <td class="text-nowrap fw-semibold text-success"><?= saku_rupiah($master['default_amount']) ?></td>
                        <td class="text-nowrap">Tanggal <?= (int) $master['due_day'] ?></td>
                        <td>
                            <?= (int) $master['is_active']
                                ? '<span class="badge-soft badge-income">Aktif</span>'
                                : '<span class="badge-soft badge-muted">Nonaktif</span>' ?>
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn-soft js-edit-recurring-income"
                                    data-bs-toggle="modal" data-bs-target="#editRecurringIncomeModal"
                                    data-id="<?= (int) $master['id'] ?>"
                                    data-title="<?= esc($master['title'], 'attr') ?>"
                                    data-category="<?= (int) $master['category_id'] ?>"
                                    data-subcategory="<?= (int) $master['subcategory_id'] ?>"
                                    data-amount="<?= esc($master['default_amount'], 'attr') ?>"
                                    data-day="<?= (int) $master['due_day'] ?>"
                                    data-notes="<?= esc($master['notes'] ?? '', 'attr') ?>">
                                    <i class="bi bi-pencil-square"></i>Edit
                                </button>
                                <form method="post" action="<?= site_url('home/saku-baiman/pemasukan-tetap/' . $master['id'] . '/status') ?>">
                                    <?= csrf_field() ?>
                                    <button class="btn-soft" type="submit"><i class="bi bi-power"></i><?= (int) $master['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                                </form>
                                <form method="post" action="<?= site_url('home/saku-baiman/pemasukan-tetap/' . $master['id'] . '/hapus') ?>"
                                    data-konfirmasi="Hapus pemasukan tetap ini?" data-konfirmasi-teks="Penerimaan yang sudah dicatat tetap menjadi transaksi. Jadwal yang belum diterima akan dibatalkan." data-konfirmasi-aksi="Ya, hapus pemasukan">
                                    <?= csrf_field() ?>
                                    <button class="btn-danger-soft" type="submit"><i class="bi bi-trash3"></i>Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach ?>
                <?php if (!$masters): ?>
                    <tr><td colspan="6"><div class="empty-state"><i class="bi bi-calendar2-plus"></i>Belum ada master pemasukan tetap.</div></td></tr>
                <?php endif ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="editRecurringIncomeModal" tabindex="-1" aria-labelledby="editRecurringIncomeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0" style="border-radius:18px;overflow:hidden">
            <form method="post" id="editRecurringIncomeForm" action="">
                <?= csrf_field() ?>
                <div class="modal-header border-0 pb-0">
                    <div>
                        <h5 class="modal-title panel-title" id="editRecurringIncomeModalLabel">Edit Pemasukan Tetap</h5>
                        <div class="panel-subtitle">Perubahan berlaku untuk jadwal yang belum diterima.</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="editRecurringIncomeTitle">Nama Pemasukan</label>
                        <input class="form-control" id="editRecurringIncomeTitle" name="title" maxlength="180" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="editRecurringIncomeCategory">Kategori</label>
                        <select class="form-select" id="editRecurringIncomeCategory" name="category_id" required>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= (int) $category['id'] ?>"><?= esc($category['name']) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="editRecurringIncomeSubcategory">Subkategori</label>
                        <select class="form-select" id="editRecurringIncomeSubcategory" name="subcategory_id" required><option value="">Pilih subkategori</option></select>
                        <div class="form-text" id="editRecurringIncomeSubcategoryHint">Subkategori mengikuti kategori yang dipilih.</div>
                    </div>
                    <div class="row g-2">
                        <div class="col-7">
                            <label class="form-label" for="editRecurringIncomeAmount">Nominal Default</label>
                            <input class="form-control" type="number" id="editRecurringIncomeAmount" name="default_amount" min="1" step="1" required>
                        </div>
                        <div class="col-5">
                            <label class="form-label" for="editRecurringIncomeDueDay">Tanggal Diterima</label>
                            <input class="form-control" type="number" id="editRecurringIncomeDueDay" name="due_day" min="1" max="31" required>
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label" for="editRecurringIncomeNotes">Keterangan</label>
                        <textarea class="form-control" id="editRecurringIncomeNotes" name="notes" rows="2"></textarea>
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
        const matches = allSubcategories.filter(item => String(item.category_id) === String(categoryId));
        select.replaceChildren();
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = matches.length ? 'Pilih subkategori' : 'Belum ada subkategori untuk kategori ini';
        select.appendChild(placeholder);
        matches.forEach(item => {
            const option = document.createElement('option');
            option.value = String(item.id);
            option.textContent = item.name;
            if (String(item.id) === String(selectedId)) option.selected = true;
            select.appendChild(option);
        });
        select.disabled = matches.length === 0;
        if (hint) hint.textContent = matches.length
            ? `${matches.length} subkategori tersedia untuk kategori ini.`
            : 'Tambahkan subkategori aktif pada kategori pemasukan melalui menu Kategori.';
    }

    const addCategory = document.getElementById('recurringIncomeCategory');
    const addSubcategory = document.getElementById('recurringIncomeSubcategory');
    const addHint = document.getElementById('recurringIncomeSubcategoryHint');
    if (addCategory && addSubcategory) {
        const initialSubcategory = <?= json_encode((string) $selectedSubcategoryId) ?>;
        fillSubcategories(addSubcategory, addCategory.value, initialSubcategory, addHint);
        addCategory.addEventListener('change', () => fillSubcategories(addSubcategory, addCategory.value, '', addHint));
    }

    const editForm = document.getElementById('editRecurringIncomeForm');
    const editTitle = document.getElementById('editRecurringIncomeTitle');
    const editCategory = document.getElementById('editRecurringIncomeCategory');
    const editSubcategory = document.getElementById('editRecurringIncomeSubcategory');
    const editAmount = document.getElementById('editRecurringIncomeAmount');
    const editDueDay = document.getElementById('editRecurringIncomeDueDay');
    const editNotes = document.getElementById('editRecurringIncomeNotes');
    const editHint = document.getElementById('editRecurringIncomeSubcategoryHint');

    document.querySelectorAll('.js-edit-recurring-income').forEach(button => {
        button.addEventListener('click', () => {
            const data = button.dataset;
            editForm.action = `<?= site_url('home/saku-baiman/pemasukan-tetap') ?>/${encodeURIComponent(data.id)}`;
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
