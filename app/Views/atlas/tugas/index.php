<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<div class="card atlas-card">
 <div class="card-header bg-white border-0 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-4 px-4">
  <div><h5 class="mb-1">Daftar Tugas</h5><p class="text-secondary small mb-0">Kelola tugas dan seluruh tingkat kegiatan dalam satu halaman. Seret ikon titik untuk mengurutkan item.</p></div>
  <button class="btn btn-primary" id="buatTugas"><i class="bi bi-plus-lg me-1"></i> Tugas Utama</button>
 </div>
 <div class="card-body px-4">
  <div class="row g-2 mb-3">
   <div class="col-md-5"><input class="form-control" id="cariTugas" placeholder="Cari tugas..."></div>
   <div class="col-md-3"><select class="form-select" id="filterPrioritas"><option value="">Semua Prioritas</option><option>RENDAH</option><option>SEDANG</option><option>TINGGI</option><option>MENDESAK</option></select></div>
   <div class="col-md-3"><select class="form-select" id="filterVisibilitas"><option value="">Semua Visibilitas</option><option>PUBLIK</option><option>INTERNAL</option></select></div>
  </div>
  <div id="daftarTugas" class="d-grid gap-3"><div class="text-center text-secondary py-4">Memuat data tugas...</div></div>
 </div>
</div>

<div class="modal fade" id="modalTugas" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-centered"><form id="formTugas" class="modal-content border-0 rounded-4">
 <?= csrf_field() ?>
 <div class="modal-header border-0 px-4 pt-4"><h5 class="modal-title">Tugas Utama</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
 <div class="modal-body px-4"><input type="hidden" name="id" id="tugasId">
  <div class="mb-3"><label class="form-label">Judul Tugas *</label><input class="form-control" name="judul_tugas" id="judulTugas" maxlength="200" required></div>
  <div class="mb-3"><label class="form-label">Deskripsi Publik</label><textarea class="form-control" name="deskripsi_publik" id="deskripsiPublik" rows="2"></textarea></div>
  <div class="mb-3"><label class="form-label">Catatan Internal</label><textarea class="form-control" name="catatan_internal" id="catatanInternal" rows="2"></textarea></div>
  <div class="row g-3"><div class="col-md-6"><label class="form-label">Tanggal Mulai</label><input type="date" class="form-control" name="tanggal_mulai" id="tanggalMulai"></div><div class="col-md-6"><label class="form-label">Tenggat Waktu</label><input type="date" class="form-control" name="tenggat_waktu" id="tenggatWaktu"></div><div class="col-md-6"><label class="form-label">Prioritas</label><select class="form-select" name="prioritas"><option>RENDAH</option><option selected>SEDANG</option><option>TINGGI</option><option>MENDESAK</option></select></div><div class="col-md-6"><label class="form-label">Visibilitas</label><select class="form-select" name="visibilitas"><option value="PUBLIK">Publik</option><option value="INTERNAL">Internal</option></select></div></div>
 </div>
 <div class="modal-footer border-0 px-4 pb-4"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan Tugas</button></div>
</form></div></div>

<div class="modal fade" id="modalItem" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-centered"><form id="formItem" class="modal-content border-0 rounded-4">
 <?= csrf_field() ?>
 <div class="modal-header border-0 px-4 pt-4"><h5 class="modal-title" id="judulModalItem">Tambah Kegiatan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
 <div class="modal-body px-4"><input type="hidden" name="tugas_id" id="itemTugasId"><input type="hidden" name="parent_id" id="itemParentId">
  <div class="mb-3"><label class="form-label">Nama Kegiatan / Rincian *</label><input class="form-control" name="nama_item" maxlength="200" required></div>
  <div class="mb-3"><label class="form-label">Petugas Penanggung Jawab</label><select class="form-select" name="petugas_id" id="itemPetugas"><option value="">Belum ditentukan</option></select><div class="form-text">Petugas dapat ditentukan pada setiap tingkat kegiatan.</div></div>
  <div class="row g-3"><div class="col-md-6"><label class="form-label">Tanggal Mulai</label><input type="date" class="form-control" name="tanggal_mulai"></div><div class="col-md-6"><label class="form-label">Tenggat Waktu</label><input type="date" class="form-control" name="tenggat_waktu"></div></div>
  <div class="mt-3"><label class="form-label">Catatan Internal</label><textarea class="form-control" name="catatan_internal" rows="2"></textarea></div>
 </div>
 <div class="modal-footer border-0 px-4 pb-4"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan Item</button></div>
</form></div></div>

<div class="modal fade" id="modalRiwayatItem" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content border-0 rounded-4"><div class="modal-header border-0 px-4 pt-4"><div><h5 class="modal-title mb-1">Riwayat Perubahan</h5><div class="small text-secondary" id="judulRiwayatItem">Memuat...</div></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body px-4" id="isiRiwayatItem"><div class="text-center text-secondary py-4">Memuat riwayat...</div></div><div class="modal-footer border-0 px-4 pb-4"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button></div></div></div></div>
<style>
.tugas-card{border:1px solid #e8edf3;border-radius:14px;background:#fff}
.item-pohon{border:1px solid #edf1f5;border-radius:11px;padding:10px 12px;background:#fff}
.item-anak{margin-left:24px;padding-left:14px;border-left:2px solid #e5edf4;display:grid;gap:8px}
.item-handle{cursor:grab;color:#9aa8b8;touch-action:none}
.item-handle:active{cursor:grabbing}
.item-judul{font-weight:600;color:#263b53}.item-complete{width:24px;min-width:24px;line-height:1}.item-complete:focus{box-shadow:none}.item-progress-inline{max-width:360px}.item-progress-inline .form-select{font-size:.78rem}.item-progress-inline .form-range{width:130px}.item-complete{width:24px;min-width:24px;line-height:1}.item-complete:focus{box-shadow:none}
.item-meta{font-size:.78rem;color:#78889b}
.sortable-ghost{opacity:.35;background:#eaf7fa}
.item-toolbar .btn{--bs-btn-padding-y:.2rem;--bs-btn-padding-x:.45rem}
@media(max-width:575px){.item-anak{margin-left:10px;padding-left:9px}.item-toolbar{flex-wrap:wrap}}
</style>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 const base='<?= site_url('office/tugas') ?>';
 const list=document.getElementById('daftarTugas'), formT=document.getElementById('formTugas'), formI=document.getElementById('formItem');
 const modalT=new bootstrap.Modal(document.getElementById('modalTugas')), modalI=new bootstrap.Modal(document.getElementById('modalItem'));
 const modalRiwayat=new bootstrap.Modal(document.getElementById('modalRiwayatItem'));
 const csrf=formT.querySelector('input[type=hidden]');
 let cacheTugas=[], sortable=[];
 const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
 async function request(url,opt={}){const r=await fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest',...(opt.headers||{})},...opt});const j=await r.json();if(!r.ok||!j.berhasil)throw Error(j.pesan||'Permintaan gagal');return j;}
 function fdCsrf(form){const fd=new FormData(form);if(csrf&&!fd.has(csrf.name))fd.append(csrf.name,csrf.value);return fd;}
 function htmItem(item,tugasId,petugasOptions){
  const children=item.anak||[],pct=Number(item.persentase_progres||0),done=item.status==='SELESAI'&&pct===100;
  return '<div class="item-pohon" data-item="'+item.id+'"><div class="d-flex align-items-start gap-2"><span class="item-handle pt-1" title="Seret untuk mengurutkan"><i class="bi bi-grip-vertical"></i></span><button type="button" class="btn btn-link p-0 border-0 item-complete '+(done?'is-done':'')+'" data-complete="'+item.id+'" data-done="'+(done?'1':'0')+'" title="'+(done?'Buka kembali':'Tandai selesai')+'"><i class="bi '+(done?'bi-check-circle-fill text-success':'bi-circle text-secondary')+' fs-5"></i></button><div class="flex-grow-1 min-w-0"><div class="item-judul '+(done?'text-decoration-line-through text-secondary':'')+'">'+esc(item.nama_item)+'</div><div class="item-meta">'+(item.nama_petugas?'Petugas: '+esc(item.nama_petugas):'Petugas belum ditentukan')+' · '+esc(item.status)+(item.tenggat_waktu?' · Tenggat '+esc(item.tenggat_waktu):'')+(done?' · 100%':'')+'</div>'+(children.length?'<div class="progress mt-2" style="height:5px"><div class="progress-bar" style="width:'+Math.max(0,Math.min(100,pct))+'%"></div></div>':'<div class="d-flex align-items-center gap-2 mt-2 item-progress-inline"><select class="form-select form-select-sm item-status" data-status-item="'+item.id+'" style="max-width:155px"><option value="BELUM_DIKERJAKAN" '+(item.status==='BELUM_DIKERJAKAN'?'selected':'')+'>Belum dikerjakan</option><option value="DALAM_PROSES" '+(item.status==='DALAM_PROSES'?'selected':'')+'>Dalam proses</option><option value="DITUNDA" '+(item.status==='DITUNDA'?'selected':'')+'>Ditunda</option><option value="DIBATALKAN" '+(item.status==='DIBATALKAN'?'selected':'')+'>Dibatalkan</option></select>'+(item.status==='DALAM_PROSES'?'<input type="range" class="form-range item-progress-range mb-0" data-range-item="'+item.id+'" min="1" max="99" step="1" value="'+Math.max(1,Math.min(99,Math.round(pct)))+'" style="max-width:150px"><span class="small text-secondary item-progress-value">'+Math.round(pct)+'%</span>':'')+'</div>')+'</div><div class="item-toolbar d-flex gap-1"><button class="btn btn-sm btn-outline-primary" data-add-child="'+item.id+'" data-task="'+tugasId+'" title="Tambah subkegiatan"><i class="bi bi-plus-lg"></i></button><button class="btn btn-sm btn-outline-secondary" data-edit-item="'+item.id+'" title="Ubah item dan petugas"><i class="bi bi-pencil"></i></button><button class="btn btn-sm btn-outline-danger" data-delete-item="'+item.id+'" title="Hapus item"><i class="bi bi-trash"></i></button><button class="btn btn-sm btn-outline-info" data-history-item="'+item.id+'" title="Riwayat perubahan"><i class="bi bi-clock-history"></i></button></div></div>'+(children.length?'<div class="item-anak mt-2" data-sort-parent="'+item.id+'">'+children.map(x=>htmItem(x,tugasId,petugasOptions)).join('')+'</div>':'<div class="item-anak mt-2" data-sort-parent="'+item.id+'"></div>')+'</div>';
 }
 function matikanSortable(){sortable.forEach(s=>s.destroy());sortable=[];}
 function aktifkanSortable(tugasId){const root=list.querySelector('[data-task-root="'+tugasId+'"]');if(!root)return;const boxes=[root,...root.querySelectorAll('[data-sort-parent]')];boxes.forEach(el=>{const parent=Number(el.dataset.sortParent||0);sortable.push(new Sortable(el,{group:'anak-'+tugasId+'-'+parent, handle:'.item-handle',animation:150,ghostClass:'sortable-ghost',onEnd:async()=>{const ids=[...el.querySelectorAll(':scope > [data-item]')].map(x=>Number(x.dataset.item));try{await request(base+'/item/urutkan',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf.value},body:JSON.stringify({tugas_id:tugasId,parent_id:parent,ids})});}catch(e){await muat();Swal.fire('Urutan gagal',e.message,'error');}}}));});}
 async function muat(){try{matikanSortable();const q=new URLSearchParams({q:document.getElementById('cariTugas').value,prioritas:document.getElementById('filterPrioritas').value,visibilitas:document.getElementById('filterVisibilitas').value});const j=await request(base+'/data?'+q);cacheTugas=j.data;list.innerHTML=cacheTugas.map(t=>'<section class="tugas-card p-3" data-tugas="'+t.id+'"><div class="d-flex flex-wrap align-items-start justify-content-between gap-2"><div class="flex-grow-1"><div class="d-flex align-items-center gap-2"><i class="bi bi-folder-fill text-warning"></i><h6 class="mb-0 fw-bold">'+esc(t.judul_tugas)+'</h6><span class="badge text-bg-light">'+esc(t.prioritas)+'</span><span class="badge '+(t.visibilitas==='PUBLIK'?'text-bg-success':'text-bg-secondary')+'">'+esc(t.visibilitas)+'</span></div><div class="small text-secondary mt-1">TGS-'+String(t.id).padStart(6,'0')+' · Tenggat '+esc(t.tenggat_waktu||'-')+' · Progres '+Number(t.ringkasan.progres).toFixed(2)+'%</div></div><div class="d-flex gap-1"><button class="btn btn-sm btn-primary" data-add-child="0" data-task="'+t.id+'"><i class="bi bi-plus-lg me-1"></i>Tambah Kegiatan</button><button class="btn btn-sm btn-outline-secondary" data-edit-task="'+t.id+'"><i class="bi bi-pencil"></i></button><button class="btn btn-sm btn-outline-danger" data-archive="'+t.id+'"><i class="bi bi-archive"></i></button></div></div><div class="progress mt-3 mb-3" style="height:6px"><div class="progress-bar" style="width:'+Math.max(0,Math.min(100,Number(t.ringkasan.progres)))+'%"></div></div><div class="d-grid gap-2" data-sort-parent="0" data-task-root="'+t.id+'"><div class="small text-secondary">Memuat kegiatan...</div></div></section>').join('')||'<div class="text-center text-secondary py-5">Belum ada tugas. Klik Tugas Utama untuk memulai.</div>';await Promise.all(cacheTugas.map(t=>muatPohon(t.id)));}catch(e){list.innerHTML='<div class="alert alert-danger">'+esc(e.message)+'</div>';}}
 async function muatPohon(id){const j=await request(base+'/'+id+'/pohon');const box=list.querySelector('[data-task-root="'+id+'"]');if(!box)return;box.innerHTML=j.pohon.map(x=>htmItem(x,id)).join('')||'<div class="small text-secondary">Belum ada kegiatan. Tambahkan kegiatan pertama.</div>';aktifkanSortable(id);}
 function bukaItem(tugasId,parentId){formI.reset();document.getElementById('itemTugasId').value=tugasId;document.getElementById('itemParentId').value=parentId||'';document.getElementById('judulModalItem').textContent=parentId?'Tambah Subkegiatan / Rincian':'Tambah Kegiatan';request(base+'/'+tugasId+'/pohon').then(j=>{document.getElementById('itemPetugas').innerHTML='<option value="">Belum ditentukan</option>'+j.petugas.map(p=>'<option value="'+p.id+'">'+esc(p.nama_petugas)+'</option>').join('');modalI.show();}).catch(e=>Swal.fire('Gagal',e.message,'error'));}
 document.getElementById('buatTugas').onclick=()=>{formT.reset();document.getElementById('tugasId').value='';modalT.show();};
 formT.addEventListener('submit',async e=>{e.preventDefault();try{await request(base+'/simpan',{method:'POST',body:fdCsrf(formT)});modalT.hide();await muat();Swal.fire({toast:true,position:'top-end',icon:'success',title:'Tugas tersimpan',showConfirmButton:false,timer:1500});}catch(err){Swal.fire('Gagal',err.message,'error');}});
 formI.addEventListener('submit',async e=>{e.preventDefault();try{const editId=formI.dataset.editId;const url=editId?base+'/item/'+editId+'/ubah':base+'/item/tambah';await request(url,{method:'POST',body:fdCsrf(formI)});const id=Number(document.getElementById('itemTugasId').value);delete formI.dataset.editId;modalI.hide();await muatPohon(id);await muatRingkasan(id);Swal.fire({toast:true,position:'top-end',icon:'success',title:'Item tersimpan',showConfirmButton:false,timer:1400});}catch(err){Swal.fire('Gagal',err.message,'error');}});
 async function muatRingkasan(id){const j=await request(base+'/'+id+'/pohon');const card=list.querySelector('[data-tugas="'+id+'"]');if(card)card.querySelector('.small.text-secondary').textContent='TGS-'+String(id).padStart(6,'0')+' · Progres '+Number(j.ringkasan.progres).toFixed(2)+'%';}
 list.addEventListener('click',async e=>{const b=e.target.closest('button');if(!b)return;
  if(b.dataset.addChild!==undefined){b.dataset.task&&b.dataset.task!=='0'?bukaItem(Number(b.dataset.task),Number(b.dataset.addChild)):null;return;}
  if(b.dataset.editTask){const t=cacheTugas.find(x=>x.id==b.dataset.editTask);if(!t)return;formT.reset();document.getElementById('tugasId').value=t.id;document.getElementById('judulTugas').value=t.judul_tugas;document.getElementById('deskripsiPublik').value=t.deskripsi_publik||'';document.getElementById('catatanInternal').value=t.catatan_internal||'';document.getElementById('tanggalMulai').value=t.tanggal_mulai||'';document.getElementById('tenggatWaktu').value=t.tenggat_waktu||'';formT.querySelector('[name=prioritas]').value=t.prioritas;formT.querySelector('[name=visibilitas]').value=t.visibilitas;modalT.show();}
  if(b.dataset.archive){const ok=await Swal.fire({title:'Arsipkan tugas?',text:'Tugas tidak tampil pada daftar aktif dan halaman publik.',icon:'warning',showCancelButton:true,confirmButtonText:'Ya, arsipkan',cancelButtonText:'Batal'});if(ok.isConfirmed){const fd=new FormData();fd.append(csrf.name,csrf.value);try{await request(base+'/'+b.dataset.archive+'/hapus',{method:'POST',body:fd});await muat();}catch(err){Swal.fire('Gagal',err.message,'error');}}}
  if(b.dataset.historyItem){const id=Number(b.dataset.historyItem);const box=document.getElementById('isiRiwayatItem');document.getElementById('judulRiwayatItem').textContent='Memuat riwayat...';box.innerHTML='<div class="text-center text-secondary py-4">Memuat riwayat...</div>';modalRiwayat.show();try{const j=await request(base+'/item/'+id+'/riwayat');document.getElementById('judulRiwayatItem').textContent=j.item.nama_item;box.innerHTML=j.riwayat.length?'<div class="list-group list-group-flush">'+j.riwayat.map(r=>'<div class="list-group-item px-0 py-3"><div class="d-flex flex-wrap justify-content-between gap-2"><strong>'+esc(r.status_sebelumnya||'—')+' → '+esc(r.status_baru)+'</strong><small class="text-secondary">'+esc(r.dibuat_pada||'')+'</small></div><div class="small text-secondary mt-1">Progres: '+(r.progres_sebelumnya===null?'—':Number(r.progres_sebelumnya).toFixed(2)+'%')+' → '+Number(r.progres_baru).toFixed(2)+'% · Oleh: '+esc(r.nama_pengguna||'Pengguna tidak tersedia')+'</div>'+(r.catatan_perubahan?'<div class="small mt-2">'+esc(r.catatan_perubahan)+'</div>':'')+'</div>').join('')+'</div>':'<div class="text-center text-secondary py-4">Belum ada riwayat perubahan untuk item ini.</div>';}catch(err){box.innerHTML='<div class="alert alert-danger mb-0">'+esc(err.message)+'</div>';}}}
   if(b.dataset.complete){const id=Number(b.dataset.complete),aksi=b.dataset.done==='1'?'buka_kembali':'selesai';try{const fd=new FormData();fd.append(csrf.name,csrf.value);fd.append('aksi',aksi);await request(base+'/item/'+id+'/selesai',{method:'POST',body:fd});await muat();Swal.fire({toast:true,position:'top-end',icon:'success',title:aksi==='selesai'?'Item selesai · 100%':'Item dibuka kembali',showConfirmButton:false,timer:1400});}catch(err){Swal.fire('Belum dapat diselesaikan',err.message,'warning');}return;}
  if(b.dataset.editItem){const id=Number(b.dataset.editItem);try{const tugasId=Number(b.closest('[data-tugas]').dataset.tugas);const j=await request(base+'/'+tugasId+'/pohon');const cari=(items)=>{for(const x of items){if(Number(x.id)===id)return x;const ketemu=cari(x.anak||[]);if(ketemu)return ketemu;}return null;};const item=cari(j.pohon);if(!item)throw Error('Item tidak ditemukan.');formI.reset();delete formI.dataset.editId;document.getElementById('itemTugasId').value=tugasId;document.getElementById('itemParentId').value=item.parent_id||'';formI.querySelector('[name=nama_item]').value=item.nama_item;formI.querySelector('[name=petugas_id]').innerHTML='<option value="">Belum ditentukan</option>'+j.petugas.map(p=>'<option value="'+p.id+'">'+esc(p.nama_petugas)+'</option>').join('');formI.querySelector('[name=petugas_id]').value=item.petugas_id||'';formI.querySelector('[name=tanggal_mulai]').value=item.tanggal_mulai||'';formI.querySelector('[name=tenggat_waktu]').value=item.tenggat_waktu||'';formI.querySelector('[name=catatan_internal]').value=item.catatan_internal||'';formI.dataset.editId=id;document.getElementById('judulModalItem').textContent='Ubah Kegiatan / Rincian';modalI.show();}catch(err){Swal.fire('Gagal',err.message,'error');}}
  if(b.dataset.deleteItem){const ok=await Swal.fire({title:'Arsipkan item ini?',text:'Seluruh subkegiatan di bawahnya juga akan diarsipkan. Riwayat tetap disimpan.',icon:'warning',showCancelButton:true,confirmButtonText:'Ya, arsipkan',cancelButtonText:'Batal'});if(ok.isConfirmed){const fd=new FormData();fd.append(csrf.name,csrf.value);try{await request(base+'/item/'+b.dataset.deleteItem+'/hapus',{method:'POST',body:fd});await muat();Swal.fire({toast:true,position:'top-end',icon:'success',title:'Item diarsipkan',showConfirmButton:false,timer:1400});}catch(err){Swal.fire('Gagal',err.message,'error');}}}
   });

 list.addEventListener('input',e=>{if(e.target.matches('[data-range-item]')){const out=e.target.parentElement.querySelector('.item-progress-value');if(out)out.textContent=e.target.value+'%';}});
 list.addEventListener('change',async e=>{
  const statusEl=e.target.closest('[data-status-item]');
  const rangeEl=e.target.closest('[data-range-item]');
  if(!statusEl&&!rangeEl)return;
  const id=Number((statusEl||rangeEl).dataset.statusItem||(rangeEl&&rangeEl.dataset.rangeItem));
  const row=(statusEl||rangeEl).closest('[data-item]');
  const status=statusEl?statusEl.value:(row.querySelector('[data-status-item]')?.value||'DALAM_PROSES');
  const pctEl=row.querySelector('[data-range-item]');
  const fd=new FormData();fd.append(csrf.name,csrf.value);fd.append('status',status);
  if(status==='DALAM_PROSES')fd.append('persentase_progres',pctEl?pctEl.value:'1');
  fd.append('catatan_perubahan','Perubahan status/progres melalui kontrol langsung.');
  try{await request(base+'/item/'+id+'/progres',{method:'POST',body:fd});await muat();}
  catch(err){Swal.fire('Gagal memperbarui progres',err.message,'error');await muat();}
 });

 ['cariTugas','filterPrioritas','filterVisibilitas'].forEach(id=>document.getElementById(id).addEventListener(id==='cariTugas'?'input':'change',muat));
 muat();
});
</script>
<?= $this->endSection() ?>
