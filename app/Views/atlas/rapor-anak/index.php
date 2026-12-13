<?= $this->extend('atlas/layout') ?>

<?= $this->section('konten') ?>
<div class="rapor-halaman">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <p class="text-secondary small mb-1">WORKSPACE HOME <span class="mx-1">/</span> PENDIDIKAN</p>
            <h4 class="fw-semibold mb-1">Rapor Anak</h4>
            <p class="text-secondary mb-0">Kelola data anak, sekolah, kelas, dan riwayat hasil belajar.</p>
        </div>
        <button class="btn btn-primary rounded-3 px-3" type="button" data-bs-toggle="modal" data-bs-target="#modalAnak">
            <i class="bi bi-person-plus me-1"></i> Tambah Anak
        </button>
    </div>

    <div class="row g-3 mb-4" id="kartuRingkasan">
        <?php foreach ([['anak','Anak','people'],['sekolah','Sekolah','building'],['kelas','Kelas','mortarboard'],['tahun_ajaran','Tahun Ajaran','calendar3']] as [$kunci,$label,$ikon]): ?>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100 rapor-kartu">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rapor-ikon"><i class="bi bi-<?= $ikon ?>"></i></div>
                    <div><div class="small text-secondary"><?= $label ?></div><div class="fs-4 fw-semibold" data-ringkasan="<?= $kunci ?>">—</div></div>
                </div>
            </div>
        </div>
        <?php endforeach ?>
    </div>

    <div class="card border-0 shadow-sm rapor-kartu mb-4">
        <div class="card-header bg-transparent border-0 pt-3 px-3 px-lg-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div><h5 class="mb-1">Data Anak</h5><p class="text-secondary small mb-0">Pilih anak untuk mengembangkan riwayat pendidikan dan rapornya.</p></div>
                <span class="badge text-bg-light">Penilaian: ASAS</span>
            </div>
        </div>
        <div class="card-body px-3 px-lg-4">
            <div id="daftarAnak" class="row g-3">
                <div class="col-12 text-center text-secondary py-4"><span class="spinner-border spinner-border-sm me-2"></span>Memuat data...</div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rapor-kartu h-100">
                <div class="card-body p-3 p-lg-4">
                    <h5 class="mb-1">Sekolah</h5>
                    <p class="small text-secondary mb-3">Daftar sekolah akan menjadi navigasi utama menuju kelas.</p>
                    <div id="daftarSekolah" class="rapor-daftar"><div class="text-secondary small">Memuat data...</div></div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rapor-kartu h-100">
                <div class="card-body p-3 p-lg-4">
                    <h5 class="mb-1">Tahun Ajaran</h5>
                    <p class="small text-secondary mb-3">Riwayat semester disimpan berdasarkan tahun ajaran.</p>
                    <div id="daftarTahunAjaran" class="rapor-daftar"><div class="text-secondary small">Memuat data...</div></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalAnak" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 rounded-4" id="formAnak">
            <div class="modal-header border-0 px-4 pt-4">
                <div><h5 class="modal-title">Tambah Data Anak</h5><p class="small text-secondary mb-0">Lengkapi identitas anak.</p></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body px-4">
                <div class="mb-3"><label class="form-label">Nama Anak <span class="text-danger">*</span></label><input class="form-control rounded-3" name="nama_anak" maxlength="150" required></div>
                <div class="row g-3">
                    <div class="col-sm-6"><label class="form-label">Jenis Kelamin</label><select class="form-select rounded-3" name="jenis_kelamin"><option value="">Belum dipilih</option><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></div>
                    <div class="col-sm-6"><label class="form-label">Tanggal Lahir</label><input type="date" class="form-control rounded-3" name="tanggal_lahir"></div>
                </div>
                <div class="mt-3"><label class="form-label">Catatan</label><textarea class="form-control rounded-3" name="catatan" rows="2"></textarea></div>
                <div class="small text-secondary mt-3">Data hanya dapat diakses oleh akun pemilik pada workspace HOME.</div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4">
                <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary rounded-3" id="tombolSimpanAnak">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const urlData = '<?= site_url('home/rapor/data') ?>';
    const urlSimpan = '<?= site_url('home/rapor/anak/simpan') ?>';
    const form = document.getElementById('formAnak');
    const tombol = document.getElementById('tombolSimpanAnak');

    function token() {
        return {
            nama: document.querySelector('meta[name="csrf-name"]')?.content || '',
            hash: document.querySelector('meta[name="csrf-hash"]')?.content || ''
        };
    }
    function perbaruiToken(data) {
        if (data.csrf_hash) {
            const meta = document.querySelector('meta[name="csrf-hash"]');
            if (meta) meta.content = data.csrf_hash;
        }
    }
    function aman(teks) {
        const elemen = document.createElement('span');
        elemen.textContent = teks ?? '';
        return elemen.innerHTML;
    }
    function notifikasi(icon, title, text) {
        if (window.Swal) return Swal.fire({icon, title, text, confirmButtonText:'Mengerti', customClass:{popup:'rounded-4',confirmButton:'rounded-3'}});
        return Promise.resolve();
    }
    async function muatData() {
        const respons = await fetch(urlData, {headers:{'X-Requested-With':'XMLHttpRequest'}});
        const hasil = await respons.json();
        perbaruiToken(hasil);
        if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Data gagal dimuat.');
        const data = hasil.data;
        Object.entries({anak:data.jumlah_anak,sekolah:data.jumlah_sekolah,kelas:data.jumlah_kelas,tahun_ajaran:data.jumlah_tahun_ajaran}).forEach(([k,v]) => {
            const target = document.querySelector('[data-ringkasan="'+k+'"]');
            if (target) target.textContent = v;
        });
        const daftarAnak = document.getElementById('daftarAnak');
        daftarAnak.replaceChildren();
        if (!data.anak.length) {
            daftarAnak.innerHTML = '<div class="col-12"><div class="rapor-kosong"><i class="bi bi-person-heart"></i><div class="fw-semibold mt-2">Belum ada data anak</div><div class="small text-secondary">Tambahkan data anak untuk mulai mencatat pendidikan dan rapor.</div></div></div>';
        } else {
            data.anak.forEach(item => {
                const kolom = document.createElement('div');
                kolom.className = 'col-md-6 col-xl-4';
                kolom.innerHTML = '<div class="rapor-anak-item h-100"><div class="d-flex align-items-center gap-3"><div class="rapor-avatar"><i class="bi bi-person"></i></div><div class="min-w-0"><div class="fw-semibold text-truncate">'+aman(item.nama_anak)+'</div><div class="small text-secondary">'+(item.jenis_kelamin === 'L' ? 'Laki-laki' : item.jenis_kelamin === 'P' ? 'Perempuan' : 'Jenis kelamin belum diisi')+'</div></div></div><div class="small text-secondary mt-3">'+(item.tanggal_lahir ? 'Lahir: '+aman(item.tanggal_lahir) : 'Tanggal lahir belum diisi')+'</div><div class="mt-3 pt-2 border-top small text-primary">Riwayat pendidikan <i class="bi bi-arrow-right ms-1"></i></div></div>';
                daftarAnak.appendChild(kolom);
            });
        }
        const sekolah = document.getElementById('daftarSekolah');
        sekolah.replaceChildren();
        if (!data.sekolah.length) sekolah.innerHTML = '<div class="text-secondary small">Belum ada sekolah yang terdaftar.</div>';
        data.sekolah.forEach(item => {
            const baris = document.createElement('div');
            baris.className = 'rapor-baris';
            baris.innerHTML = '<div><div class="fw-semibold">'+aman(item.nama_sekolah)+'</div><div class="small text-secondary">'+aman(item.jenjang)+'</div></div><i class="bi bi-chevron-right text-secondary"></i>';
            sekolah.appendChild(baris);
        });
        const tahun = document.getElementById('daftarTahunAjaran');
        tahun.replaceChildren();
        if (!data.tahun_ajaran.length) tahun.innerHTML = '<div class="text-secondary small">Belum ada tahun ajaran yang terdaftar.</div>';
        data.tahun_ajaran.forEach(item => {
            const baris = document.createElement('div');
            baris.className = 'rapor-baris';
            baris.innerHTML = '<div class="fw-semibold">'+aman(item.label)+'</div><span class="badge text-bg-light">Aktif</span>';
            tahun.appendChild(baris);
        });
    }
    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        tombol.disabled = true;
        tombol.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan';
        try {
            const data = new FormData(form);
            const csrf = token();
            if (csrf.nama) data.append(csrf.nama, csrf.hash);
            const respons = await fetch(urlSimpan, {method:'POST',headers:{'X-Requested-With':'XMLHttpRequest'},body:data});
            const hasil = await respons.json();
            perbaruiToken(hasil);
            if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Data gagal disimpan.');
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAnak')).hide();
            form.reset();
            await muatData();
            await notifikasi('success','Berhasil',hasil.pesan);
        } catch (error) {
            await notifikasi('error','Tidak dapat menyimpan data',error.message);
        } finally {
            tombol.disabled = false;
            tombol.textContent = 'Simpan Data';
        }
    });
    muatData().catch(error => {
        document.getElementById('daftarAnak').textContent = error.message;
        notifikasi('error','Gagal memuat Rapor Anak',error.message);
    });
});
</script>
<?= $this->endSection() ?>
