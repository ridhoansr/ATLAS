<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<?php $namaBulan = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember']; ?>
<link rel="stylesheet" href="<?= base_url('assets/css/daftar-belanja-home.css') ?>?v=20261212-1">

<div class="belanja-halaman">
    <div class="belanja-header d-flex flex-wrap align-items-center gap-3 mb-3">
        <div class="me-auto">
            <div class="small text-secondary text-uppercase fw-semibold">HOME / KEBUTUHAN RUMAH TANGGA</div>
            <h4 class="fw-bold mb-1">Daftar Belanja Bulanan</h4>
            <div class="small text-secondary">Kelola kebutuhan rumah tangga dan pantau produk yang sudah dibeli.</div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group input-group-sm belanja-pilih-periode">
                <span class="input-group-text bg-white"><i class="bi bi-calendar3"></i></span>
                <input type="month" class="form-control" id="belanjaPeriode" value="<?= esc($periode) ?>" aria-label="Periode belanja">
            </div>
            <button class="btn btn-outline-secondary btn-sm" id="belanjaTombolKunci" type="button">
                <i class="bi bi-lock-fill me-1"></i><span>Terkunci</span>
            </button>
        </div>
    </div>

    <div class="belanja-ringkasan card atlas-card mb-3">
        <div class="card-body d-flex align-items-center gap-3 flex-wrap">
            <div class="belanja-ring-progress" id="belanjaLingkaran">
                <div><strong id="belanjaPersen">0%</strong><small id="belanjaHitung">0/0</small></div>
            </div>
            <div class="vr d-none d-sm-block"></div>
            <div class="flex-grow-1">
                <div class="fw-bold" id="belanjaSudahRingkas">0 produk sudah dibeli</div>
                <div class="small text-secondary" id="belanjaBelumRingkas">0 produk belum dibeli</div>
            </div>
            <div class="text-end">
                <div class="small text-secondary">Total estimasi belanja</div>
                <div class="belanja-total-ringkas" id="belanjaTotalRingkas">Rp0</div>
            </div>
        </div>
    </div>

    <div class="belanja-section card atlas-card mb-3">
        <div class="card-header bg-white border-0 px-3 pt-3 pb-2 d-flex align-items-center justify-content-between gap-2">
            <div><h5 class="fw-bold mb-1"><i class="bi bi-cart3 text-primary me-2"></i>Belum Dibeli</h5><div class="small text-secondary">Produk yang masih perlu dibeli.</div></div>
            <span class="badge rounded-pill text-bg-primary" id="belanjaJumlahBelum">0</span>
        </div>
        <div class="card-body pt-2">
            <div class="belanja-daftar" id="belanjaDaftarBelum">
                <?php foreach ($data['items'] as $item): if ((int) $item['sudah_dibeli'] !== 1) echo view('atlas/daftar-belanja/_item', ['item' => $item, 'terbuka' => $terbuka]); endforeach ?>
                <div class="belanja-kosong <?= count(array_filter($data['items'], static fn($i) => (int) $i['sudah_dibeli'] === 0)) ? 'd-none' : '' ?>" id="belanjaKosongBelum">
                    <i class="bi bi-bag"></i><div class="fw-semibold">Semua kebutuhan sudah dibeli</div><div class="small">Tidak ada produk yang menunggu dibeli.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="belanja-section card atlas-card mb-3">
        <div class="card-header bg-white border-0 px-3 pt-3 pb-2 d-flex align-items-center justify-content-between gap-2">
            <div><h5 class="fw-bold mb-1"><i class="bi bi-bag-check text-success me-2"></i>Sudah Dibeli</h5><div class="small text-secondary">Produk yang telah selesai dibeli pada periode ini.</div></div>
            <span class="badge rounded-pill text-bg-success" id="belanjaJumlahSudah">0</span>
        </div>
        <div class="card-body pt-2">
            <div class="belanja-daftar" id="belanjaDaftarSudah">
                <?php foreach ($data['items'] as $item): if ((int) $item['sudah_dibeli'] === 1) echo view('atlas/daftar-belanja/_item', ['item' => $item, 'terbuka' => $terbuka]); endforeach ?>
                <div class="belanja-kosong <?= count(array_filter($data['items'], static fn($i) => (int) $i['sudah_dibeli'] === 1)) ? 'd-none' : '' ?>" id="belanjaKosongSudah">
                    <i class="bi bi-basket"></i><div class="fw-semibold">Belum ada produk yang dibeli</div><div class="small">Produk yang ditandai sudah dibeli akan muncul di sini.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="belanja-total card atlas-card">
        <div class="card-body d-flex align-items-center justify-content-between gap-3 flex-wrap">
            <div><div class="small text-secondary"><i class="bi bi-calculator me-1"></i>Total Estimasi Belanja</div><strong id="belanjaTotalBawah">Rp0</strong></div>
            <div class="d-flex flex-wrap gap-2" id="belanjaAksiPengelolaan">
                <button class="btn btn-outline-primary btn-sm" type="button" id="belanjaTambahProduk"><i class="bi bi-plus-lg me-1"></i>Tambah Produk</button>
                <button class="btn btn-primary btn-sm" type="button" id="belanjaKelolaProduk"><i class="bi bi-gear me-1"></i>Kelola Produk</button>
            </div>
        </div>
            <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#modalRiwayatBelanja"><i class="bi bi-clock-history me-1"></i>Riwayat</button>
        </div>
    </div>
    <div class="belanja-catatan mt-3"><i class="bi bi-cloud-check me-1"></i>Perubahan jumlah, harga, dan status pembelian tersimpan otomatis.</div>
    <div class="small text-secondary text-end mt-2" id="belanjaStatus"></div>
</div>

<div class="modal fade" id="modalRiwayatBelanja" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content border-0 rounded-4 shadow">
        <div class="modal-header border-0"><div><h5 class="modal-title fw-bold">Riwayat Daftar Belanja</h5><div class="small text-secondary">Pilih periode untuk melihat catatan belanja sebelumnya.</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body pt-0"><div class="list-group list-group-flush">
            <?php foreach ($data['riwayat'] as $riwayat): $bagian = explode('-', $riwayat['periode']); ?>
            <a class="list-group-item list-group-item-action d-flex align-items-center justify-content-between px-2 py-3 <?= $riwayat['periode'] === $periode ? 'active' : '' ?>" href="<?= site_url('home/daftar-belanja') ?>?periode=<?= esc($riwayat['periode']) ?>">
                <span><i class="bi bi-calendar3 me-2"></i><?= esc($namaBulan[(int) $bagian[1]] . ' ' . $bagian[0]) ?></span>
                <?php if ($riwayat['periode'] === $periode): ?><span class="badge text-bg-light text-primary">Sedang dibuka</span><?php else: ?><i class="bi bi-chevron-right"></i><?php endif ?>
            </a>
            <?php endforeach ?>
        </div></div>
        <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button></div>
    </div></div>
</div>

<div class="modal fade" id="modalProdukBelanja" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <form id="formProdukBelanja">
                <div class="modal-header border-0"><div><h5 class="modal-title fw-bold">Kelola Produk</h5><div class="small text-secondary">Master produk untuk periode berikutnya.</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                <div class="modal-body pt-0">
                    <input type="hidden" name="id" id="produkId">
                    <div class="mb-3"><label class="form-label" for="produkNama">Nama Produk</label><input class="form-control" name="nama" id="produkNama" maxlength="100" required></div>
                    <div class="row g-2">
                        <div class="col-6"><label class="form-label" for="produkJumlah">Kebutuhan Default</label><input class="form-control" type="number" min="0" step="0.001" name="kuantitas_default" id="produkJumlah" required></div>
                        <div class="col-6"><label class="form-label" for="produkSatuan">Satuan</label><input class="form-control" name="satuan" id="produkSatuan" maxlength="30" placeholder="kg, liter, buah..." required></div>
                    </div>
                    <div class="mt-3"><label class="form-label" for="produkHarga">Harga Default (Rp)</label><input class="form-control" type="number" min="0" step="0.01" name="harga_default" id="produkHarga" required></div>
                    <hr>
                    <div class="small fw-semibold mb-2">Daftar Master Produk</div>
                    <div class="belanja-master-list" id="belanjaMasterList">
                        <?php foreach ($data['produk'] as $produk): ?>
                            <div class="belanja-master-row"><div class="min-w-0"><div class="fw-semibold"><?= esc($produk['nama']) ?></div><div class="small text-secondary"><?= esc($produk['kuantitas_default']) ?> <?= esc($produk['satuan']) ?> · Rp<?= number_format((float) $produk['harga_default'], 0, ',', '.') ?></div></div><div class="d-flex gap-1"><button type="button" class="btn btn-sm btn-light border" data-edit-produk="<?= (int) $produk['id'] ?>" title="Edit"><i class="bi bi-pencil"></i></button><?php if ((int) $produk['status_aktif'] === 1): ?><button type="button" class="btn btn-sm btn-outline-danger" data-hapus-produk="<?= (int) $produk['id'] ?>" title="Nonaktifkan"><i class="bi bi-x-lg"></i></button><?php else: ?><span class="badge text-bg-secondary">Nonaktif</span><?php endif ?></div></div>
                        <?php endforeach ?>
                    </div>
                </div>
                <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button><button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Simpan Produk</button></div>
            </form>
        </div>
    </div>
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
    terbuka: false
};
</script>
<script src="<?= base_url('assets/sortablejs/Sortable.min.js') ?>?v=1.15.6"></script>
<script src="<?= base_url('assets/js/daftar-belanja-home.js') ?>?v=20261212-2"></script>
<?= $this->endSection() ?>
