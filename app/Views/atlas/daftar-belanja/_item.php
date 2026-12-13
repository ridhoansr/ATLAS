<?php $sudah = (int) $item['sudah_dibeli'] === 1; ?>
<article class="belanja-item <?= $sudah ? 'is-purchased' : '' ?>" data-id="<?= (int) $item['id'] ?>" data-produk-id="<?= (int) ($item['produk_id'] ?? 0) ?>" data-unit="<?= esc($item['satuan']) ?>">
    <div class="belanja-centang" aria-label="<?= $sudah ? 'Sudah dibeli' : 'Belum dibeli' ?>"><?= $sudah ? '<i class="bi bi-check-lg"></i>' : '' ?></div>
    <div class="belanja-item-info">
        <div class="belanja-item-title-row">
            <span class="belanja-handle" title="Geser untuk mengurutkan"><i class="bi bi-grip-vertical"></i></span>
            <div class="belanja-item-nama"><?= esc($item['nama_produk']) ?></div>
        </div>
        <div class="belanja-item-meta">Kebutuhan default: <?= esc(rtrim(rtrim(number_format((float) $item['kuantitas_default'], 0, ',', '.'), '0'), ',')) ?> <?= esc($item['satuan']) ?></div>
        <span class="belanja-item-dibeli" <?= $sudah ? '' : 'hidden' ?>>Dibeli: <?= esc(rtrim(rtrim(number_format((float) $item['kuantitas'], 0, ',', '.'), '0'), ',')) ?> <?= esc($item['satuan']) ?></span>
    </div>
    <div class="belanja-item-aksi">
        <div class="belanja-kuantitas" title="Jumlah yang perlu dibeli">
            <button type="button" class="belanja-kurang" aria-label="Kurangi jumlah" <?= $terbuka ? '' : 'disabled' ?>>−</button>
            <input class="belanja-input-jumlah" type="number" min="0" step="1" value="<?= (int) round((float) $item['kuantitas']) ?>" <?= $terbuka ? '' : 'disabled' ?> aria-label="Jumlah belanja">
            <button type="button" class="belanja-tambah" aria-label="Tambah jumlah" <?= $terbuka ? '' : 'disabled' ?>>+</button>
        </div>
        <span class="belanja-satuan"><?= esc($item['satuan']) ?></span>
        <div class="belanja-nilai">
            <span class="belanja-harga-label">Harga satuan: Rp<?= number_format((float) $item['harga_estimasi'], 0, ',', '.') ?></span>
            <strong class="belanja-subtotal">Total: Rp<?= number_format((float) $item['kuantitas'] * (float) $item['harga_estimasi'], 0, ',', '.') ?></strong>
            <input class="belanja-input-harga" type="number" min="0" step="1" value="<?= esc($item['harga_estimasi']) ?>" <?= $terbuka ? '' : 'disabled hidden' ?> aria-label="Harga estimasi per satuan">
        </div>
        <button type="button" class="belanja-tombol-status" data-id="<?= (int) $item['id'] ?>"><?= $sudah ? '<i class="bi bi-check-circle-fill me-1"></i>Sudah Dibeli' : '<i class="bi bi-check2 me-1"></i>Tandai Dibeli' ?></button>
        <button type="button" class="belanja-edit-produk" title="Edit master produk" data-produk-id="<?= (int) ($item['produk_id'] ?? 0) ?>" <?= $terbuka ? '' : 'disabled' ?>><i class="bi bi-pencil-square"></i></button>
    </div>
    <div class="belanja-status-item" aria-live="polite"></div>
</article>