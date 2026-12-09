(function(){
'use strict';
const root=document.getElementById('halamanPemetaan'); if(!root)return;
const el=id=>document.getElementById(id);
const aman=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
let dataAktif=null;
async function req(url,opt={}){const n=document.querySelector('meta[name="csrf-name"]')?.content,h=document.querySelector('meta[name="csrf-hash"]')?.content,headers={'X-Requested-With':'XMLHttpRequest',...(opt.headers||{})};if(opt.body instanceof FormData&&n&&h)opt.body.append(n,h);const res=await fetch(url,{credentials:'same-origin',...opt,headers});const d=await res.json();if(d.csrfHash&&n)document.querySelector('meta[name="csrf-hash"]')?.setAttribute('content',d.csrfHash);if(!res.ok||!d.berhasil)throw new Error(d.pesan||'Permintaan gagal.');return d;}
function pesan(t,icon='info'){if(window.Swal)Swal.fire({toast:true,position:'top-end',timer:3000,showConfirmButton:false,icon,title:t});else console.info(t);}
function labelRekening(r){return 'V'+r.nomor_versi+' · '+r.kode_rekening+' — '+r.uraian_rekening+' ('+Number(r.jumlah_anggaran).toLocaleString('id-ID')+')';}
async function muatDpa(){try{
 const d=await req(root.dataset.urlDpa);
 // Endpoint daftar DPA membagi hasil menjadi DPA tahun berjalan dan tahun sebelumnya yang belum tutup buku.
 // Gabungkan kedua kelompok agar pemetaan tetap dapat dilakukan lintasversi pada DPA yang masih terbuka.
 const daftar=[...(Array.isArray(d.berjalan)?d.berjalan:[]),...(Array.isArray(d.belum_tutup_buku)?d.belum_tutup_buku:[])];
 const pilih=el('pilihDpaPemetaan');
 let html='<option value="">Pilih DPA...</option>';
 if(d.berjalan?.length)html+='<optgroup label="DPA Tahun Berjalan">'+d.berjalan.map(x=>'<option value="'+x.id+'">'+aman(x.nomor_dpa)+' — '+aman(x.tahun_anggaran)+'</option>').join('')+'</optgroup>';
 if(d.belum_tutup_buku?.length)html+='<optgroup label="Tahun Sebelumnya — Belum Tutup Buku">'+d.belum_tutup_buku.map(x=>'<option value="'+x.id+'">'+aman(x.nomor_dpa)+' — '+aman(x.tahun_anggaran)+'</option>').join('')+'</optgroup>';
 pilih.innerHTML=html;
 if(daftar.length===1){pilih.value=daftar[0].id;await muatData();}
 if(!daftar.length)pesan('Tidak ada DPA yang dapat dipetakan.','info');
 }catch(e){pesan(e.message,'error');}}
async function muatData(){const id=el('pilihDpaPemetaan').value;if(!id)return;try{
 dataAktif=await req(root.dataset.urlData+'/'+id);
 const rows=Array.isArray(dataAktif.rekening)?dataAktif.rekening:[];
 const versi=Array.isArray(dataAktif.versi)?dataAktif.versi:[];
 const nomorVersi=versi.map(v=>Number(v.nomor_versi)).filter(Number.isFinite);
 const versiTerakhir=nomorVersi.length?Math.max(...nomorVersi):0;
 const asal=rows.filter(r=>versiTerakhir>0&&Number(r.nomor_versi)<versiTerakhir&&r.rekening_identitas_id);
 const tujuan=rows.filter(r=>versiTerakhir>0&&Number(r.nomor_versi)===versiTerakhir&&r.rekening_identitas_id);
 const opts=a=>a.map(r=>'<option value="'+r.id+'">'+aman(labelRekening(r))+'</option>').join('');
 el('rekeningAsal').innerHTML='<option value="">Pilih rekening asal</option>'+opts(asal);
 el('rekeningTujuan').innerHTML='<option value="">Pilih rekening tujuan</option>'+opts(tujuan);
 renderPemetaan(Array.isArray(dataAktif.pemetaan)?dataAktif.pemetaan:[]);
 }catch(e){pesan(e.message,'error');}}
function renderPemetaan(rows){el('daftarPemetaan').innerHTML=rows.length?rows.map(p=>{const badge=p.status_validasi==='DISETUJUI'?'success':p.status_validasi==='DITOLAK'?'danger':'warning';return '<tr><td><span class="small text-secondary">V'+p.versi_asal+'</span><br><strong>'+aman(p.kode_asal)+'</strong><br>'+aman(p.uraian_asal)+'</td><td><span class="small text-secondary">V'+p.versi_tujuan+'</span><br><strong>'+aman(p.kode_tujuan)+'</strong><br>'+aman(p.uraian_tujuan)+'</td><td>'+aman(p.jenis_pemetaan)+'</td><td><span class="badge text-bg-'+badge+'">'+aman(p.status_validasi)+'</span></td><td>'+aman(p.catatan||'—')+'</td><td class="text-end text-nowrap">'+(p.status_validasi==='MENUNGGU'?'<button class="btn btn-sm btn-success me-1" data-aksi="DISETUJUI" data-id="'+p.id+'">Setujui</button><button class="btn btn-sm btn-outline-danger" data-aksi="DITOLAK" data-id="'+p.id+'">Tolak</button>':'—')+'</td></tr>';}).join(''):'<tr><td colspan="6" class="text-center text-secondary py-4">Belum ada pemetaan.</td></tr>';}
el('pilihDpaPemetaan').addEventListener('change',muatData);
el('simpanPemetaan').addEventListener('click',async()=>{const f=new FormData();f.append('rekening_asal_id',el('rekeningAsal').value);f.append('rekening_tujuan_id',el('rekeningTujuan').value);f.append('jenis_pemetaan',el('jenisPemetaan').value);f.append('catatan',el('catatanPemetaan').value);try{await req(root.dataset.urlSimpan,{method:'POST',body:f});pesan('Pemetaan dicatat dan menunggu pemeriksaan.','success');el('catatanPemetaan').value='';await muatData();}catch(e){pesan(e.message,'error');}});
el('daftarPemetaan').addEventListener('click',async ev=>{const b=ev.target.closest('[data-aksi]');if(!b)return;const keputusan=b.dataset.aksi;let catatan='';if(window.Swal){const r=await Swal.fire({title:keputusan==='DISETUJUI'?'Setujui pemetaan?':'Tolak pemetaan?',input:'textarea',inputLabel:'Catatan pemeriksaan (opsional)',showCancelButton:true,confirmButtonText:'Proses',cancelButtonText:'Batal'});if(!r.isConfirmed)return;catatan=r.value||'';}else if(!window.confirm('Proses keputusan '+keputusan+'?'))return;const f=new FormData();f.append('keputusan',keputusan);f.append('catatan',catatan);try{await req(root.dataset.urlValidasi+'/'+b.dataset.id+'/validasi',{method:'POST',body:f});pesan('Pemeriksaan pemetaan berhasil.','success');await muatData();}catch(e){pesan(e.message,'error');}});
muatDpa();
})();