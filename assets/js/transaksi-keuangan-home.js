document.addEventListener('DOMContentLoaded', () => {
    const cfg = window.ATLAS_TRANSAKSI_HOME;
    const tbody = document.getElementById('daftarTransaksi');
    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalTransaksi'));
    const modalDetail = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetailTransaksi'));
    const csrfMeta = document.querySelector('meta[name="csrf-hash"]');
    const form = document.getElementById('formTransaksi');
    let master = {kategori:[], subkategori:[]};
    let indexRincian = 0;
    const aman = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
    const rupiah = n => 'Rp' + new Intl.NumberFormat('id-ID',{maximumFractionDigits:0}).format(Number(n||0));
    const token = () => ({[cfg.csrfName]:csrfMeta.content});
    const notifikasi = (ikon,judul,teks) => Swal.fire({icon:ikon,title:judul,text:teks,confirmButtonColor:'#24466d'});
    async function request(url, options={}) {
        const res=await fetch(url,{...options,headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json',...(options.headers||{})}});
        const json=await res.json();
        if(json.csrf_hash)csrfMeta.content=json.csrf_hash;
        if(!res.ok||!json.berhasil)throw new Error(json.pesan||'Permintaan gagal diproses.');
        return json;
    }
    async function muat() {
        tbody.innerHTML='<tr><td colspan="8" class="text-center text-secondary py-5"><span class="spinner-border spinner-border-sm me-2"></span>Memuat transaksi...</td></tr>';
        try {
            const periode=document.getElementById('filterPeriode').value;
            const json=await request(cfg.dataUrl+(periode?'?periode='+encodeURIComponent(periode):''));
            gambar(json.data||[]);
        } catch(e) {tbody.innerHTML='<tr><td colspan="8" class="text-center text-danger py-5">'+aman(e.message)+'</td></tr>';}
    }
    function gambar(rows) {
        if(!rows.length){tbody.innerHTML='<tr><td colspan="8" class="text-center text-secondary py-5"><i class="bi bi-receipt fs-2 d-block mb-2"></i>Belum ada transaksi pada periode ini.</td></tr>';return;}
        tbody.innerHTML=rows.map(r=>{
            const cats=(r.nama_kategori||'').split('|||').filter(Boolean);
            const subs=(r.nama_subkategori||'').split('|||').filter(Boolean);
            return '<tr><td class="text-nowrap">'+aman(r.tanggal_transaksi)+'</td><td><span class="badge rounded-pill '+(r.jenis==='pemasukan'?'text-bg-success':'text-bg-warning')+'">'+(r.jenis==='pemasukan'?'Pemasukan':'Pengeluaran')+'</span></td><td><div class="fw-semibold">'+aman(r.deskripsi)+'</div>'+(r.sumber!=='manual'?'<div class="small text-secondary">Transaksi berkala</div>':'')+'</td><td>'+ (cats.length?cats.map(x=>'<span class="badge text-bg-light border me-1 mb-1">'+aman(x)+'</span>').join(''):'—')+'</td><td>'+ (subs.length?subs.map(x=>'<span class="badge text-bg-light border me-1 mb-1">'+aman(x)+'</span>').join(''):'—')+'</td><td>'+Number(r.jumlah_item||0)+' item</td><td class="text-end fw-semibold text-nowrap">'+rupiah(r.total_jumlah)+'</td><td class="text-end text-nowrap"><button class="btn btn-sm btn-light border" data-detail="'+r.id+'" title="Detail"><i class="bi bi-eye"></i></button> '+(r.sumber==='manual'?'<button class="btn btn-sm btn-light border" data-edit="'+r.id+'" title="Ubah"><i class="bi bi-pencil"></i></button> <button class="btn btn-sm btn-light border text-danger" data-hapus="'+r.id+'" title="Hapus"><i class="bi bi-trash"></i></button>':'')+'</td></tr>';
        }).join('');
    }
    async function muatMaster(jenis) {
        const json=await request(cfg.formUrl+'?jenis='+encodeURIComponent(jenis));
        master=json.data;
    }
    function tambahBaris(data={}) {
        const i=indexRincian++;
        const div=document.createElement('div');
        div.className='border rounded-3 p-3 mb-2 rincian-transaksi';
        div.innerHTML='<div class="row g-2 align-items-end"><div class="col-12 col-md-3"><label class="form-label small">Nama Item</label><input class="form-control" name="rincian['+i+'][nama_item]" maxlength="180" required value="'+aman(data.nama_item||'')+'"></div><div class="col-12 col-md-3"><label class="form-label small">Kategori</label><select class="form-select pilih-kategori" name="rincian['+i+'][kategori_id]" required><option value="">Pilih kategori</option>'+master.kategori.map(k=>'<option value="'+k.id+'" '+(String(k.id)===String(data.kategori_id||'')?'selected':'')+'>'+aman(k.nama)+'</option>').join('')+'</select></div><div class="col-12 col-md-3"><label class="form-label small">Subkategori</label><select class="form-select pilih-subkategori" name="rincian['+i+'][subkategori_id]"><option value="">Pilih subkategori</option></select></div><div class="col-9 col-md-2"><label class="form-label small">Nominal (Rp)</label><input class="form-control input-nominal" type="number" min="0.01" step="0.01" name="rincian['+i+'][jumlah]" required value="'+aman(data.jumlah||'')+'"></div><div class="col-3 col-md-1"><button type="button" class="btn btn-outline-danger w-100 hapus-rincian" title="Hapus item"><i class="bi bi-x-lg"></i></button></div><div class="col-12"><input class="form-control form-control-sm" name="rincian['+i+'][catatan]" maxlength="255" placeholder="Catatan item (opsional)" value="'+aman(data.catatan||'')+'"></div></div>';
        document.getElementById('wadahRincian').appendChild(div);
        const kategori=div.querySelector('.pilih-kategori'), sub=div.querySelector('.pilih-subkategori');
        const isiSub=()=>{const old=data.subkategori_id||'';sub.innerHTML='<option value="">Tanpa subkategori</option>'+master.subkategori.filter(s=>String(s.kategori_id)===String(kategori.value)).map(s=>'<option value="'+s.id+'" '+(String(s.id)===String(old)?'selected':'')+'>'+aman(s.nama)+'</option>').join('');};
        kategori.addEventListener('change',()=>{data.subkategori_id='';isiSub();});
        sub.addEventListener('change',()=>{data.subkategori_id=sub.value;});
        div.querySelector('.input-nominal').addEventListener('input',hitungTotal);
        div.querySelector('.hapus-rincian').addEventListener('click',()=>{if(document.querySelectorAll('.rincian-transaksi').length>1){div.remove();hitungTotal();}});
        isiSub();hitungTotal();
    }
    function hitungTotal(){let n=0;document.querySelectorAll('.input-nominal').forEach(x=>n+=Number(x.value||0));document.getElementById('totalTransaksi').textContent=rupiah(n);}
    async function buka(jenis, data=null) {
        try {
            await muatMaster(jenis);
            form.reset(); document.getElementById('wadahRincian').innerHTML=''; indexRincian=0;
            document.getElementById('transaksiId').value=data?.id||'';
            document.getElementById('transaksiJenis').value=data?.jenis||jenis;
            document.getElementById('transaksiJenis').disabled=Boolean(data);
            document.getElementById('transaksiTanggal').value=data?.tanggal_transaksi||new Date().toISOString().slice(0,10);
            document.getElementById('transaksiDeskripsi').value=data?.deskripsi||'';
            document.getElementById('transaksiCatatan').value=data?.catatan||'';
            document.getElementById('judulModalTransaksi').textContent=data?'Ubah Transaksi':(jenis==='pemasukan'?'Tambah Pemasukan':'Tambah Pengeluaran');
            (data?.rincian?.length?data.rincian:[{}]).forEach(tambahBaris);
            modal.show();
        } catch(e){notifikasi('error','Tidak berhasil',e.message);}
    }
    document.getElementById('tambahPemasukan').addEventListener('click',()=>buka('pemasukan'));
    document.getElementById('tambahPengeluaran').addEventListener('click',()=>buka('pengeluaran'));
    document.getElementById('tambahRincian').addEventListener('click',()=>tambahBaris());
    document.getElementById('transaksiJenis').addEventListener('change',async e=>{await muatMaster(e.target.value);document.getElementById('wadahRincian').innerHTML='';indexRincian=0;tambahBaris();});
    form.addEventListener('submit',async e=>{
        e.preventDefault();const tombol=document.getElementById('simpanTransaksi');tombol.disabled=true;tombol.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...';
        try {
            const fd=new FormData(form);fd.set(cfg.csrfName,csrfMeta.content);fd.set('jenis',document.getElementById('transaksiJenis').value);
            await request(cfg.simpanUrl,{method:'POST',body:fd});
            modal.hide();await muat();await notifikasi('success','Berhasil','Transaksi berhasil disimpan.');
        } catch(err){await notifikasi('error','Tidak berhasil',err.message);}
        finally{tombol.disabled=false;tombol.innerHTML='<i class="bi bi-check-lg me-1"></i> Simpan Transaksi';}
    });
    tbody.addEventListener('click',async e=>{
        const detail=e.target.closest('[data-detail]'), edit=e.target.closest('[data-edit]'), hapus=e.target.closest('[data-hapus]');
        if(detail){try{const j=await request(cfg.detailUrl+'/'+detail.dataset.detail);const t=j.data;document.getElementById('isiDetailTransaksi').innerHTML='<div class="d-flex justify-content-between flex-wrap gap-2 mb-3"><div><div class="small text-secondary">'+aman(t.tanggal_transaksi)+'</div><h5 class="mb-0">'+aman(t.deskripsi)+'</h5></div><span class="badge '+(t.jenis==='pemasukan'?'text-bg-success':'text-bg-warning')+'">'+(t.jenis==='pemasukan'?'Pemasukan':'Pengeluaran')+'</span></div><div class="table-responsive"><table class="table atlas-table"><thead><tr><th>Item</th><th>Kategori</th><th>Subkategori</th><th class="text-end">Nominal</th></tr></thead><tbody>'+t.rincian.map(r=>'<tr><td>'+aman(r.nama_item)+'</td><td>'+aman(r.snapshot_nama_kategori||r.kategori_sekarang||'—')+'</td><td>'+aman(r.snapshot_nama_subkategori||r.subkategori_sekarang||'—')+'</td><td class="text-end">'+rupiah(r.jumlah)+'</td></tr>').join('')+'</tbody></table></div><div class="text-end fs-5 fw-bold text-primary">'+rupiah(t.total_jumlah)+'</div>'+(t.catatan?'<div class="mt-3"><div class="small text-secondary">Catatan</div>'+aman(t.catatan)+'</div>':'')+(t.bukti_path?'<div class="mt-3"><a class="btn btn-sm btn-outline-secondary" href="'+cfg.buktiUrl+'/'+t.id+'"><i class="bi bi-paperclip me-1"></i>Unduh Bukti ('+aman(t.bukti_nama_asli)+')</a></div>':'');modalDetail.show();}catch(err){notifikasi('error','Tidak berhasil',err.message);}}
        if(edit){try{const j=await request(cfg.detailUrl+'/'+edit.dataset.edit);await buka(j.data.jenis,j.data);}catch(err){notifikasi('error','Tidak berhasil',err.message);}}
        if(hapus){const ok=await Swal.fire({icon:'warning',title:'Hapus transaksi?',text:'Transaksi dan seluruh rincian item akan dihapus. Tindakan ini tidak dapat dibatalkan.',showCancelButton:true,confirmButtonText:'Ya, hapus',cancelButtonText:'Batal',confirmButtonColor:'#dc3545',reverseButtons:true});if(!ok.isConfirmed)return;try{await request(cfg.hapusUrl+'/'+hapus.dataset.hapus,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams(token())});await muat();notifikasi('success','Berhasil','Transaksi berhasil dihapus.');}catch(err){notifikasi('error','Tidak berhasil',err.message);}}
    });
    document.getElementById('terapkanFilter').addEventListener('click',muat);
    document.getElementById('resetFilter').addEventListener('click',()=>{document.getElementById('filterPeriode').value='';muat();});
    muat();
});
