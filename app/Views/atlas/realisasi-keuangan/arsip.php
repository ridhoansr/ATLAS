<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<div class="card atlas-card">
    <div class="card-header bg-white border-0 d-flex flex-wrap justify-content-between align-items-center gap-3 pt-4 px-4">
        <div>
            <h5 class="mb-1">Arsip DPA</h5>
            <p class="text-secondary small mb-0">DPA yang diarsipkan beserta seluruh versi dan dokumen PDF tetap tersimpan. Arsip dapat dipulihkan kapan saja.</p>
        </div>
        <a href="<?= site_url('office/realisasi-keuangan') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
    </div>
    <div class="card-body px-4">
        <div class="row g-2 mb-3">
            <div class="col-sm-3"><input type="number" id="filterTahunArsip" class="form-control" placeholder="Tahun anggaran"></div>
            <div class="col-sm-5"><input type="search" id="cariArsipDpa" class="form-control" placeholder="Cari nomor DPA atau nama dokumen"></div>
            <div class="col-sm-2"><button type="button" id="tombolCariArsip" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i> Cari</button></div>
        </div>
        <div class="table-responsive">
            <table class="table atlas-table align-middle">
                <thead><tr><th>Nomor DPA</th><th>Tahun</th><th>Jumlah Versi</th><th>Diarsipkan Pada</th><th>Diarsipkan Oleh</th><th class="text-end">Aksi</th></tr></thead>
                <tbody id="tabelArsipDpa"><tr><td colspan="6" class="text-center text-secondary py-4">Memuat arsip...</td></tr></tbody>
            </table>
        </div>
        <input type="hidden" id="tokenArsipDpa" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const url = '<?= site_url('office/realisasi-keuangan/arsip') ?>';
    const tbody = document.getElementById('tabelArsipDpa');
    const token = document.getElementById('tokenArsipDpa');
    const aman = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
    const tanggal = v => v ? new Date(String(v).replace(' ', 'T')).toLocaleString('id-ID') : '-';

    async function muat() {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4"><span class="spinner-border spinner-border-sm me-2"></span>Memuat arsip...</td></tr>';
        const params = new URLSearchParams({tahun:document.getElementById('filterTahunArsip').value, q:document.getElementById('cariArsipDpa').value});
        try {
            const res = await fetch(url + '/data?' + params, {credentials:'same-origin',headers:{Accept:'application/json'}});
            const data = await res.json();
            if (!res.ok || !data.berhasil) throw new Error(data.pesan || 'Arsip DPA gagal dimuat.');
            tbody.innerHTML = data.data.length ? data.data.map(d => '<tr>' +
                '<td class="fw-semibold">' + aman(d.nomor_dpa) + '<div class="small text-secondary">' + aman(d.nama_dokumen || '') + '</div></td>' +
                '<td>' + aman(d.tahun_anggaran) + '</td><td>' + aman(d.jumlah_versi) + ' versi</td>' +
                '<td class="small">' + aman(tanggal(d.diarsipkan_pada)) + '</td><td>' + aman(d.nama_pengarsip || '-') + '</td>' +
                '<td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-secondary me-1" target="_blank" href="' + url + '/' + d.id + '/pdf"><i class="bi bi-file-earmark-pdf me-1"></i>Download PDF</a>' +
                '<button class="btn btn-sm btn-outline-primary" data-pulihkan="' + d.id + '"><i class="bi bi-arrow-counterclockwise me-1"></i>Pulihkan</button></td></tr>').join('') :
                '<tr><td colspan="6" class="text-center text-secondary py-5"><i class="bi bi-archive fs-3 d-block mb-2"></i>Belum ada DPA yang diarsipkan.</td></tr>';
        } catch (e) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">' + aman(e.message) + '</td></tr>';
        }
    }

    document.getElementById('tombolCariArsip').addEventListener('click', muat);
    tbody.addEventListener('click', async e => {
        const btn = e.target.closest('[data-pulihkan]');
        if (!btn) return;
        const konfirmasi = await Swal.fire({title:'Pulihkan DPA?',text:'DPA beserta seluruh versinya akan kembali ke daftar aktif dan dapat digunakan sesuai alur impor.',icon:'question',showCancelButton:true,reverseButtons:true,confirmButtonText:'Ya, pulihkan',cancelButtonText:'Batal'});
        if (!konfirmasi.isConfirmed) return;
        btn.disabled = true;
        try {
            const fd = new FormData(); fd.append(token.name, token.value);
            const res = await fetch(url + '/' + btn.dataset.pulihkan + '/pulihkan', {method:'POST',body:fd,credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest',Accept:'application/json'}});
            const data = await res.json();
            if (!res.ok || !data.berhasil) throw new Error(data.pesan || 'DPA gagal dipulihkan.');
            token.value = data.csrfHash || token.value;
            await muat();
            Swal.fire({toast:true,position:'top-end',icon:'success',title:data.pesan,showConfirmButton:false,timer:1800});
        } catch (e) { btn.disabled = false; Swal.fire('Gagal',e.message,'error'); }
    });
    muat();
});
</script>
<?= $this->endSection() ?>
