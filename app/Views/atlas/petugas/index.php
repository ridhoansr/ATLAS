<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<div class="card atlas-card">
    <div class="card-header bg-white border-0 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-4 px-4">
        <div><h5 class="mb-1">Master Petugas</h5><p class="text-secondary small mb-0">Kelola petugas penanggung jawab rincian pekerjaan.</p></div>
        <button class="btn btn-primary" id="tambahPetugas"><i class="bi bi-plus-lg me-1"></i> Tambah Petugas</button>
    </div>
    <div class="card-body px-4">
        <div class="row g-2 mb-3"><div class="col-md-5"><input id="cariPetugas" class="form-control" placeholder="Cari nama, jabatan, atau unit kerja"></div></div>
        <div class="table-responsive"><table class="table atlas-table align-middle"><thead><tr><th>Nama Petugas</th><th>Jabatan</th><th>Unit Kerja</th><th>Status</th><th class="text-end">Aksi</th></tr></thead><tbody id="daftarPetugas"><tr><td colspan="5" class="text-center text-secondary py-4">Memuat data...</td></tr></tbody></table></div>
    </div>
</div>
<div class="modal fade" id="modalPetugas" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form id="formPetugas" class="modal-content border-0 rounded-4">
    <?= csrf_field() ?>
    <div class="modal-header border-0 px-4 pt-4"><h5 class="modal-title">Tambah Petugas</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body px-4"><input type="hidden" name="id" id="petugasId">
        <div class="mb-3"><label class="form-label">Nama Petugas *</label><input class="form-control" name="nama_petugas" id="namaPetugas" maxlength="150" required></div>
        <div class="mb-3"><label class="form-label">Jabatan</label><input class="form-control" name="jabatan" id="jabatanPetugas" maxlength="150"></div>
        <div class="mb-3"><label class="form-label">Unit Kerja</label><input class="form-control" name="unit_kerja" id="unitPetugas" maxlength="150"></div>
        <div><label class="form-label">Keterangan</label><textarea class="form-control" name="keterangan" id="keteranganPetugas" rows="2"></textarea></div>
    </div><div class="modal-footer border-0 px-4 pb-4"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary" type="submit">Simpan</button></div>
</form></div></div>
<script>
document.addEventListener('DOMContentLoaded', () => {
 const tbody=document.getElementById('daftarPetugas'), modal=new bootstrap.Modal(document.getElementById('modalPetugas'));
 const form=document.getElementById('formPetugas'), csrf=form.querySelector('input[type=hidden]');
 const endpoint='<?= site_url('office/petugas') ?>';
 const aman=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
 async function kirim(url,data){const res=await fetch(url,{method:'POST',body:data,headers:{'X-Requested-With':'XMLHttpRequest'}});const json=await res.json();if(!res.ok||!json.berhasil)throw new Error(json.pesan||'Permintaan gagal.');return json;}
 async function muat(){tbody.innerHTML='<tr><td colspan="5" class="text-center py-4">Memuat...</td></tr>';try{const q=document.getElementById('cariPetugas').value;const r=await fetch(endpoint+'/data?q='+encodeURIComponent(q));const j=await r.json();if(!r.ok||!j.berhasil)throw new Error(j.pesan);tbody.innerHTML=j.data.length?j.data.map(p=>'<tr><td class="fw-semibold">'+aman(p.nama_petugas)+'</td><td>'+aman(p.jabatan||'-')+'</td><td>'+aman(p.unit_kerja||'-')+'</td><td><span class="badge '+(p.status_aktif==1?'text-bg-success':'text-bg-secondary')+'">'+(p.status_aktif==1?'Aktif':'Nonaktif')+'</span></td><td class="text-end"><button class="btn btn-sm btn-outline-primary me-1" data-edit="'+p.id+'">Ubah</button><button class="btn btn-sm btn-outline-secondary" data-status="'+p.id+'">'+(p.status_aktif==1?'Nonaktifkan':'Aktifkan')+'</button></td></tr>').join(''):'<tr><td colspan="5" class="text-center text-secondary py-4">Belum ada petugas.</td></tr>';}catch(e){tbody.innerHTML='<tr><td colspan="5" class="text-danger text-center py-4">'+aman(e.message)+'</td></tr>';}}
 function reset(){form.reset();document.getElementById('petugasId').value='';document.querySelector('#modalPetugas .modal-title').textContent='Tambah Petugas';}
 document.getElementById('tambahPetugas').onclick=()=>{reset();modal.show();};
 document.getElementById('cariPetugas').addEventListener('input',()=>{clearTimeout(window.timerPetugas);window.timerPetugas=setTimeout(muat,300);});
 tbody.addEventListener('click',async e=>{const edit=e.target.closest('[data-edit]'),status=e.target.closest('[data-status]');if(edit){const id=edit.dataset.edit;try{const j=await (await fetch(endpoint+'/data')).json(),p=j.data.find(x=>x.id==id);if(!p)return;reset();document.getElementById('petugasId').value=p.id;document.getElementById('namaPetugas').value=p.nama_petugas;document.getElementById('jabatanPetugas').value=p.jabatan||'';document.getElementById('unitPetugas').value=p.unit_kerja||'';document.getElementById('keteranganPetugas').value=p.keterangan||'';document.querySelector('#modalPetugas .modal-title').textContent='Ubah Petugas';modal.show();}catch(err){Swal.fire('Gagal',err.message,'error');}}if(status){const ok=await Swal.fire({title:'Ubah status petugas?',text:'Petugas yang sudah digunakan tetap tersimpan dalam riwayat penugasan.',icon:'question',showCancelButton:true,confirmButtonText:'Ya, lanjutkan',cancelButtonText:'Batal'});if(ok.isConfirmed){const fd=new FormData();fd.append(csrf.name,csrf.value);try{await kirim(endpoint+'/'+status.dataset.status+'/status',fd);await muat();Swal.fire({toast:true,position:'top-end',icon:'success',title:'Status diperbarui',showConfirmButton:false,timer:1800});}catch(err){Swal.fire('Gagal',err.message,'error');}}}});
 form.addEventListener('submit',async e=>{e.preventDefault();const btn=form.querySelector('[type=submit]');btn.disabled=true;try{await kirim(endpoint+'/simpan',new FormData(form));modal.hide();await muat();Swal.fire({toast:true,position:'top-end',icon:'success',title:'Data petugas tersimpan',showConfirmButton:false,timer:1800});}catch(err){Swal.fire('Tidak dapat menyimpan',err.message,'error');}finally{btn.disabled=false;}});
 muat();
});
</script>
<?= $this->endSection() ?>
