document.addEventListener('DOMContentLoaded', () => {
    const cfg = window.ATLAS_KATEGORI_HOME;
    const daftar = document.getElementById('daftarKategori');
    const modalKategori = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalKategori'));
    const modalSubkategori = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalSubkategori'));
    const csrfMeta = document.querySelector('meta[name="csrf-hash"]');
    let dataMaster = [];

    const aman = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
    const notifikasi = (ikon, judul, teks) => Swal.fire({icon:ikon,title:judul,text:teks,confirmButtonColor:'#24466d'});
    const token = () => ({[cfg.csrfName]: csrfMeta.content});
    const kirim = async (url, payload) => {
        const body = new URLSearchParams({...token(), ...payload});
        const res = await fetch(url, {method:'POST',headers:{'X-Requested-With':'XMLHttpRequest','Content-Type':'application/x-www-form-urlencoded'},body});
        const json = await res.json();
        if (json.csrf_hash) csrfMeta.content = json.csrf_hash;
        if (!res.ok || !json.berhasil) throw new Error(json.pesan || 'Permintaan gagal diproses.');
        return json;
    };

    function gambar() {
        if (!dataMaster.length) {
            daftar.innerHTML = '<div class="col-12"><div class="card atlas-card p-5 text-center"><i class="bi bi-tags fs-1 text-secondary mb-2"></i><div class="fw-semibold">Belum ada kategori</div><div class="small text-secondary">Tambahkan kategori pemasukan atau pengeluaran untuk mulai mengelompokkan transaksi.</div></div></div>';
            return;
        }
        daftar.innerHTML = dataMaster.map(k => `<div class="col-12 col-xl-6"><div class="card atlas-card h-100"><div class="card-header bg-white border-0 p-3 d-flex align-items-start gap-2"><div class="flex-grow-1"><div class="d-flex align-items-center gap-2 flex-wrap"><strong>${aman(k.nama)}</strong><span class="badge rounded-pill ${k.jenis==='pemasukan'?'text-bg-success':'text-bg-warning'}">${k.jenis==='pemasukan'?'Pemasukan':'Pengeluaran'}</span><span class="badge rounded-pill ${Number(k.status_aktif)?'text-bg-light':'text-bg-secondary'}">${Number(k.status_aktif)?'Aktif':'Nonaktif'}</span></div><div class="small text-secondary mt-1">${aman(k.keterangan || 'Tanpa keterangan')}</div></div><div class="dropdown"><button class="btn btn-sm btn-light border" data-bs-toggle="dropdown"><i class="bi bi-three-dots"></i></button><ul class="dropdown-menu dropdown-menu-end"><li><button class="dropdown-item" data-edit-kategori="${k.id}"><i class="bi bi-pencil me-2"></i>Ubah</button></li><li><button class="dropdown-item" data-status="kategori" data-id="${k.id}" data-aktif="${Number(k.status_aktif)?0:1}"><i class="bi bi-power me-2"></i>${Number(k.status_aktif)?'Nonaktifkan':'Aktifkan'}</button></li></ul></div></div><div class="card-body pt-0"><div class="d-flex justify-content-between align-items-center small text-secondary mb-2"><span>Subkategori</span><button class="btn btn-sm btn-link text-decoration-none p-0" data-tambah-sub="${k.id}">+ Tambah</button></div>${k.subkategori.length ? k.subkategori.map(s=>`<div class="d-flex align-items-center justify-content-between gap-2 border rounded-3 px-3 py-2 mb-2"><div class="min-w-0"><div class="fw-medium text-truncate">${aman(s.nama)}</div><div class="small text-secondary">${aman(s.keterangan || '')}</div></div><div class="d-flex align-items-center gap-1"><span class="badge ${Number(s.status_aktif)?'text-bg-light':'text-bg-secondary'}">${Number(s.status_aktif)?'Aktif':'Nonaktif'}</span><button class="btn btn-sm btn-light" title="${Number(s.status_aktif)?'Nonaktifkan':'Aktifkan'}" data-status="subkategori" data-id="${s.id}" data-aktif="${Number(s.status_aktif)?0:1}"><i class="bi bi-power"></i></button><button class="btn btn-sm btn-light" title="Ubah" data-edit-sub="${s.id}"><i class="bi bi-pencil"></i></button></div></div>`).join('') : '<div class="small text-secondary border rounded-3 p-3">Belum ada subkategori.</div>'}</div></div></div>`).join('');
        const induk = document.getElementById('subkategoriInduk');
        induk.innerHTML = dataMaster.filter(k=>Number(k.status_aktif)===1).map(k=>`<option value="${k.id}">${aman(k.nama)} — ${k.jenis==='pemasukan'?'Pemasukan':'Pengeluaran'}</option>`).join('');
    }

    async function muat() {
        daftar.innerHTML = '<div class="col-12"><div class="card atlas-card p-4 text-center text-secondary"><span class="spinner-border spinner-border-sm me-2"></span>Memuat kategori...</div></div>';
        try {
            const res = await fetch(cfg.dataUrl,{headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}});
            const json = await res.json();
            if (!res.ok || !json.berhasil) throw new Error(json.pesan || 'Data gagal dimuat.');
            dataMaster = json.data || [];
            gambar();
        } catch(e) {
            daftar.innerHTML = '<div class="col-12"><div class="alert alert-danger">'+aman(e.message)+'</div></div>';
        }
    }

    function bukaKategori(k=null) {
        document.getElementById('formKategori').reset();
        document.getElementById('kategoriId').value = k?.id || '';
        document.getElementById('kategoriNama').value = k?.nama || '';
        document.getElementById('kategoriJenis').value = k?.jenis || 'pengeluaran';
        document.getElementById('kategoriKeterangan').value = k?.keterangan || '';
        document.getElementById('judulModalKategori').textContent = k ? 'Ubah Kategori' : 'Tambah Kategori';
        modalKategori.show();
    }
    function bukaSubkategori(k=null, kategoriId='') {
        document.getElementById('formSubkategori').reset();
        document.getElementById('subkategoriId').value = k?.id || '';
        document.getElementById('subkategoriInduk').value = k?.kategori_id || kategoriId || '';
        document.getElementById('subkategoriNama').value = k?.nama || '';
        document.getElementById('subkategoriKeterangan').value = k?.keterangan || '';
        document.getElementById('judulModalSubkategori').textContent = k ? 'Ubah Subkategori' : 'Tambah Subkategori';
        modalSubkategori.show();
    }

    document.getElementById('tambahKategori').addEventListener('click',()=>bukaKategori());
    document.getElementById('tambahSubkategori').addEventListener('click',()=>bukaSubkategori());

    document.getElementById('formKategori').addEventListener('submit',async e=>{
        e.preventDefault();
        const tombol=e.submitter; tombol.disabled=true;
        try {
            await kirim(cfg.simpanKategoriUrl,Object.fromEntries(new FormData(e.currentTarget)));
            modalKategori.hide(); await muat(); await notifikasi('success','Berhasil','Kategori berhasil disimpan.');
        } catch(err) { await notifikasi('error','Tidak berhasil',err.message); }
        finally { tombol.disabled=false; }
    });
    document.getElementById('formSubkategori').addEventListener('submit',async e=>{
        e.preventDefault();
        const tombol=e.submitter; tombol.disabled=true;
        try {
            await kirim(cfg.simpanSubkategoriUrl,Object.fromEntries(new FormData(e.currentTarget)));
            modalSubkategori.hide(); await muat(); await notifikasi('success','Berhasil','Subkategori berhasil disimpan.');
        } catch(err) { await notifikasi('error','Tidak berhasil',err.message); }
        finally { tombol.disabled=false; }
    });

    daftar.addEventListener('click',async e=>{
        const editK=e.target.closest('[data-edit-kategori]');
        const editS=e.target.closest('[data-edit-sub]');
        const tambahS=e.target.closest('[data-tambah-sub]');
        const status=e.target.closest('[data-status]');
        if(editK){const k=dataMaster.find(x=>String(x.id)===editK.dataset.editKategori);if(k)bukaKategori(k);}
        if(editS){for(const k of dataMaster){const s=k.subkategori.find(x=>String(x.id)===editS.dataset.editSub);if(s){bukaSubkategori(s);break;}}}
        if(tambahS)bukaSubkategori(null,tambahS.dataset.tambahSub);
        if(status){
            const aksi=status.dataset.aktif==='1'?'mengaktifkan':'menonaktifkan';
            const ok=await Swal.fire({icon:'warning',title:'Konfirmasi perubahan status',text:'Apakah Anda yakin ingin '+aksi+' data ini? Data transaksi historis tidak akan dihapus.',showCancelButton:true,confirmButtonText:'Ya, lanjutkan',cancelButtonText:'Batal',confirmButtonColor:'#24466d',reverseButtons:true});
            if(!ok.isConfirmed)return;
            try{await kirim(cfg.statusUrl+'/'+status.dataset.status+'/'+status.dataset.id,{status_aktif:status.dataset.aktif});await muat();await notifikasi('success','Berhasil','Status berhasil diperbarui.');}
            catch(err){await notifikasi('error','Tidak berhasil',err.message);}
        }
    });
    muat();
});
