<?php $sudah = (int) $item['sudah_dibeli'] === 1; ?>
<article class="belanja-item <?= $sudah ? 'is-purchased' : '' ?>" data-id="<?= (int) $item['id'] ?>" data-produk-id="<?= (int) ($item['produk_id'] ?? 0) ?>" data-unit="<?= esc($item['satuan']) ?>">
    <div class="belanja-centang" aria-label="<?= $sudah ? 'Sudah dibeli' : 'Belum dibeli' ?>"><?= $sudah ? '<i class="bi bi-check-lg"></i>' : '' ?></div>
    <div class="belanja-item-info">
        <div class="d-flex align-items-center gap-2"><span class="belanja-handle" title="Geser untuk mengurutkan"><i class="bi bi-grip-vertical"></i></span><div class="belanja-item-nama"><?= esc($item['nama_produk']) ?></div></div>
        <div class="belanja-item-meta">Kebutuhan default: <?= esc(rtrim(rtrim(number_format((float) $item['kuantitas_default'], 3, ',', '.'), '0'), ',')) ?> <?= esc($item['satuan']) ?></div>
        <span class="belanja-item-harga">Rp<?= number_format((float) $item['harga_estimasi'], 0, ',', '.') ?>/<?= esc($item['satuan']) ?></span>
    </div>
    <div class="belanja-item-aksi">
        <div class="belanja-kuantitas">
            <button type="button" class="belanja-kurang" aria-label="Kurangi jumlah" <?= $terbuka ? '' : 'disabled' ?>>−</button>
            <input class="belanja-input-jumlah" type="number" min="0" step="0.001" value="<?= esc($item['kuantitas']) ?>" <?= $terbuka ? '' : 'disabled' ?> aria-label="Jumlah">
            <button type="button" class="belanja-tambah" aria-label="Tambah jumlah" <?= $terbuka ? '' : 'disabled' ?>>+</button>
        </div>
        <div class="belanja-nilai">
            <span>Estimasi</span>
            <strong class="belanja-subtotal">Rp<?= number_format((float) $item['kuantitas'] * (float) $item['harga_estimasi'], 0, ',', '.') ?></strong>
            <input class="belanja-input-harga" type="number" min="0" step="0.01" value="<?= esc($item['harga_estimasi']) ?>" <?= $terbuka ? '' : 'disabled' ?> aria-label="Harga satuan">
        </div>
        <button type="button" class="belanja-tombol-status" data-id="<?= (int) $item['id'] ?>"><?= $sudah ? '<i class="bi bi-arrow-counterclockwise me-1"></i>Batalkan' : '<i class="bi bi-check2 me-1"></i>Tandai Dibeli' ?></button>
    </div>
</article>
