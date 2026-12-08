<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<div class="card atlas-card">
    <div class="card-header bg-white border-0 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-4 px-4">
        <div>
            <h5 class="mb-1">Arsip Agenda</h5>
            <p class="text-secondary small mb-0">Agenda yang diarsipkan dapat dipulihkan tanpa menghilangkan riwayat dan data kejadian.</p>
        </div>
        <a href="<?= site_url('office/agenda') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali ke Agenda</a>
    </div>
    <div class="card-body px-4">
        <div class="table-responsive">
            <table class="table atlas-table align-middle">
                <thead><tr><th>Judul Agenda</th><th>Jenis</th><th>Tanggal Agenda</th><th>Penanggung Jawab</th><th>Diarsipkan Pada</th><th class="text-end">Aksi</th></tr></thead>
                <tbody id="daftarArsip"><tr><td colspan="6" class="text-center text-secondary py-4">Memuat arsip...</td></tr></tbody>
            </table>
        </div>
        <input type="hidden" id="tokenArsip" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const endpoint = '<?= site_url('office/agenda/arsip') ?>';
    const tbody = document.getElementById('daftarArsip');
    const token = document.getElementById('tokenArsip');
    const aman = nilai => String(nilai ?? '').replace(/[&<>"']/g, karakter => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[karakter]));
    const tanggal = nilai => nilai ? new Date(nilai.replace(' ', 'T')).toLocaleString('id-ID') : '-';

    async function muat() {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center text-secondary py-4"><span class="spinner-border spinner-border-sm me-2"></span>Memuat arsip...</td></tr>';
        try {
            const respons = await fetch(endpoint + '/data', {credentials:'same-origin',headers:{'Accept':'application/json'}});
            const hasil = await respons.json();
            if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Arsip agenda gagal dimuat.');
            tbody.innerHTML = hasil.data.length ? hasil.data.map(a =>
                '<tr><td class="fw-semibold">' + aman(a.judul_agenda) + '</td>' +
                '<td>' + aman(a.nama_jenis || '-') + '</td>' +
                '<td>' + aman(a.tanggal_mulai) + (a.tanggal_selesai && a.tanggal_selesai !== a.tanggal_mulai ? ' – ' + aman(a.tanggal_selesai) : '') + '</td>' +
                '<td>' + aman(a.nama_penanggung_jawab || '-') + '</td>' +
                '<td class="small text-secondary">' + aman(tanggal(a.dihapus_pada)) + '</td>' +
                '<td class="text-end"><button class="btn btn-sm btn-outline-primary" data-pulihkan="' + a.id + '"><i class="bi bi-arrow-counterclockwise me-1"></i>Pulihkan</button></td></tr>'
            ).join('') : '<tr><td colspan="6" class="text-center text-secondary py-5"><i class="bi bi-archive fs-3 d-block mb-2"></i>Belum ada agenda yang diarsipkan.</td></tr>';
        } catch (kesalahan) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">' + aman(kesalahan.message) + '</td></tr>';
        }
    }

    tbody.addEventListener('click', async function (event) {
        const tombol = event.target.closest('[data-pulihkan]');
        if (!tombol) return;
        const konfirmasi = await Swal.fire({
            title:'Pulihkan agenda?',
            text:'Agenda akan kembali muncul pada kalender dan daftar aktif. Riwayat sebelumnya tetap disimpan.',
            icon:'question',showCancelButton:true,reverseButtons:true,
            confirmButtonText:'Ya, pulihkan',cancelButtonText:'Batal'
        });
        if (!konfirmasi.isConfirmed) return;
        tombol.disabled = true;
        try {
            const fd = new FormData();
            fd.append(token.name, token.value);
            const respons = await fetch(endpoint + '/' + tombol.dataset.pulihkan + '/pulihkan', {
                method:'POST',body:fd,credentials:'same-origin',
                headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}
            });
            const hasil = await respons.json();
            if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Agenda gagal dipulihkan.');
            await muat();
            Swal.fire({toast:true,position:'top-end',icon:'success',title:hasil.pesan,showConfirmButton:false,timer:1800});
        } catch (kesalahan) {
            tombol.disabled = false;
            Swal.fire('Gagal memulihkan agenda',kesalahan.message,'error');
        }
    });
    muat();
});
</script>
<?= $this->endSection() ?>
