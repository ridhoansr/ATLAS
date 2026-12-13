<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<?php
$namaBulan = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
$bagianPeriode = explode('-', $periode);
$labelPeriode = $namaBulan[(int) ($bagianPeriode[1] ?? date('m'))] . ' ' . ($bagianPeriode[0] ?? date('Y'));
$jumlahSudah = count(array_filter($data['items'], static fn($item) => (int) $item['sudah_dibeli'] === 1));
$jumlahSemua = count($data['items']);
$persen = $jumlahSemua > 0 ? (int) round($jumlahSudah / $jumlahSemua * 100) : 0;
$totalEstimasi = array_sum(array_map(static fn($item) => (float) $item['kuantitas'] * (float) $item['harga_estimasi'], $data['items']));
?>
<link rel="stylesheet" href="<?= base_url('assets/css/daftar-belanja-home.css') ?>?v=20261212-6">

<div class="belanja-halaman" id="belanjaApp">
    <section class="belanja-header">
        <div class="belanja-header-ornamen"></div>
        <div class="belanja-header-copy">
            <div class="belanja-eyebrow"><i class="bi bi-house-door me-1"></i> HOME WORKSPACE <span>/</span> KEBUTUHAN RUMAH TANGGA</div>
            <h1><i class="bi bi-cart3"></i> Daftar Belanja Bulanan</h1>
            <p>Kelola kebutuhan rumah tangga, pantau progres, dan catat produk yang telah dibeli.</p>
        </div>
        <div class="belanja-header-icon"><i class="bi bi-basket2-fill"></i></div>
    </section>

    <div class="belanja-toolbar">
        <div class="belanja-periode-wrap">
            <label for="belanjaPeriode"><i class="bi bi-calendar3"></i> Periode belanja</label>
            <select id="belanjaPeriode" class="belanja-periode">
                <?php foreach ($data['riwayat'] as $riwayat): $bagian = explode('-', $riwayat['periode']); ?>
                    <option value="<?= esc($riwayat['periode']) ?>" <?= $riwayat['periode'] === $periode ? 'selected' : '' ?>><?= esc($namaBulan[(int) $bagian[1]] . ' ' . $bagian[0]) ?></option>
                <?php endforeach ?>
                <?php if (!in_array($periode, array_column($data['riwayat'], 'periode'), true)): ?>
                    <option value="<?= esc($periode) ?>" selected><?= esc($labelPeriode) ?></option>
                <?php endif ?>
            </select>
            <button type="button" class="belanja-btn-history" id="belanjaRiwayat"><i class="bi bi-clock-history"></i> Riwayat</button>
        </div>
        <button type="button" class="belanja-lock locked" id="belanjaTombolKunci">
            <span class="belanja-lock-icon"><i class="bi bi-lock-fill"></i></span>
            <span><strong>Terkunci</strong><small>Buka mode pengeditan</small></span>
            <i class="bi bi-chevron-right ms-auto"></i>
        </button>
    </div>

    <section class="belanja-ringkasan">
        <div class="belanja-ring-progress" id="belanjaLingkaran" style="--persen:<?= $persen ?>%">
            <div><strong id="belanjaPersen"><?= $persen ?>%</strong><small id="belanjaHitung"><?= $jumlahSudah ?>/<?= $jumlahSemua ?></small></div>
        </div>
        <div class="belanja-ring-info">
            <div class="belanja-ring-eyebrow">PROGRES BELANJA BULAN INI</div>
            <strong id="belanjaSudahRingkas"><?= $jumlahSudah ?> produk sudah dibeli</strong>
            <span id="belanjaBelumRingkas"><?= max(0, $jumlahSemua - $jumlahSudah) ?> produk belum dibeli · <?= $persen ?>% selesai</span>
            <div class="belanja-progress-track"><span id="belanjaProgressBar" style="width:<?= $persen ?>%"></span></div>
        </div>
        <div class="belanja-ring-side"><span class="belanja-live-dot"></span> Periode aktif</div>
    </section>

    <section class="belanja-section belum">
        <header class="belanja-section-head">
            <div class="belanja-section-icon"><i class="bi bi-cart3"></i></div>
            <div><h2>Belum Dibeli</h2><p>Produk yang masih perlu dibeli.</p></div>
            <span class="belanja-count" id="belanjaJumlahBelum"><?= $jumlahSemua - $jumlahSudah ?></span>
        </header>
        <div class="belanja-daftar" id="belanjaDaftarBelum">
            <?php foreach ($data['items'] as $item): if ((int) $item['sudah_dibeli'] !== 1) echo view('atlas/daftar-belanja/_item', ['item' => $item, 'terbuka' => $terbuka]); endforeach ?>
            <div class="belanja-kosong <?= ($jumlahSemua - $jumlahSudah) > 0 ? 'd-none' : '' ?>" id="belanjaKosongBelum"><i class="bi bi-bag-check"></i><strong>Semua kebutuhan sudah dibeli</strong><span>Tidak ada produk yang menunggu dibeli.</span></div>
        </div>
    </section>

    <section class="belanja-section sudah">
        <header class="belanja-section-head">
            <div class="belanja-section-icon"><i class="bi bi-bag-check"></i></div>
            <div><h2>Sudah Dibeli</h2><p>Produk yang telah selesai dibeli pada periode ini.</p></div>
            <span class="belanja-count" id="belanjaJumlahSudah"><?= $jumlahSudah ?></span>
        </header>
        <div class="belanja-daftar" id="belanjaDaftarSudah">
            <?php foreach ($data['items'] as $item): if ((int) $item['sudah_dibeli'] === 1) echo view('atlas/daftar-belanja/_item', ['item' => $item, 'terbuka' => $terbuka]); endforeach ?>
            <div class="belanja-kosong <?= $jumlahSudah > 0 ? 'd-none' : '' ?>" id="belanjaKosongSudah"><i class="bi bi-basket"></i><strong>Belum ada produk yang dibeli</strong><span>Produk yang ditandai sudah dibeli akan muncul di sini.</span></div>
        </div>
    </section>

    <section class="belanja-footer-card">
        <div class="belanja-total">
            <div class="belanja-total-icon"><i class="bi bi-calculator"></i></div>
            <div><span>Total Estimasi Belanja</span><strong id="belanjaTotalBawah">Rp<?= number_format($totalEstimasi, 0, ',', '.') ?></strong></div>
        </div>
        <div class="belanja-footer-actions">
            <button type="button" class="belanja-btn-add" id="belanjaTambahProduk"><i class="bi bi-plus-lg"></i> Tambah Produk</button>
        </div>
        <div class="belanja-save-note"><i class="bi bi-cloud-check"></i> Perubahan jumlah, harga, dan status pembelian tersimpan otomatis.</div>
        <div class="belanja-status" id="belanjaStatus" aria-live="polite"></div>
    </section>
</div>

<div class="modal fade" id="modalProdukBelanja" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content belanja-modal">
        <form id="formProdukBelanja">
            <div class="modal-header"><div><span class="belanja-modal-kicker">MASTER KEBUTUHAN</span><h5 class="modal-title" id="produkModalJudul">Tambah Produk</h5><p>Produk aktif akan disalin otomatis ke daftar bulan berikutnya.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <input type="hidden" name="id" id="produkId" value="">
                <div class="mb-3"><label class="form-label" for="produkNama">Nama Produk</label><input class="form-control" name="nama" id="produkNama" maxlength="100" required placeholder="Contoh: Beras"></div>
                <div class="row g-3">
                    <div class="col-6"><label class="form-label" for="produkJumlah">Kebutuhan Default</label><input class="form-control" type="number" min="0" step="1" name="kuantitas_default" id="produkJumlah" required></div>
                    <div class="col-6"><label class="form-label" for="produkSatuan">Satuan</label><input class="form-control" name="satuan" id="produkSatuan" maxlength="30" required placeholder="kg, liter, pcs"></div>
                </div>
                <div class="mt-3"><label class="form-label" for="produkHarga">Harga Estimasi Default (Rp per Satuan)</label><input class="form-control" type="number" min="0" step="1" name="harga_default" id="produkHarga" required></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-danger me-auto d-none" id="produkNonaktifkan"><i class="bi bi-archive me-1"></i>Nonaktifkan</button>
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Simpan Produk</button>
            </div>
        </form>
    </div></div>
</div>

<script>
window.ATLAS_DAFTAR_BELANJA = {
    periode: <?= json_encode($periode) ?>,
    statusUrl: <?= json_encode(site_url('home/daftar-belanja/status')) ?>,
    itemUrl: <?= json_encode(site_url('home/daftar-belanja/item')) ?>,
    produkUrl: <?= json_encode(site_url('home/daftar-belanja/produk/simpan')) ?>,
    hapusProdukUrl: <?= json_encode(site_url('home/daftar-belanja/produk')) ?>,
    urutkanUrl: <?= json_encode(site_url('home/daftar-belanja/urutkan')) ?>,
    bukaUrl: <?= json_encode(site_url('home/daftar-belanja/buka-kunci')) ?>,
    kunciUrl: <?= json_encode(site_url('home/daftar-belanja/kunci')) ?>,
    produk: <?= json_encode($data['produk'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
    terbuka: <?= $terbuka ? 'true' : 'false' ?>
};
</script>
<script src="<?= base_url('assets/sortablejs/Sortable.min.js') ?>?v=1.15.6"></script>
<script src="<?= base_url('assets/js/daftar-belanja-home.js') ?>?v=20261212-6"></script>
<?= $this->endSection() ?>