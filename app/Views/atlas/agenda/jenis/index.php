<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<div class="card atlas-card">
    <div class="card-header bg-white border-0 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-4 px-4">
        <div>
            <h5 class="mb-1">Master Jenis Agenda</h5>
            <p class="text-secondary small mb-0">Kelola kategori dan warna agenda untuk workspace OFFICE.</p>
        </div>
        <button class="btn btn-primary" id="tambahJenis"><i class="bi bi-plus-lg me-1"></i>Tambah Jenis</button>
    </div>
    <div class="card-body px-4">
        <div class="row g-2 mb-3">
            <div class="col-md-5"><input id="cariJenis" class="form-control" placeholder="Cari nama jenis agenda..."></div>
        </div>
        <div class="table-responsive">
            <table class="table atlas-table align-middle">
                <thead><tr><th>Jenis Agenda</th><th>Warna Kalender</th><th>Digunakan</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                <tbody id="daftarJenis"><tr><td colspan="5" class="text-center text-secondary py-4">Memuat data...</td></tr></tbody>
            </table>
        </div>
        <div class="small text-secondary mt-2">Jenis yang diarsipkan tidak muncul pada pilihan agenda baru. Agenda lama tetap menyimpan jenis sebelumnya.</div>
    </div>
</div>

<div class="modal fade" id="modalJenis" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formJenis" class="modal-content border-0 rounded-4">
            <?= csrf_field() ?>
            <div class="modal-header border-0 px-4 pt-4">
                <h5 class="modal-title">Tambah Jenis Agenda</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body px-4">
                <input type="hidden" name="id" id="jenisId">
                <div class="mb-3">
                    <label class="form-label" for="namaJenis">Nama Jenis Agenda *</label>
                    <input class="form-control" name="nama_jenis" id="namaJenis" maxlength="100" required placeholder="Contoh: Rapat">
                </div>
                <div>
                    <label class="form-label" for="warnaJenis">Warna pada Kalender</label>
                    <div class="d-flex align-items-center gap-3">
                        <input type="color" class="form-control form-control-color" name="warna" id="warnaJenis" value="#2878C7" title="Pilih warna">
                        <span class="small text-secondary">Warna digunakan sebagai penanda agenda pada kalender.</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button class="btn btn-primary" type="submit">Simpan Jenis</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const endpoint = '<?= site_url('office/agenda/jenis') ?>';
    const tbody = document.getElementById('daftarJenis');
    const form = document.getElementById('formJenis');
    const modal = new bootstrap.Modal(document.getElementById('modalJenis'));
    const aman = nilai => String(nilai ?? '').replace(/[&<>"']/g, karakter => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[karakter]));

    async function muat() {
        tbody.innerHTML = '<tr><td colspan="4" class="text-center text-secondary py-4"><span class="spinner-border spinner-border-sm me-2"></span>Memuat data...</td></tr>';
        try {
            const q = document.getElementById('cariJenis').value;
            const respons = await fetch(endpoint + '/data?q=' + encodeURIComponent(q), {
                credentials: 'same-origin',
                headers: {'Accept':'application/json'}
            });
            const hasil = await respons.json();
            if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Data jenis agenda gagal dimuat.');
            tbody.innerHTML = hasil.data.length ? hasil.data.map(j => '<tr>' +
                '<td><span class="fw-semibold">' + aman(j.nama_jenis) + '</span></td>' +
                '<td><span class="d-inline-flex align-items-center gap-2"><span class="rounded-circle border" style="width:18px;height:18px;background:' + aman(j.warna) + '"></span><code>' + aman(j.warna) + '</code></span></td>' +
                '<td>' + Number(j.jumlah_agenda || 0) + ' agenda</td>' +
                '<td><span class="badge ' + (Number(j.status_aktif) === 1 ? 'text-bg-success' : 'text-bg-secondary') + '">' + (Number(j.status_aktif) === 1 ? 'Aktif' : 'Nonaktif') + '</span></td>' +
                '<td class="text-end text-nowrap"><button class="btn btn-sm btn-outline-primary me-1" data-ubah="' + j.id + '"><i class="bi bi-pencil me-1"></i>Ubah</button>' +
                '<button class="btn btn-sm btn-outline-secondary me-1" data-status="' + j.id + '">' + (Number(j.status_aktif) === 1 ? 'Nonaktifkan' : 'Aktifkan') + '</button>' +
                '<button class="btn btn-sm btn-outline-danger" data-hapus="' + j.id + '" ' + (Number(j.jumlah_agenda || 0) > 0 ? 'disabled title="Tidak dapat dihapus karena sudah digunakan oleh agenda"' : '') + '><i class="bi bi-trash me-1"></i>Hapus</button></td></tr>').join('') :
                '<tr><td colspan="4" class="text-center text-secondary py-4">Belum ada jenis agenda. Silakan tambahkan jenis pertama.</td></tr>';
        } catch (kesalahan) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center text-danger py-4">' + aman(kesalahan.message) + '</td></tr>';
        }
    }

    function resetForm() {
        form.reset();
        document.getElementById('jenisId').value = '';
        document.getElementById('warnaJenis').value = '#2878C7';
        form.querySelector('.modal-title').textContent = 'Tambah Jenis Agenda';
    }

    document.getElementById('tambahJenis').addEventListener('click', function () {
        resetForm();
        modal.show();
    });

    document.getElementById('cariJenis').addEventListener('input', function () {
        clearTimeout(window.timerCariJenisAgenda);
        window.timerCariJenisAgenda = setTimeout(muat, 250);
    });

    tbody.addEventListener('click', async function (event) {
        const tombolUbah = event.target.closest('[data-ubah]');
        const tombolStatus = event.target.closest('[data-status]');
        const tombolHapus = event.target.closest('[data-hapus]');

        if (tombolUbah) {
            try {
                const respons = await fetch(endpoint + '/data', {credentials:'same-origin', headers:{'Accept':'application/json'}});
                const hasil = await respons.json();
                if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Data gagal dimuat.');
                const jenis = hasil.data.find(item => Number(item.id) === Number(tombolUbah.dataset.ubah));
                if (!jenis) throw new Error('Jenis agenda tidak ditemukan.');
                resetForm();
                document.getElementById('jenisId').value = jenis.id;
                document.getElementById('namaJenis').value = jenis.nama_jenis;
                document.getElementById('warnaJenis').value = jenis.warna || '#2878C7';
                form.querySelector('.modal-title').textContent = 'Ubah Jenis Agenda';
                modal.show();
            } catch (kesalahan) {
                Swal.fire('Gagal', kesalahan.message, 'error');
            }
        }

        if (tombolStatus) {
            const arsip = tombolStatus.textContent.trim() === 'Nonaktifkan';
            const konfirmasi = await Swal.fire({
                title: arsip ? 'Nonaktifkan jenis agenda?' : 'Aktifkan jenis agenda?',
                text: arsip ? 'Jenis ini tidak lagi muncul pada pilihan agenda baru. Agenda lama tetap tersimpan.' : 'Jenis ini akan tersedia kembali pada formulir agenda.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: arsip ? 'Ya, nonaktifkan' : 'Ya, aktifkan',
                cancelButtonText: 'Batal',
                reverseButtons: true
            });
            if (!konfirmasi.isConfirmed) return;
            try {
                const fd = new FormData();
                const token = form.querySelector('input[type=hidden]');
                fd.append(token.name, token.value);
                const respons = await fetch(endpoint + '/' + tombolStatus.dataset.status + '/status', {
                    method:'POST', body:fd, credentials:'same-origin',
                    headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}
                });
                const hasil = await respons.json();
                if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Status gagal diubah.');
                await muat();
                Swal.fire({toast:true,position:'top-end',icon:'success',title:hasil.pesan,showConfirmButton:false,timer:1800});
            } catch (kesalahan) {
                Swal.fire('Tidak dapat mengubah status', kesalahan.message, 'error');
            }
        }
        if (tombolHapus) {
            const konfirmasi = await Swal.fire({
                title: 'Hapus jenis agenda?',
                text: 'Penghapusan hanya dapat dilakukan jika jenis ini belum pernah digunakan oleh agenda.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc3545',
                reverseButtons: true
            });
            if (!konfirmasi.isConfirmed) return;
            try {
                const fd = new FormData();
                const token = form.querySelector('input[type=hidden]');
                fd.append(token.name, token.value);
                const respons = await fetch(endpoint + '/' + tombolHapus.dataset.hapus + '/hapus', {
                    method: 'POST', body: fd, credentials: 'same-origin',
                    headers: {'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}
                });
                const hasil = await respons.json();
                if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Jenis agenda gagal dihapus.');
                await muat();
                Swal.fire({toast:true,position:'top-end',icon:'success',title:hasil.pesan,showConfirmButton:false,timer:1800});
            } catch (kesalahan) {
                Swal.fire('Tidak dapat menghapus', kesalahan.message, 'error');
            }
        }

    });

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        const tombol = form.querySelector('[type=submit]');
        tombol.disabled = true;
        tombol.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...';
        try {
            const respons = await fetch(endpoint + '/simpan', {
                method:'POST', body:new FormData(form), credentials:'same-origin',
                headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}
            });
            const hasil = await respons.json();
            if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Jenis agenda gagal disimpan.');
            modal.hide();
            await muat();
            Swal.fire({toast:true,position:'top-end',icon:'success',title:hasil.pesan,showConfirmButton:false,timer:1800});
        } catch (kesalahan) {
            Swal.fire('Tidak dapat menyimpan', kesalahan.message, 'error');
        } finally {
            tombol.disabled = false;
            tombol.textContent = 'Simpan Jenis';
        }
    });

    muat();
});
</script>
<?= $this->endSection() ?>
