<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/rapor-anak.css') ?>?v=1.0.0">
<div class="rapor-dashboard">
 <div class="rapor-page-hero">
  <div><div class="rapor-eyebrow">HOME WORKSPACE · PENDIDIKAN</div><h3 class="mb-1 fw-bold">Dashboard Rapor</h3><p class="mb-0 text-secondary">Pantau tren perkembangan nilai dan bandingkan hasil belajar anak.</p></div>
  <a href="<?= site_url(\'home/rapor/kelola\') ?>" class="btn btn-outline-primary rounded-3 px-3"><i class="bi bi-folder2-open me-1"></i>Kelola Data Rapor</a>
 </div>
 <div class="d-flex justify-content-end mb-3"><a href="<?= site_url('home/rapor/kelola') ?>" class="btn btn-outline-primary rounded-3"><i class="bi bi-folder2-open me-1"></i>Kelola Data Rapor</a></div>
 <section class="mb-4" aria-label="Tren nilai anak">
  <div class="row g-3" id="panelTrenNilaiAnak"><div class="col-12 text-secondary">Memuat tren nilai anak...</div></div>
 </section>
 <section class="card border-0 shadow-sm rounded-4 mb-4"><div class="card-body"><div class="row g-3" id="panelAnalisisAnak"><div class="col-12 text-secondary">Memuat filter...</div></div></div></section>
 <section class="card border-0 shadow-sm rounded-4 mb-4"><div class="card-body">
  <div class="row g-2 mb-3" id="filterPerbandingan">
   <div class="col-12 col-md-4"><label class="form-label small">Jenis Analisis</label><select class="form-select" id="bJenis"><option value="rata_rata">Rata-rata semua mata pelajaran</option><option value="mata_pelajaran">Satu mata pelajaran</option><option value="semua_mata_pelajaran">Semua mata pelajaran dalam satu kelas</option></select></div>
   <div class="col-12 col-md-4" id="bWrapMapel"><label class="form-label small">Mata Pelajaran</label><select class="form-select" id="bMapel"></select></div>
   <div class="col-12 col-md-4"><label class="form-label small">Dikelompokkan berdasarkan</label><select class="form-select" id="bKelompok"><option value="kelas">Setiap kelas</option><option value="semester">Setiap semester</option></select></div>
   <div class="col-12 col-md-4"><label class="form-label small">Sekolah</label><select class="form-select" id="bSekolah"></select></div>
   
   <div class="col-12 col-md-4"><label class="form-label small">Kelas</label><select class="form-select" id="bKelas"></select></div>
   <div class="col-12 col-md-4"><label class="form-label small">Semester</label><select class="form-select" id="bSemester"><option value="Rata-rata">Rata-rata 2 semester</option><option value="Bandingkan">Bandingkan 2 semester</option><option>Ganjil</option><option>Genap</option></select></div>
  </div><div class="rapor-chart-wrap"><div class="d-flex justify-content-between mb-2"><strong>Grafik perbandingan nilai</strong><span class="small text-secondary" id="bStatus">Memuat...</span></div><div class="rapor-chart" id="bChart"></div></div>
 </div></section>
</div>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 const base='<?= site_url('home/rapor/analisis') ?>', opsi={};
 const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
 const options=(arr,key,label,first)=>'<option value="">'+first+'</option>'+arr.map(x=>'<option value="'+esc(x[key])+'">'+esc(x[label])+'</option>').join('');
 async function get(url){const r=await fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest'}});const j=await r.json();if(!r.ok||!j.berhasil)throw Error(j.pesan||'Permintaan gagal.');return j.data;}
 async function data(filter){const p=new URLSearchParams();Object.entries(filter).forEach(([k,v])=>{if(Array.isArray(v))v.forEach(x=>p.append('anak_ids[]',x));else if(v!=='')p.set(k,v);});return get(base+'/data?'+p.toString());}
 function chart(el,d,status){
  el.replaceChildren();if(!d.label.length){el.innerHTML='<div class="rapor-chart-empty"><i class="bi bi-activity"></i><span>Belum ada nilai sesuai filter.</span></div>';status.textContent='Tidak ada data';return;}
  const ns='http://www.w3.org/2000/svg',w=1200,h=500,minNilai=60,maxNilai=100,isTren=el.classList.contains('rapor-tren-chart'),p={l:isTren?48:48,r:isTren?42:42,t:42,b:82},pw=w-p.l-p.r,ph=h-p.t-p.b,svg=document.createElementNS(ns,'svg');
  svg.setAttribute('viewBox','0 0 '+w+' '+h);svg.classList.add('rapor-svg-chart');
  const defs=document.createElementNS(ns,'defs'),filter=document.createElementNS(ns,'filter');filter.setAttribute('id','raporGlow');filter.setAttribute('x','-50%');filter.setAttribute('y','-50%');filter.setAttribute('width','200%');filter.setAttribute('height','200%');const blur=document.createElementNS(ns,'feGaussianBlur');blur.setAttribute('stdDeviation','3');blur.setAttribute('result','blur');filter.append(blur);const merge=document.createElementNS(ns,'feMerge');['blur','SourceGraphic'].forEach(n=>{const node=document.createElementNS(ns,'feMergeNode');node.setAttribute('in',n);merge.append(node);});filter.append(merge);defs.append(filter);svg.append(defs);
  [60,70,80,90,100].forEach(v=>{const y=p.t+ph-((v-minNilai)/(maxNilai-minNilai))*ph,line=document.createElementNS(ns,'line');line.setAttribute('x1',p.l);line.setAttribute('x2',w-p.r);line.setAttribute('y1',y);line.setAttribute('y2',y);line.setAttribute('class','rapor-chart-grid');svg.append(line);const t=document.createElementNS(ns,'text');t.setAttribute('x',p.l-12);t.setAttribute('y',y+4);t.setAttribute('text-anchor','end');t.setAttribute('class','rapor-chart-axis');t.textContent=v;svg.append(t);});
  const palette=['#36c5f0','#26d6a2','#b18cff','#ffbd69','#ff6f91','#8ba8ff','#e2d36b','#59d4d8'];
  d.seri.forEach((series,si)=>{const color=palette[si%palette.length];let segment=[];const flush=()=>{if(!segment.length)return;const path=document.createElementNS(ns,'path');path.setAttribute('d',segment.join(' '));path.setAttribute('fill','none');path.setAttribute('stroke',color);path.setAttribute('stroke-width','3.2');path.setAttribute('stroke-linecap','round');path.setAttribute('stroke-linejoin','round');path.setAttribute('filter','url(#raporGlow)');svg.append(path);segment=[];};
    series.data.forEach((value,i)=>{if(value===null){flush();return;}const x=p.l+(d.label.length===1?pw/2:24+i*(pw-48)/(d.label.length-1)),y=p.t+ph-((Number(value)-minNilai)/(maxNilai-minNilai))*ph;segment.push((segment.length?'L':'M')+x+','+y);const dot=document.createElementNS(ns,'circle');dot.setAttribute('cx',x);dot.setAttribute('cy',y);dot.setAttribute('r','5');dot.setAttribute('fill',color);dot.setAttribute('stroke','#fff');dot.setAttribute('stroke-width','1.5');dot.setAttribute('filter','url(#raporGlow)');const title=document.createElementNS(ns,'title');title.textContent=series.nama_anak+' • '+d.label[i]+': '+Number(value).toFixed(2);dot.append(title);svg.append(dot);});flush();});
  d.label.forEach((label,i)=>{const x=p.l+(d.label.length===1?pw/2:24+i*(pw-48)/(d.label.length-1)),t=document.createElementNS(ns,'text');t.setAttribute('x',x);t.setAttribute('y',h-44);t.setAttribute('text-anchor','middle');t.setAttribute('class','rapor-chart-axis');t.textContent=label.length>24?label.slice(0,22)+'…':label;svg.append(t);});
  const tooltip=document.createElement('div');tooltip.className='rapor-chart-tooltip';tooltip.setAttribute('role','status');tooltip.setAttribute('aria-live','polite');
  svg.querySelectorAll('circle').forEach(dot=>{const parent=dot.parentNode;const x=Number(dot.getAttribute('cx')),y=Number(dot.getAttribute('cy'));const valueTitle=dot.querySelector('title')?.textContent||'';const parts=valueTitle.split(':');const value=parts.length>1?parts[parts.length-1].trim():'';const label=document.createElementNS(ns,'text');label.setAttribute('x',x);label.setAttribute('y',Math.max(16,y-12));label.setAttribute('text-anchor','middle');label.setAttribute('class','rapor-chart-value');label.textContent=value.replace(/\.00$/,'');parent.append(label);
    const show=()=>{tooltip.textContent=valueTitle;tooltip.classList.add('is-visible');const er=el.getBoundingClientRect(),sr=svg.getBoundingClientRect();const scaleX=sr.width/w,scaleY=sr.height/h;tooltip.style.left=(x*scaleX+sr.left-er.left)+'px';tooltip.style.top=(y*scaleY+sr.top-er.top-12)+'px';};dot.addEventListener('pointerenter',show);dot.addEventListener('pointermove',show);dot.addEventListener('pointerleave',()=>tooltip.classList.remove('is-visible'));dot.style.cursor='pointer';});
  el.append(svg,tooltip);const legend=document.createElement('div');legend.className='rapor-chart-legend';d.seri.forEach((series,i)=>{const item=document.createElement('span'),dot=document.createElement('i');dot.style.background=palette[i%palette.length];item.append(dot,document.createTextNode(series.nama_anak));legend.append(item);});el.append(legend);status.textContent=d.jumlah_data+' nilai tercatat';
 }


 function filterPanel(panel,id){const v=k=>panel.querySelector('[data-f="'+k+'"]')?.value||'';return {anak_ids:[id],jenis_analisis:v('jenis'),mata_pelajaran_id:v('mapel'),pengelompokan:v('kelompok'),sekolah_id:v('sekolah'),kelas_id:v('kelas'),semester:v('semester')};}
 function panelHtml(){return '<div class="rapor-analisis-panel"><div class="d-flex justify-content-between mb-3"><div><strong>Analisis individual</strong><div class="small text-secondary">Pilih anak dan atur parameter analisis • ASAS</div></div><span class="badge text-bg-light">HOME</span></div><div class="row g-2">'+
 '<div class="col-12 col-md-4"><label class="form-label small">Nama Anak</label><select class="form-select form-select-sm" data-f="anak">'+options(opsi.anak,'id','nama_anak','Pilih anak')+'</select></div>'+
 '<div class="col-12 col-md-4"><label class="form-label small">Jenis Analisis</label><select class="form-select form-select-sm" data-f="jenis"><option value="rata_rata">Rata-rata semua mata pelajaran</option><option value="mata_pelajaran">Satu mata pelajaran</option><option value="semua_mata_pelajaran">Semua mata pelajaran dalam satu kelas</option></select></div>'+
 '<div class="col-12 col-md-4" data-mapel-wrap><label class="form-label small">Mata Pelajaran</label><select class="form-select form-select-sm" data-f="mapel">'+options(opsi.mata_pelajaran,'id','nama_mata_pelajaran','Pilih mata pelajaran')+'</select></div>'+
 '<div class="col-12 col-md-4" data-kelompok-wrap><label class="form-label small">Pengelompokan</label><select class="form-select form-select-sm" data-f="kelompok"><option value="kelas">Setiap kelas</option><option value="semester">Setiap semester</option></select></div>'+
 '<div class="col-12 col-md-4"><label class="form-label small">Sekolah</label><select class="form-select form-select-sm" data-f="sekolah">'+options(opsi.sekolah,'id','nama_sekolah','Semua sekolah')+'</select></div>'+
 '<div class="col-12 col-md-4"><label class="form-label small">Kelas</label><select class="form-select form-select-sm" data-f="kelas">'+options(opsi.kelas,'id','nama_kelas','Semua kelas')+'</select></div>'+
 '<div class="col-12 col-md-4"><label class="form-label small">Semester</label><select class="form-select form-select-sm" data-f="semester"><option value="Rata-rata">Rata-rata 2 semester</option><option value="Bandingkan">Bandingkan 2 semester</option><option>Ganjil</option><option>Genap</option></select></div>'+
 '<div class="col-12 text-end"><button class="btn btn-sm btn-primary" data-apply>Terapkan Filter</button></div></div><div class="rapor-chart-wrap mt-3"><div class="d-flex justify-content-between mb-2"><strong>Grafik nilai</strong><span class="small text-secondary" data-status>Pilih anak</span></div><div class="rapor-chart" data-chart><div class="rapor-chart-empty">Pilih nama anak untuk menampilkan grafik.</div></div></div></div>';}
 async function renderTrenAnak(anakList){
  const wadah=document.getElementById('panelTrenNilaiAnak');wadah.replaceChildren();
  const duaAnak=anakList.slice(0,2);
  if(!duaAnak.length){wadah.innerHTML='<div class="col-12"><div class="rapor-chart-empty">Tambahkan data anak untuk menampilkan tren nilai.</div></div>';return;}
  duaAnak.forEach((anak,index)=>{
   const kolom=document.createElement('div');kolom.className='col-12 col-lg-6';
   const sekolahSD=opsi.sekolah.filter(s=>String(s.jenjang||'').toUpperCase()==='SD');
   const sekolahSMP=opsi.sekolah.filter(s=>String(s.jenjang||'').toUpperCase()==='SMP');
   const daftarSekolah=[...sekolahSD,...sekolahSMP];
   const pilihan=daftarSekolah.map(s=>'<option value="'+esc(s.id)+'">'+esc((s.jenjang?s.jenjang+' • ':'')+s.nama_sekolah)+'</option>').join('');
   kolom.innerHTML='<div class="rapor-tren-card"><div class="rapor-tren-head"><div><div class="rapor-tren-eyebrow">TREN NILAI ANAK '+(index+1)+'</div><h5 class="mb-0">'+esc(anak.nama_anak)+'</h5></div><div class="rapor-tren-filter"><label class="form-label small mb-1" for="trenSekolah'+index+'">Sekolah</label><select class="form-select form-select-sm" id="trenSekolah'+index+'">'+pilihan+'</select></div></div><div class="rapor-tren-chart rapor-chart" id="trenChart'+index+'"><div class="rapor-chart-empty">Memuat grafik...</div></div><div class="rapor-tren-foot">Rata-rata seluruh mata pelajaran • 2 semester</div></div>';
   wadah.append(kolom);
   const select=kolom.querySelector('select'),sd=sekolahSD[0];
   if(sd)select.value=String(sd.id);else if(daftarSekolah.length)select.value=String(daftarSekolah[0].id);
   const status={set textContent(v){const chartEl=kolom.querySelector('.rapor-tren-chart');if(v==='Tidak ada data')chartEl.dataset.status=v;}};
   const muat=async()=>{
    const chartEl=kolom.querySelector('.rapor-tren-chart');
    if(!select.value){chartEl.innerHTML='<div class="rapor-chart-empty">Belum ada master sekolah jenjang SD/SMP.</div>';return;}
    chartEl.innerHTML='<div class="rapor-chart-empty">Memuat grafik...</div>';
    try{const p=new URLSearchParams({anak_id:anak.id,sekolah_id:select.value});const hasil=await get(base+'/tren-anak?'+p.toString());chart(chartEl,hasil,{set textContent(v){}});}
    catch(e){chartEl.innerHTML='<div class="rapor-chart-empty">'+esc(e.message)+'</div>';}
   };
   select.addEventListener('change',muat);muat();
  });
 }

 async function start(){
  const dataOpsi=await get(base+'/opsi');Object.assign(opsi,dataOpsi);const anak=opsi.anak,container=document.getElementById('panelAnalisisAnak');container.replaceChildren();
  await renderTrenAnak(anak);

  if(!anak.length){container.innerHTML='<div class="col-12"><div class="rapor-chart-empty">Belum ada data anak aktif. Silakan tambahkan melalui Kelola Data Rapor.</div></div>';return;}
  const col=document.createElement('div');col.className='col-12';col.innerHTML=panelHtml();container.append(col);
  const panel=col.querySelector('.rapor-analisis-panel'),pilihAnak=panel.querySelector('[data-f="anak"]'),jenis=panel.querySelector('[data-f="jenis"]'),wrap=panel.querySelector('[data-mapel-wrap]'),btn=panel.querySelector('[data-apply]');
  const run=async()=>{const id=Number(pilihAnak.value),status=panel.querySelector('[data-status]');if(!id){status.textContent='Pilih anak terlebih dahulu';panel.querySelector('[data-chart]').innerHTML='<div class="rapor-chart-empty">Pilih nama anak untuk menampilkan grafik.</div>';return;}status.textContent='Memuat...';try{chart(panel.querySelector('[data-chart]'),await data(filterPanel(panel,id)),status);}catch(e){status.textContent=e.message;}};
  const pilihSekolah=panel.querySelector('[data-f="sekolah"]'),pilihKelas=panel.querySelector('[data-f="kelas"]'),wrapKelompok=panel.querySelector('[data-kelompok-wrap]');
  const muatKelas=()=>{const sekolahId=pilihSekolah.value;const kelasTersedia=opsi.kelas.filter(k=>!sekolahId||String(k.sekolah_id)===String(sekolahId));const nilaiLama=pilihKelas.value;pilihKelas.innerHTML=options(kelasTersedia,'id','nama_kelas','Semua kelas');if(kelasTersedia.some(k=>String(k.id)===nilaiLama))pilihKelas.value=nilaiLama;};
  pilihSekolah.addEventListener('change',muatKelas);muatKelas();
  jenis.addEventListener('change',()=>{const semua=jenis.value==='semua_mata_pelajaran';wrap.classList.toggle('d-none',jenis.value!=='mata_pelajaran');wrapKelompok.classList.toggle('d-none',semua);panel.querySelector('[data-f="kelompok"]').disabled=semua;panel.querySelector('[data-f="mapel"]').required=jenis.value==='mata_pelajaran';pilihSekolah.required=semua;pilihKelas.required=semua;});
  jenis.dispatchEvent(new Event('change'));pilihAnak.addEventListener('change',run);btn.addEventListener('click',run);
  document.getElementById('bMapel').innerHTML=options(opsi.mata_pelajaran,'id','nama_mata_pelajaran','Pilih mata pelajaran');document.getElementById('bSekolah').innerHTML=options(opsi.sekolah,'id','nama_sekolah','Semua sekolah');
  document.getElementById('bKelas').innerHTML=options(opsi.kelas,'id','nama_kelas','Semua kelas');
  const bJenis=document.getElementById('bJenis'),bWrap=document.getElementById('bWrapMapel'),status=document.getElementById('bStatus');bJenis.addEventListener('change',()=>{bWrap.classList.toggle('d-none',bJenis.value!=='mata_pelajaran');document.getElementById('bKelompok').disabled=bJenis.value==='semua_mata_pelajaran';});
  const runB=async()=>{if(anak.length<2){status.textContent='Perlu dua anak aktif.';return;}status.textContent='Memuat...';try{const f={anak_ids:anak.map(a=>a.id),jenis_analisis:bJenis.value,mata_pelajaran_id:document.getElementById('bMapel').value,pengelompokan:document.getElementById('bKelompok').value,sekolah_id:document.getElementById('bSekolah').value,kelas_id:document.getElementById('bKelas').value,semester:document.getElementById('bSemester').value};chart(document.getElementById('bChart'),await data(f),status);}catch(e){status.textContent=e.message;}};
  document.querySelectorAll('#filterPerbandingan select').forEach(el=>el.addEventListener('change',runB));bJenis.dispatchEvent(new Event('change'));runB();
 }
 start().catch(e=>{document.getElementById('panelAnalisisAnak').innerHTML='<div class="alert alert-danger">'+esc(e.message)+'</div>';});
});
</script>
<?= $this->endSection() ?>