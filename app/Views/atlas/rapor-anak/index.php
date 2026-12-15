<?= $this->extend('atlas/layout') ?>

<?= $this->section('konten') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/rapor-anak.css') ?>?v=1.0.0">
<div class="rapor-halaman">
    <div class="rapor-page-hero">
        <div>
            <p class="rapor-eyebrow mb-2">WORKSPACE HOME <span class="mx-1">/</span> PENDIDIKAN</p>
            <h3 class="fw-bold mb-1">Kelola Data Rapor</h3>
            <p class="text-secondary mb-0">Kelola data anak, sekolah, kelas, dan riwayat hasil belajar dalam satu tempat.</p>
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
            <div class="mt-3">
                <button class="btn btn-sm btn-light rounded-3" type="button" data-bs-toggle="collapse" data-bs-target="#panelAnakNonaktif">Data Anak Nonaktif <span class="badge text-bg-secondary ms-1" id="jumlahAnakNonaktif">0</span></button>
                <div class="collapse mt-2" id="panelAnakNonaktif"><div id="daftarAnakNonaktif" class="row g-2"></div></div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rapor-kartu h-100">
                <div class="card-body p-3 p-lg-4">
                    <div class="d-flex align-items-center justify-content-between gap-2"><h5 class="mb-1">Sekolah</h5><button class="btn btn-sm btn-outline-primary rounded-3" data-bs-toggle="modal" data-bs-target="#modalSekolah"><i class="bi bi-plus-lg me-1"></i>Tambah</button></div>
                    <p class="small text-secondary mb-3">Pilih sekolah untuk mengelola kelas dan mata pelajaran.</p>
                    <div id="daftarSekolah" class="rapor-daftar"><div class="text-secondary small">Memuat data...</div></div>
                    <div class="mt-3"><button class="btn btn-sm btn-light rounded-3" type="button" data-bs-toggle="collapse" data-bs-target="#panelSekolahNonaktif">Sekolah Nonaktif <span class="badge text-bg-secondary ms-1" id="jumlahSekolahNonaktif">0</span></button><div class="collapse mt-2" id="panelSekolahNonaktif"><div id="daftarSekolahNonaktif" class="rapor-daftar"></div></div></div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rapor-kartu h-100">
                <div class="card-body p-3 p-lg-4">
                    <div class="d-flex align-items-center justify-content-between gap-2"><h5 class="mb-1">Tahun Ajaran</h5><button class="btn btn-sm btn-outline-primary rounded-3" data-bs-toggle="modal" data-bs-target="#modalTahun"><i class="bi bi-plus-lg me-1"></i>Tambah</button></div>
                    <p class="small text-secondary mb-3">Riwayat semester disimpan berdasarkan tahun ajaran.</p>
                    <div id="daftarTahunAjaran" class="rapor-daftar"><div class="text-secondary small">Memuat data...</div></div>
                    <div class="mt-3"><button class="btn btn-sm btn-light rounded-3" type="button" data-bs-toggle="collapse" data-bs-target="#panelTahunNonaktif">Tahun Ajaran Nonaktif <span class="badge text-bg-secondary ms-1" id="jumlahTahunNonaktif">0</span></button><div class="collapse mt-2" id="panelTahunNonaktif"><div id="daftarTahunAjaranNonaktif" class="rapor-daftar"></div></div></div>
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
                <input type="hidden" name="id" value=""><div class="mb-3"><label class="form-label">Nama Anak <span class="text-danger">*</span></label><input class="form-control rounded-3" name="nama_anak" maxlength="150" required></div>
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


<div class="modal fade" id="modalSekolah" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form class="modal-content rounded-4 border-0" id="formSekolah"><div class="modal-header border-0 px-4 pt-4"><h5 class="modal-title">Tambah Sekolah</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body px-4"><input type="hidden" name="id" value=""><label class="form-label">Nama Sekolah *</label><input class="form-control rounded-3 mb-3" name="nama_sekolah" required maxlength="180"><label class="form-label">Jenjang</label><select class="form-select rounded-3 mb-3" name="jenjang"><option>SD</option><option>MI</option><option>SMP</option><option>MTs</option><option>SMA</option><option>MA</option><option>SMK</option><option>TK</option><option>PAUD</option><option value="LAINNYA">Lainnya</option></select><label class="form-label">Alamat</label><input class="form-control rounded-3" name="alamat" maxlength="255"></div><div class="modal-footer border-0 px-4 pb-4"><button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary rounded-3">Simpan</button></div></form></div></div>
<div class="modal fade" id="modalTahun" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form class="modal-content rounded-4 border-0" id="formTahun"><div class="modal-header border-0 px-4 pt-4"><h5 class="modal-title">Tambah Tahun Ajaran</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body px-4"><input type="hidden" name="id" value=""><div class="row g-3"><div class="col-6"><label class="form-label">Tahun Mulai</label><input type="number" class="form-control rounded-3" name="tahun_mulai" min="2000" max="2100" required></div><div class="col-6"><label class="form-label">Tahun Selesai</label><input type="number" class="form-control rounded-3" name="tahun_selesai" min="2001" max="2101" required></div></div><div class="small text-secondary mt-2">Contoh: 2026 dan 2027.</div></div><div class="modal-footer border-0 px-4 pb-4"><button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary rounded-3">Simpan</button></div></form></div></div>
<div class="modal fade" id="modalDetailSekolah" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content rounded-4 border-0"><div class="modal-header border-0 px-4 pt-4"><div><h5 class="modal-title" id="judulDetailSekolah">Sekolah</h5><div class="small text-secondary">Kelola kelas dan mata pelajaran</div></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body px-4"><input type="hidden" id="sekolahTerpilih"><div class="row g-3"><div class="col-md-6"><form id="formKelas"><input type="hidden" name="id" value=""><h6>Kelas</h6><label class="form-label small">Nama Kelas *</label><input class="form-control rounded-3 mb-2" name="nama_kelas" required><label class="form-label small">Tingkat</label><input class="form-control rounded-3 mb-2" name="tingkat"><button class="btn btn-sm btn-outline-primary rounded-3">Tambah Kelas</button></form><ul class="nav nav-pills nav-fill gap-1 mt-3" role="tablist"><li class="nav-item"><button class="nav-link active py-1" data-bs-toggle="tab" data-bs-target="#kelasAktif" type="button">Aktif</button></li><li class="nav-item"><button class="nav-link py-1" data-bs-toggle="tab" data-bs-target="#kelasNonaktif" type="button">Nonaktif</button></li></ul><div class="tab-content small mt-2"><div class="tab-pane fade show active" id="kelasAktif"><div id="daftarKelasSekolah"></div></div><div class="tab-pane fade" id="kelasNonaktif"><div id="daftarKelasNonaktif"></div></div></div></div><div class="col-md-6"><form id="formMapel"><input type="hidden" name="id" value=""><h6>Mata Pelajaran</h6><label class="form-label small">Nama Mata Pelajaran *</label><input class="form-control rounded-3 mb-2" name="nama_mata_pelajaran" required><label class="form-label small">Kelompok</label><input class="form-control rounded-3 mb-2" name="kelompok"><button class="btn btn-sm btn-outline-primary rounded-3">Tambah Mata Pelajaran</button></form><ul class="nav nav-pills nav-fill gap-1 mt-3" role="tablist"><li class="nav-item"><button class="nav-link active py-1" data-bs-toggle="tab" data-bs-target="#mapelAktif" type="button">Aktif</button></li><li class="nav-item"><button class="nav-link py-1" data-bs-toggle="tab" data-bs-target="#mapelNonaktif" type="button">Nonaktif</button></li></ul><div class="tab-content small mt-2"><div class="tab-pane fade show active" id="mapelAktif"><div id="daftarMapelSekolah"></div></div><div class="tab-pane fade" id="mapelNonaktif"><div id="daftarMapelNonaktif"></div></div></div></div></div></div></div></div></div>
<div class="modal fade" id="modalRiwayat" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form class="modal-content rounded-4 border-0" id="formRiwayat"><div class="modal-header border-0 px-4 pt-4"><h5 class="modal-title">Tambah Riwayat Pendidikan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body px-4"><input type="hidden" name="anak_id" id="riwayatAnakId"><div class="mb-3"><label class="form-label">Sekolah</label><select class="form-select rounded-3" name="sekolah_id" id="pilihSekolahRiwayat" required><option value="">Pilih sekolah</option></select></div><div class="mb-3"><label class="form-label">Kelas</label><select class="form-select rounded-3" name="kelas_id" id="pilihKelasRiwayat" required><option value="">Pilih sekolah terlebih dahulu</option></select></div><div class="mb-3"><label class="form-label">Tahun Ajaran</label><select class="form-select rounded-3" name="tahun_ajaran_id" id="pilihTahunRiwayat" required><option value="">Pilih tahun ajaran</option></select></div><div class="mb-3"><label class="form-label">Semester</label><select class="form-select rounded-3" name="semester" required><option value="Ganjil">Ganjil</option><option value="Genap">Genap</option></select></div></div><div class="modal-footer border-0 px-4 pb-4"><button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary rounded-3">Simpan Riwayat</button></div></form></div></div>
<div class="modal fade" id="modalNilaiAsas" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-lg"><form class="modal-content rounded-4 border-0" id="formNilaiAsas"><div class="modal-header border-0 px-4 pt-4"><div><h5 class="modal-title">Input Nilai ASAS</h5><div class="small text-secondary">Nilai menggunakan skala 0–100.</div></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body px-4"><input type="hidden" id="nilaiRiwayatId"><div id="daftarInputNilai" class="row g-3"></div></div><div class="modal-footer border-0 px-4 pb-4"><button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary rounded-3">Simpan Nilai</button></div></form></div></div>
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
    function amanAtribut(teks) {
        return aman(teks).replace(/\"/g, '&quot;').replace(/'/g, '&#39;');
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
                kolom.innerHTML = '<div class="rapor-anak-item h-100"><div class="d-flex align-items-center gap-3"><div class="rapor-avatar"><i class="bi bi-person"></i></div><div class="min-w-0"><div class="fw-semibold text-truncate">'+aman(item.nama_anak)+'</div><div class="small text-secondary">'+(item.jenis_kelamin === 'L' ? 'Laki-laki' : item.jenis_kelamin === 'P' ? 'Perempuan' : 'Jenis kelamin belum diisi')+'</div></div></div><div class="small text-secondary mt-3">'+(item.tanggal_lahir ? 'Lahir: '+aman(item.tanggal_lahir) : 'Tanggal lahir belum diisi')+'</div><div class="d-flex gap-2 mt-3"><button type="button" class="btn btn-sm btn-outline-secondary tombol-edit-anak" data-id="'+item.id+'" data-nama="'+amanAtribut(item.nama_anak)+'" data-gender="'+(item.jenis_kelamin||'')+'" data-tanggal="'+(item.tanggal_lahir||'')+'">Edit</button><button type="button" class="btn btn-sm btn-outline-danger tombol-status" data-jenis="anak" data-id="'+item.id+'" data-status="0">Nonaktifkan</button></div><button type="button" class="btn btn-sm btn-outline-primary rounded-3 mt-2 w-100 tombol-riwayat" data-id="'+item.id+'" data-nama="'+amanAtribut(item.nama_anak)+'">Riwayat Pendidikan</button><div class="daftar-riwayat-anak mt-2" data-riwayat-anak="'+item.id+'"></div></div>';
                daftarAnak.appendChild(kolom);
            });
        }
        const sekolah = document.getElementById('daftarSekolah');
        sekolah.replaceChildren();
        if (!data.sekolah.length) sekolah.innerHTML = '<div class="text-secondary small">Belum ada sekolah yang terdaftar.</div>';
        data.sekolah.forEach(item => {
            const baris = document.createElement('div');
            baris.className = 'rapor-baris';
            baris.innerHTML = '<button type="button" class="btn btn-link text-start text-decoration-none p-0 tombol-sekolah" data-id="'+item.id+'" data-nama="'+amanAtribut(item.nama_sekolah)+'"><div class="fw-semibold">'+aman(item.nama_sekolah)+'</div><div class="small text-secondary">'+aman(item.jenjang)+'</div></button><div class="d-flex gap-1"><button type="button" class="btn btn-sm btn-outline-secondary tombol-edit-sekolah" data-id="'+item.id+'" data-nama="'+amanAtribut(item.nama_sekolah)+'" data-jenjang="'+amanAtribut(item.jenjang)+'">Edit</button><button type="button" class="btn btn-sm btn-outline-danger tombol-status" data-jenis="sekolah" data-id="'+item.id+'" data-status="0">Nonaktifkan</button></div>';
            sekolah.appendChild(baris);
        });
        const tahun = document.getElementById('daftarTahunAjaran');
        tahun.replaceChildren();
        if (!data.tahun_ajaran.length) tahun.innerHTML = '<div class="text-secondary small">Belum ada tahun ajaran yang terdaftar.</div>';
        data.tahun_ajaran.forEach(item => {
            const baris = document.createElement('div');
            baris.className = 'rapor-baris';
            baris.innerHTML = '<div class="fw-semibold flex-grow-1">'+aman(item.label)+'</div><button type="button" class="btn btn-sm btn-outline-secondary tombol-edit-tahun" data-id="'+item.id+'" data-mulai="'+item.tahun_mulai+'" data-selesai="'+item.tahun_selesai+'">Edit</button><button type="button" class="btn btn-sm btn-outline-danger tombol-status" data-jenis="tahun-ajaran" data-id="'+item.id+'" data-status="0">Nonaktifkan</button>';
            tahun.appendChild(baris);
        });

        const anakNonaktif=document.getElementById('daftarAnakNonaktif');
        anakNonaktif.replaceChildren();
        document.getElementById('jumlahAnakNonaktif').textContent=(data.anak_nonaktif||[]).length;
        (data.anak_nonaktif||[]).forEach(item=>{
            const kolom=document.createElement('div');kolom.className='col-12 col-md-6';
            kolom.innerHTML='<div class="rapor-baris"><div class="flex-grow-1"><div class="fw-semibold">'+aman(item.nama_anak)+'</div><div class="small text-secondary">Nonaktif</div></div><button type="button" class="btn btn-sm btn-outline-success tombol-status" data-jenis="anak" data-id="'+item.id+'" data-status="1">Aktifkan</button></div>';
            anakNonaktif.appendChild(kolom);
        });
        if(!(data.anak_nonaktif||[]).length)anakNonaktif.innerHTML='<div class="small text-secondary py-2">Tidak ada data anak nonaktif.</div>';

        const sekolahNonaktif=document.getElementById('daftarSekolahNonaktif');
        sekolahNonaktif.replaceChildren();
        document.getElementById('jumlahSekolahNonaktif').textContent=(data.sekolah_nonaktif||[]).length;
        (data.sekolah_nonaktif||[]).forEach(item=>{
            const baris=document.createElement('div');baris.className='rapor-baris';
            baris.innerHTML='<div class="flex-grow-1"><div class="fw-semibold">'+aman(item.nama_sekolah)+'</div><div class="small text-secondary">'+aman(item.jenjang)+' · Nonaktif</div></div><button type="button" class="btn btn-sm btn-outline-success tombol-status" data-jenis="sekolah" data-id="'+item.id+'" data-status="1">Aktifkan</button>';
            sekolahNonaktif.appendChild(baris);
        });
        if(!(data.sekolah_nonaktif||[]).length)sekolahNonaktif.innerHTML='<div class="small text-secondary py-2">Tidak ada sekolah nonaktif.</div>';

        const tahunNonaktif=document.getElementById('daftarTahunAjaranNonaktif');
        tahunNonaktif.replaceChildren();
        document.getElementById('jumlahTahunNonaktif').textContent=(data.tahun_ajaran_nonaktif||[]).length;
        (data.tahun_ajaran_nonaktif||[]).forEach(item=>{
            const baris=document.createElement('div');baris.className='rapor-baris';
            baris.innerHTML='<div class="fw-semibold flex-grow-1">'+aman(item.label)+'</div><button type="button" class="btn btn-sm btn-outline-success tombol-status" data-jenis="tahun-ajaran" data-id="'+item.id+'" data-status="1">Aktifkan</button>';
            tahunNonaktif.appendChild(baris);
        });
        if(!(data.tahun_ajaran_nonaktif||[]).length)tahunNonaktif.innerHTML='<div class="small text-secondary py-2">Tidak ada tahun ajaran nonaktif.</div>';
    }

    document.getElementById('daftarAnak').addEventListener('click', e => {
        const b=e.target.closest('.tombol-edit-anak'); if(!b)return;
        form.reset(); form.querySelector('[name="id"]').value=b.dataset.id;
        form.querySelector('[name="nama_anak"]').value=b.dataset.nama;
        form.querySelector('[name="jenis_kelamin"]').value=b.dataset.gender;
        form.querySelector('[name="tanggal_lahir"]').value=b.dataset.tanggal;
        document.querySelector('#modalAnak .modal-title').textContent='Ubah Data Anak';
        tombol.textContent='Simpan Perubahan';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAnak')).show();
    });
    document.getElementById('modalAnak').addEventListener('hidden.bs.modal',()=>{
        form.reset(); form.querySelector('[name="id"]').value='';
        document.querySelector('#modalAnak .modal-title').textContent='Tambah Data Anak'; tombol.textContent='Simpan Data';
    });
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
    window.atlasMuatRaporData = muatData;
    muatData().catch(error => {
        document.getElementById('daftarAnak').textContent = error.message;
        notifikasi('error','Gagal memuat Rapor Anak',error.message);
    });
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const dasar='<?= site_url('home/rapor') ?>';
    const csrfNama=document.querySelector('meta[name="csrf-name"]')?.content || '';
    const csrfMeta=document.querySelector('meta[name="csrf-hash"]');
    const modal=(id)=>bootstrap.Modal.getOrCreateInstance(document.getElementById(id));
    const toast=async(pesan,icon='success')=>{if(window.Swal) await Swal.fire({icon,title:icon==='success'?'Berhasil':'Perhatian',text:pesan,confirmButtonText:'Mengerti',customClass:{popup:'rounded-4',confirmButton:'rounded-3'}});};
    async function kirim(url,form){
        const data=new FormData(form);
        if(csrfNama && csrfMeta) data.append(csrfNama,csrfMeta.content);
        const response=await fetch(url,{method:'POST',headers:{'X-Requested-With':'XMLHttpRequest'},body:data});
        const hasil=await response.json();
        if(hasil.csrf_hash && csrfMeta) csrfMeta.content=hasil.csrf_hash;
        if(!response.ok || !hasil.berhasil) throw new Error(hasil.pesan||'Permintaan gagal diproses.');
        return hasil;
    }
    async function ambil(url){
        const response=await fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest'}});
        const hasil=await response.json();
        if(hasil.csrf_hash && csrfMeta) csrfMeta.content=hasil.csrf_hash;
        if(!response.ok || !hasil.berhasil) throw new Error(hasil.pesan||'Data gagal dimuat.');
        return hasil.data;
    }
    async function submitForm(id,url,selesai){
        const form=document.getElementById(id);
        form.addEventListener('submit',async e=>{
            e.preventDefault();
            const btn=form.querySelector('[type="submit"],button:not([type])');
            if(btn) btn.disabled=true;
            try{const hasil=await kirim(dasar+url,form);form.reset();await selesai();await toast(hasil.pesan); }
            catch(err){await toast(err.message,'error');}
            finally{if(btn) btn.disabled=false;}
        });
    }

    document.getElementById('daftarSekolah').addEventListener('click',e=>{
        const b=e.target.closest('.tombol-edit-sekolah'); if(!b)return;
        const f=document.getElementById('formSekolah'); f.reset(); f.querySelector('[name="id"]').value=b.dataset.id;
        f.querySelector('[name="nama_sekolah"]').value=b.dataset.nama; f.querySelector('[name="jenjang"]').value=b.dataset.jenjang;
        document.querySelector('#modalSekolah .modal-title').textContent='Ubah Sekolah'; modal('modalSekolah').show();
    });
    document.getElementById('modalSekolah').addEventListener('hidden.bs.modal',()=>{
        const f=document.getElementById('formSekolah'); f.reset(); f.querySelector('[name="id"]').value='';
        document.querySelector('#modalSekolah .modal-title').textContent='Tambah Sekolah';
    });
    document.getElementById('daftarTahunAjaran').addEventListener('click',e=>{
        const b=e.target.closest('.tombol-edit-tahun'); if(!b)return;
        const f=document.getElementById('formTahun'); f.reset(); f.querySelector('[name="id"]').value=b.dataset.id;
        f.querySelector('[name="tahun_mulai"]').value=b.dataset.mulai; f.querySelector('[name="tahun_selesai"]').value=b.dataset.selesai;
        document.querySelector('#modalTahun .modal-title').textContent='Ubah Tahun Ajaran'; modal('modalTahun').show();
    });
    document.getElementById('modalTahun').addEventListener('hidden.bs.modal',()=>{
        const f=document.getElementById('formTahun'); f.reset(); f.querySelector('[name="id"]').value='';
        document.querySelector('#modalTahun .modal-title').textContent='Tambah Tahun Ajaran';
    });
    document.addEventListener('click',async e=>{
        const b=e.target.closest('.tombol-status');if(!b)return;
        if(!window.Swal)return;
        const jenis=b.dataset.jenis,id=b.dataset.id,status=Number(b.dataset.status);
        const aktifkan=status===1;
        const konfirmasi=await Swal.fire({icon:aktifkan?'question':'warning',title:'Konfirmasi',text:aktifkan?'Aktifkan kembali data ini? Data akan tersedia untuk digunakan pada riwayat pendidikan baru. Riwayat dan nilai lama tetap dipertahankan.':'Nonaktifkan data ini? Data riwayat dan nilai yang telah tersimpan tidak akan dihapus.',showCancelButton:true,confirmButtonText:aktifkan?'Ya, aktifkan kembali':'Ya, nonaktifkan',cancelButtonText:'Batal',customClass:{popup:'rounded-4',confirmButton:'rounded-3',cancelButton:'rounded-3'}});
        if(!konfirmasi.isConfirmed)return;
        try{
            const data=new FormData();data.append('status_aktif',String(status));
            if(csrfNama&&csrfMeta)data.append(csrfNama,csrfMeta.content);
            const response=await fetch(dasar+'/'+jenis+'/'+id+'/status',{method:'POST',headers:{'X-Requested-With':'XMLHttpRequest'},body:data});
            const hasil=await response.json();if(hasil.csrf_hash&&csrfMeta)csrfMeta.content=hasil.csrf_hash;
            if(!response.ok||!hasil.berhasil)throw new Error(hasil.pesan||'Status gagal diubah.');
            if(window.atlasMuatRaporData)await window.atlasMuatRaporData();
            const sekolahId=document.getElementById('sekolahTerpilih').value;
            if(sekolahId && (jenis==='kelas'||jenis==='mata-pelajaran'))await muatDetailSekolah(sekolahId);
            await toast(hasil.pesan);
        }catch(err){await toast(err.message,'error');}
    });
    submitForm('formSekolah','/sekolah/simpan',async()=>{modal('modalSekolah').hide();if(window.atlasMuatRaporData) await window.atlasMuatRaporData();});
    submitForm('formTahun','/tahun-ajaran/simpan',async()=>{modal('modalTahun').hide();if(window.atlasMuatRaporData) await window.atlasMuatRaporData();});
    document.getElementById('daftarSekolah').addEventListener('click',async e=>{
        const tombol=e.target.closest('.tombol-sekolah');if(!tombol)return;
        const id=tombol.dataset.id;
        document.getElementById('sekolahTerpilih').value=id;
        document.getElementById('judulDetailSekolah').textContent=tombol.dataset.nama;
        try{await muatDetailSekolah(id);modal('modalDetailSekolah').show();}
        catch(err){toast(err.message,'error');}
    });
    document.getElementById('daftarKelasSekolah').addEventListener('click',e=>{
        const b=e.target.closest('[data-edit-kelas]');if(!b)return;
        const f=document.getElementById('formKelas');f.querySelector('[name="id"]').value=b.dataset.id;
        f.querySelector('[name="nama_kelas"]').value=b.dataset.nama;f.querySelector('[name="tingkat"]').value=b.dataset.tingkat;
        f.querySelector('button').textContent='Simpan Perubahan';
    });
    document.getElementById('daftarMapelSekolah').addEventListener('click',e=>{
        const b=e.target.closest('[data-edit-mapel]');if(!b)return;
        const f=document.getElementById('formMapel');f.querySelector('[name="id"]').value=b.dataset.id;
        f.querySelector('[name="nama_mata_pelajaran"]').value=b.dataset.nama;f.querySelector('[name="kelompok"]').value=b.dataset.kelompok;
        f.querySelector('button').textContent='Simpan Perubahan';
    });
    async function muatDetailSekolah(id){
        const data=await ambil(dasar+'/sekolah/'+id+'/data');
        const renderBaris=(item,jenis,nonaktif=false)=>{
            const mapel=jenis==='mata-pelajaran';
            const nama=mapel?item.nama_mata_pelajaran:item.nama_kelas;
            const info=mapel?(item.kelompok||''):(item.tingkat||'');
            const edit=nonaktif?'':('<button type="button" class="btn btn-sm btn-outline-secondary" '+(mapel?'data-edit-mapel':'data-edit-kelas')+' data-id="'+item.id+'" data-nama="'+amanAtribut(nama)+'" '+(mapel?'data-kelompok="'+amanAtribut(info)+'"':'data-tingkat="'+amanAtribut(info)+'"')+'>Edit</button>');
            const aksi=nonaktif
                ? '<button type="button" class="btn btn-sm btn-outline-success tombol-status" data-jenis="'+jenis+'" data-id="'+item.id+'" data-status="1">Aktifkan Kembali</button>'
                : '<button type="button" class="btn btn-sm btn-outline-danger tombol-status" data-jenis="'+jenis+'" data-id="'+item.id+'" data-status="0">Nonaktifkan</button>';
            return '<div class="py-2 border-bottom d-flex align-items-center gap-2"><span class="flex-grow-1">'+esc(nama)+(info?' <span class="text-secondary">'+esc(info)+'</span>':'')+'</span>'+edit+aksi+'</div>';
        };
        const isi=(id,items,jenis,nonaktif=false)=>{
            document.getElementById(id).innerHTML=items.length?items.map(x=>renderBaris(x,jenis,nonaktif)).join(''):'<div class="text-secondary py-2">'+(nonaktif?'Tidak ada data nonaktif.':'Belum ada data.')+'</div>';
        };
        isi('daftarKelasSekolah',data.kelas,'kelas');
        isi('daftarKelasNonaktif',data.kelas_nonaktif||[],'kelas',true);
        isi('daftarMapelSekolah',data.mata_pelajaran,'mata-pelajaran');
        isi('daftarMapelNonaktif',data.mata_pelajaran_nonaktif||[],'mata-pelajaran',true);
    }
    function esc(value){const el=document.createElement('span');el.textContent=value??'';return el.innerHTML;}
    // Helper atribut harus tersedia pada scope skrip pengelola sekolah.
    function amanAtribut(value){return esc(value).replace(/\"/g,'&quot;').replace(/'/g,'&#39;');}
    async function muatKelas(id){
        const kelas=await ambil(dasar+'/sekolah/'+id+'/data');
        const select=document.getElementById('pilihKelasRiwayat');
        select.innerHTML='<option value="">Pilih kelas</option>'+kelas.kelas.map(x=>'<option value="'+x.id+'">'+esc(x.nama_kelas)+'</option>').join('');
    }
    submitForm('formKelas','/kelas/simpan',async()=>{const id=document.getElementById('sekolahTerpilih').value;const f=document.getElementById('formKelas');f.reset();f.querySelector('[name="id"]').value='';f.querySelector('button').textContent='Tambah Kelas';await muatDetailSekolah(id);});
    submitForm('formMapel','/mata-pelajaran/simpan',async()=>{const id=document.getElementById('sekolahTerpilih').value;const f=document.getElementById('formMapel');f.reset();f.querySelector('[name="id"]').value='';f.querySelector('button').textContent='Tambah Mata Pelajaran';await muatDetailSekolah(id);});
    ['formKelas','formMapel'].forEach(id=>document.getElementById(id).addEventListener('submit',()=>{
        const sekolah=document.getElementById('sekolahTerpilih').value;
        let hidden=document.querySelector('#'+id+' input[name="sekolah_id"]');
        if(!hidden){hidden=document.createElement('input');hidden.type='hidden';hidden.name='sekolah_id';document.getElementById(id).appendChild(hidden);}
        hidden.value=sekolah;
    },true));
    const sekolahSelect=document.getElementById('pilihSekolahRiwayat');
    const tahunSelect=document.getElementById('pilihTahunRiwayat');
    async function isiPilihan(){
        const data=await ambil(dasar+'/data');
        sekolahSelect.innerHTML='<option value="">Pilih sekolah</option>'+data.sekolah.map(x=>'<option value="'+x.id+'">'+esc(x.nama_sekolah)+'</option>').join('');
        tahunSelect.innerHTML='<option value="">Pilih tahun ajaran</option>'+data.tahun_ajaran.map(x=>'<option value="'+x.id+'">'+esc(x.label)+'</option>').join('');
    }
    sekolahSelect.addEventListener('change',()=>muatKelas(sekolahSelect.value).catch(e=>toast(e.message,'error')));
    document.getElementById('daftarAnak').addEventListener('click',async e=>{
        const tombol=e.target.closest('.tombol-riwayat');if(!tombol)return;
        document.getElementById('riwayatAnakId').value=tombol.dataset.id;
        try{await isiPilihan();modal('modalRiwayat').show();}
        catch(err){toast(err.message,'error');}
    });
    submitForm('formRiwayat','/riwayat/simpan',async()=>{const anakId=document.getElementById('riwayatAnakId').value;modal('modalRiwayat').hide();const target=document.querySelector('[data-riwayat-anak="'+anakId+'"]');if(target)target.dataset.loaded='0';if(window.atlasMuatRaporData)await window.atlasMuatRaporData();});
    document.getElementById('daftarAnak').addEventListener('click',async e=>{
        const tombol=e.target.closest('.tombol-nilai-asas');if(!tombol)return;
        const riwayatId=tombol.dataset.riwayat;
        try{
            const [data, nilai]=await Promise.all([ambil(dasar+'/sekolah/'+tombol.dataset.sekolah+'/data'),ambil(dasar+'/riwayat/'+riwayatId+'/nilai')]);
            document.getElementById('nilaiRiwayatId').value=riwayatId;
            const existing={};nilai.forEach(x=>{if(x.mata_pelajaran_id)existing[x.mata_pelajaran_id]=x.nilai;});
            const riwayatAktif=Number(tombol.dataset.status)===1;
            const judulNilai=document.querySelector('#modalNilaiAsas .modal-title');
            judulNilai.textContent=riwayatAktif?'Input Nilai ASAS':'Riwayat Nilai ASAS (Hanya Lihat)';
            const aktif=data.mata_pelajaran.map(x=>{
                const nilaiAda=existing[x.id]??'';
                return '<div class="col-md-6"><label class="form-label">'+esc(x.nama_mata_pelajaran)+'</label><input class="form-control rounded-3" type="number" name="nilai['+x.id+']" min="0" max="100" step="0.01" value="'+nilaiAda+'" '+(riwayatAktif?'required':'disabled readonly')+'></div>';
            });
            const nonaktif=(data.mata_pelajaran_nonaktif||[]).filter(x=>existing[x.id]!==undefined).map(x=>'<div class="col-md-6"><label class="form-label">'+esc(x.nama_mata_pelajaran)+' <span class="text-secondary">(Nonaktif · nilai tersimpan)</span></label><input class="form-control rounded-3" type="number" value="'+existing[x.id]+'" disabled readonly></div>');
            document.getElementById('daftarInputNilai').innerHTML=aktif.concat(nonaktif).join('')||'<div class="text-secondary">Belum ada mata pelajaran untuk sekolah ini.</div>';
            document.querySelector('#formNilaiAsas button[type="submit"]').classList.toggle('d-none',!riwayatAktif);
            modal('modalNilaiAsas').show();
        }catch(err){toast(err.message,'error');}
    });
    document.getElementById('daftarAnak').addEventListener('click',async e=>{
        const tombol=e.target.closest('.tombol-riwayat');if(!tombol)return;
        const target=document.querySelector('[data-riwayat-anak="'+tombol.dataset.id+'"]');
        if(target.dataset.loaded==='1')return;
        try{
            const rows=await ambil(dasar+'/anak/'+tombol.dataset.id+'/riwayat');
            target.innerHTML=rows.map(x=>'<div class="small border-top py-2"><div class="fw-semibold">'+esc(x.tahun_ajaran)+' · '+esc(x.semester)+'</div><div class="text-secondary">'+esc(x.nama_sekolah)+' / '+esc(x.nama_kelas)+'</div><button type="button" class="btn btn-sm btn-link p-0 tombol-nilai-asas" data-riwayat="'+x.id+'" data-sekolah="'+x.sekolah_id+'" data-status="'+x.status_aktif+'">'+(Number(x.status_aktif)===1?'Kelola Nilai ASAS':'Lihat Nilai ASAS')+'</button></div>').join('')||'<div class="small text-secondary pt-2">Belum ada riwayat pendidikan.</div>';
            target.dataset.loaded='1';
        }catch(err){toast(err.message,'error');}
    });
    document.getElementById('modalNilaiAsas').addEventListener('hidden.bs.modal',()=>{
        document.querySelector('#modalNilaiAsas .modal-title').textContent='Input Nilai ASAS';
        document.querySelector('#formNilaiAsas button[type="submit"]').classList.remove('d-none');
        document.getElementById('daftarInputNilai').replaceChildren();
    });
    document.getElementById('formNilaiAsas').addEventListener('submit',async e=>{
        e.preventDefault();
        const id=document.getElementById('nilaiRiwayatId').value;
        const form=e.currentTarget;
        const tombol=form.querySelector('button[type="submit"]');
        if(tombol){tombol.disabled=true;tombol.dataset.teksAwal=tombol.textContent;tombol.textContent='Menyimpan...';}
        try{
            const hasil=await kirim(dasar+'/riwayat/'+id+'/nilai',form);
            modal('modalNilaiAsas').hide();
            await toast(hasil.pesan);
        }catch(err){
            await toast(err.message,'error');
        }finally{
            if(tombol){tombol.disabled=false;tombol.textContent=tombol.dataset.teksAwal||'Simpan Nilai';}
        }
    });
});
</script>

<?= $this->endSection() ?>
