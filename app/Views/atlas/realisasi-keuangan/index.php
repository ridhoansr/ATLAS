<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<div class="container-fluid py-3" id="halamanRealisasi"
     data-url-dpa="<?= site_url('office/realisasi-keuangan/dpa') ?>"
     data-url-data="<?= site_url('office/realisasi-keuangan/data') ?>"
     data-url-simpan="<?= site_url('office/realisasi-keuangan/simpan') ?>"
     data-url-riwayat="<?= site_url('office/realisasi-keuangan/riwayat') ?>"
     data-url-ubah="<?= site_url('office/realisasi-keuangan/ubah') ?>"
     data-url-hapus="<?= site_url('office/realisasi-keuangan/hapus') ?>">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div><h1 class="h4 mb-1">Realisasi Keuangan</h1><div class="text-secondary small">Pencatatan pembayaran langsung pada rekening akhir</div></div><div class="d-flex flex-wrap gap-2"><a href="#" id="tombolPdfRealisasi" class="btn btn-outline-danger d-none"><i class="bi bi-file-earmark-pdf me-1"></i>Download PDF</a><?php if (!empty($bolehArsipkan)): ?><button type="button" class="btn btn-outline-warning d-none" id="tombolArsipkanDpa"><i class="bi bi-archive me-1"></i>Arsipkan DPA</button><?php endif ?><a href="<?= site_url('office/realisasi-keuangan/impor') ?>" class="btn btn-outline-primary"><i class="bi bi-file-earmark-arrow-up me-1"></i>Impor DPA</a></div>
        <div class="d-flex align-items-center gap-2">
            <label for="pilihDpa" class="small text-secondary">Dokumen DPA</label>
            <select id="pilihDpa" class="form-select form-select-sm" style="min-width:240px"><option value="">Memuat DPA...</option></select>
        </div>
    </div>
    <div class="row g-3 mb-3">
        <div class="col-12 col-md-4"><div class="card atlas-card h-100"><div class="card-body"><div class="text-secondary small">Total Pagu</div><div class="fs-4 fw-bold" id="totalPagu">Rp0</div></div></div></div>
        <div class="col-12 col-md-4"><div class="card atlas-card h-100"><div class="card-body"><div class="text-secondary small">Total Realisasi</div><div class="fs-4 fw-bold text-success" id="totalRealisasi">Rp0</div></div></div></div>
        <div class="col-12 col-md-4"><div class="card atlas-card h-100"><div class="card-body"><div class="text-secondary small">Sisa Anggaran</div><div class="fs-4 fw-bold" id="totalSisa">Rp0</div></div></div></div>
    </div>
    <div class="card atlas-card">
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center"><div><strong id="judulDpa">Pilih dokumen DPA</strong><div class="small text-secondary" id="versiDpa"></div>
            <div class="small text-secondary mt-1" id="infoKegiatan"></div>
            <div class="small text-secondary mt-1" id="infoJumlahRekening"></div>
            <div class="small text-danger mt-1 d-none" id="peringatanRekening"></div></div><button type="button" class="btn btn-sm btn-outline-secondary" id="muatUlang"><i class="bi bi-arrow-clockwise me-1"></i>Muat ulang</button></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table atlas-table align-middle mb-0" id="tabelRealisasi">
                    <thead><tr><th>Kode Rekening</th><th>Uraian</th><th class="text-end">Jumlah</th><th class="text-end">Realisasi Anggaran</th><th class="text-end">Sisa</th><th class="text-end">% Realisasi Anggaran</th></tr></thead>
                    <tbody id="isiRealisasi"><tr><td colspan="6" class="text-center text-secondary py-5">Pilih DPA untuk menampilkan rekening.</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="small text-secondary mt-2">Klik nilai realisasi pada rekening akhir untuk menambah pembayaran atau mengoreksi riwayat. Rekening induk dihitung otomatis.</div>
</div>
<script src="<?= base_url('assets/js/realisasi-keuangan.js') ?>?v=1.1.0"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const pilih = document.getElementById('pilihDpa');
    const tombol = document.getElementById('tombolArsipkanDpa');
    const tokenMeta = document.querySelector('meta[name="csrf-name"]');
    const hashMeta = document.querySelector('meta[name="csrf-hash"]');
    if (!pilih || !tombol) return;
    const perbarui = () => { tombol.classList.toggle('d-none', !pilih.value); };
    pilih.addEventListener('change', perbarui);
    new MutationObserver(perbarui).observe(pilih, {childList:true});
    perbarui();
    tombol.addEventListener('click', async () => {
        const id = pilih.value;
        if (!id) return;
        const konfirmasi = await Swal.fire({title:'Arsipkan DPA?',text:'Seluruh versi DPA akan dipindahkan ke Arsip DPA. Dokumen PDF, rekening, transaksi realisasi, dan riwayat tetap disimpan. DPA yang diarsipkan tidak dapat digunakan untuk impor versi atau pencatatan baru sampai dipulihkan.',icon:'warning',showCancelButton:true,reverseButtons:true,confirmButtonText:'Ya, arsipkan',cancelButtonText:'Batal'});
        if (!konfirmasi.isConfirmed) return;
        tombol.disabled = true;
        try {
            const fd = new FormData();
            if (tokenMeta && hashMeta) fd.append(tokenMeta.content, hashMeta.content);
            const res = await fetch('<?= site_url('office/realisasi-keuangan/arsip') ?>/' + id + '/arsipkan', {method:'POST',body:fd,credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}});
            const hasil = await res.json();
            if (!res.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'DPA gagal diarsipkan.');
            if (hashMeta && hasil.csrfHash) hashMeta.content = hasil.csrfHash;
            await Swal.fire({icon:'success',title:'Berhasil',text:hasil.pesan});
            window.location.reload();
        } catch (e) {
            tombol.disabled = false;
            Swal.fire({icon:'error',title:'Gagal mengarsipkan DPA',text:e.message});
        }
    });
});
</script>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const pilih = document.getElementById('pilihDpa');
    const tombolPdf = document.getElementById('tombolPdfRealisasi');
    if (!pilih || !tombolPdf) return;
    const perbaruiPdf = () => {
        tombolPdf.href = pilih.value ? '<?= site_url('office/realisasi-keuangan') ?>/' + encodeURIComponent(pilih.value) + '/pdf' : '#';
        tombolPdf.classList.toggle('d-none', !pilih.value);
    };
    pilih.addEventListener('change', perbaruiPdf);
    new MutationObserver(perbaruiPdf).observe(pilih, {childList:true});
    perbaruiPdf();
});
</script>
<?= $this->endSection() ?>