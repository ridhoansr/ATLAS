<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#102942">
<title><?= esc($judul) ?> | ATLAS</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<style>
:root{--navy:#102942;--navy2:#1b4261;--blue:#28647e;--teal:#36b7bb;--gold:#c5a15a;--ink:#20364b;--muted:#78899a;--line:#e6edf2;--canvas:#f2f6f9}
*{box-sizing:border-box}body{margin:0;background:var(--canvas);color:var(--ink);font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif}
.public-hero{position:relative;overflow:hidden;color:#fff;background:radial-gradient(ellipse at 88% 15%,rgba(54,183,187,.35),transparent 32%),radial-gradient(ellipse at 10% 100%,rgba(57,111,160,.25),transparent 35%),linear-gradient(118deg,#0d2037 0%,#183b5a 58%,#176078 100%);border-radius:0 0 28px 28px}
.public-hero:before{content:"";position:absolute;inset:0;background-image:linear-gradient(rgba(255,255,255,.035) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.035) 1px,transparent 1px);background-size:38px 38px;mask-image:linear-gradient(90deg,transparent,#000 35%,#000)}
.public-hero:after{content:"";position:absolute;width:330px;height:330px;border:1px solid rgba(113,222,220,.12);border-radius:50%;right:7%;top:-210px;box-shadow:0 0 0 35px rgba(113,222,220,.025),0 0 0 75px rgba(113,222,220,.02)}
.hero-inner{position:relative;z-index:1}.brand-mark{width:42px;height:42px;display:grid;place-items:center;border:1px solid rgba(105,221,222,.38);border-radius:13px;background:rgba(255,255,255,.08);color:#75e0df;font-size:1.2rem}.eyebrow{font-size:.67rem;letter-spacing:.16em;font-weight:800;color:#77d9dd}.hero-title{font-size:clamp(2rem,4vw,3rem);font-weight:800;letter-spacing:-.055em}.hero-subtitle{color:#b7cad8}.hero-balance{max-width:390px;border:1px solid rgba(141,218,220,.2);background:linear-gradient(135deg,rgba(255,255,255,.12),rgba(255,255,255,.045));backdrop-filter:blur(12px);border-radius:18px;padding:1.15rem 1.3rem;box-shadow:0 16px 40px rgba(0,0,0,.12)}.hero-balance-label{font-size:.68rem;letter-spacing:.12em;color:#a9c9d4;font-weight:700}.hero-balance-value{font-size:clamp(1.55rem,3vw,2.15rem);font-weight:800;letter-spacing:-.045em;font-variant-numeric:tabular-nums}
.main-wrap{max-width:1280px}.summary-card,.insight-card,.history-card{background:#fff;border:1px solid var(--line);border-radius:18px;box-shadow:0 12px 34px rgba(22,54,80,.045)}.summary-card{height:100%;padding:1.15rem;position:relative;overflow:hidden}.summary-card:after{content:"";position:absolute;width:92px;height:92px;right:-38px;top:-42px;border-radius:50%;background:rgba(54,183,187,.075)}.summary-icon{width:40px;height:40px;display:grid;place-items:center;border-radius:12px;background:#edf7f8;color:#238c9a;font-size:1.1rem}.summary-icon.gold{background:#faf5e9;color:#a9843f}.summary-label{font-size:.68rem;letter-spacing:.1em;font-weight:800;color:#8191a0}.summary-value{display:block;margin-top:.35rem;font-size:clamp(1.12rem,2vw,1.42rem);font-weight:800;letter-spacing:-.035em;color:#1c3b56;font-variant-numeric:tabular-nums}.summary-note{font-size:.76rem;color:#8795a2}.section-kicker{font-size:.66rem;letter-spacing:.14em;color:#2699a5;font-weight:800}.section-title{font-size:1.02rem;font-weight:800;letter-spacing:-.02em;color:#203b53}.section-note{font-size:.78rem;color:#82909e}.insight-card{padding:1.2rem;height:100%}.chart-wrap{position:relative;height:260px}.chart-wrap.compact{height:230px}.chart-empty{display:none;position:absolute;inset:0;align-items:center;justify-content:center;text-align:center;color:#8a98a5;font-size:.85rem;background:rgba(255,255,255,.86);border-radius:12px}.cash-summary{display:flex;gap:1.25rem;flex-wrap:wrap}.cash-item{display:flex;align-items:center;gap:.5rem;font-size:.78rem;color:#718292}.cash-dot{width:8px;height:8px;border-radius:50%}.cash-value{font-size:1.15rem;font-weight:800;color:#203b53;font-variant-numeric:tabular-nums}.cash-divider{height:1px;background:var(--line);margin:.9rem 0}.history-card{padding:1.35rem}.status-pill{display:inline-flex;align-items:center;gap:.4rem;border:1px solid #dcebe7;background:#f1f8f5;color:#287b66;border-radius:999px;padding:.42rem .8rem;font-size:.72rem;font-weight:700}.status-pill.closed{border-color:#e8e5d9;background:#faf8f1;color:#92753a}.filter-panel{padding:1rem;background:linear-gradient(135deg,#f8fbfd,#f1f7fa);border:1px solid #e2ebf1;border-radius:15px}.filter-label{font-size:.66rem;letter-spacing:.08em;font-weight:800;color:#73889a;text-transform:uppercase;margin-bottom:.42rem}.filter-control{min-height:43px;border:1px solid #dce6ed;border-radius:10px;font-size:.86rem}.filter-control:focus{border-color:#48b9c1;box-shadow:0 0 0 .2rem rgba(54,183,187,.13)}.filter-search{position:relative}.filter-search i{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:#91a1ae}.filter-search input{padding-left:38px}.filter-reset{min-height:43px;border:1px solid #d8e4eb;border-radius:10px;background:#fff;color:#536c80}.filter-meta{font-size:.74rem;color:#8292a0}.table-saving{min-width:720px;margin:0}.table-saving thead th{position:sticky;top:0;z-index:1;background:#edf3f7;color:#607487;font-size:.66rem;letter-spacing:.07em;white-space:nowrap;padding:.9rem}.table-saving tbody td{padding:.82rem .9rem;vertical-align:middle;border-color:#edf1f4;font-size:.84rem}.table-saving tbody tr:hover{background:#f8fbfc}.table-saving .num{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}.table-saving .opening td{background:#f0f7f8;font-weight:700}.amount-in{color:#16866f;font-weight:700}.amount-out{color:#c16b51;font-weight:700}.pagination-control{border:1px solid #dce5eb;background:#fff;border-radius:9px;color:#536b7f;font-size:.78rem;padding:.4rem .7rem}.pagination-control:disabled{opacity:.42}.footer-note{font-size:.76rem;color:#91a0ad}.footer-brand{color:#52778b;font-weight:800;letter-spacing:.08em}
@media(max-width:767px){.public-hero{border-radius:0 0 22px 22px}.hero-balance{margin-top:1rem}.chart-wrap{height:235px}.chart-wrap.compact{height:215px}.history-card{padding:1rem}.summary-card{padding:1rem}}
@media(prefers-reduced-motion:no-preference){.summary-card,.insight-card{transition:transform .2s ease,box-shadow .2s ease}.summary-card:hover,.insight-card:hover{transform:translateY(-2px);box-shadow:0 16px 38px rgba(22,54,80,.075)}}
</style>
</head>
<body>
<header class="public-hero py-4 py-lg-5">
 <div class="container main-wrap hero-inner">
  <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-4">
   <div>
    <div class="d-flex align-items-center gap-2 mb-4"><div class="brand-mark"><i class="bi bi-activity"></i></div><div><div class="fw-bold small">ATLAS</div><div class="eyebrow">FINANCIAL INTELLIGENCE</div></div></div>
    <div class="eyebrow mb-2">PUBLIC FINANCE REPORT / <?= esc($periode['tahun']) ?></div>
    <h1 class="hero-title mb-2"><?= esc($kategori['nama_kategori']) ?></h1>
    <p class="hero-subtitle mb-0">Transparansi pencatatan dan perkembangan kas kategori.</p>
   </div>
   <div class="hero-balance">
    <div class="hero-balance-label mb-2"><i class="bi bi-wallet2 me-1"></i> TOTAL SALDO SAAT INI</div>
    <div class="hero-balance-value">Rp <?= esc(number_format((float) $saldoAkhir, 0, ',', '.')) ?></div>
    <div class="small mt-2" style="color:#b7d0da"><i class="bi bi-calendar3 me-1"></i> Periode <?= esc($periode['tahun']) ?></div>
   </div>
  </div>
 </div>
</header>
<main class="container main-wrap py-4 py-lg-5">
 <section class="row g-3 mb-4">
  <div class="col-12 col-md-4"><div class="summary-card"><div class="d-flex justify-content-between align-items-start"><div><div class="summary-label">SALDO AWAL</div><strong class="summary-value">Rp <?= esc(number_format((float) $kategori['saldo_awal'],0,',','.')) ?></strong><div class="summary-note mt-1"><?= esc(date('d/m/Y',strtotime($kategori['tanggal_saldo_awal']))) ?></div></div><div class="summary-icon"><i class="bi bi-safe2"></i></div></div></div></div>
  <div class="col-12 col-md-4"><div class="summary-card"><div class="d-flex justify-content-between align-items-start"><div><div class="summary-label">JUMLAH TRANSAKSI</div><strong class="summary-value"><?= esc(number_format((int) $grafik['jumlah'],0,',','.')) ?></strong><div class="summary-note mt-1">Seluruh transaksi periode ini</div></div><div class="summary-icon"><i class="bi bi-arrow-left-right"></i></div></div></div></div>
  <div class="col-12 col-md-4"><div class="summary-card"><div class="d-flex justify-content-between align-items-start"><div><div class="summary-label">SALDO AKHIR</div><strong class="summary-value">Rp <?= esc(number_format((float) $saldoAkhir,0,',','.')) ?></strong><div class="summary-note mt-1">Saldo berjalan terakhir</div></div><div class="summary-icon gold"><i class="bi bi-gem"></i></div></div></div></div>
 </section>

 <section class="row g-3 mb-3">
  <div class="col-12 col-lg-7"><div class="insight-card">
   <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3"><div><div class="section-kicker mb-1">CASH FLOW ANALYTICS</div><h2 class="section-title mb-1">Arus Kas Bulanan</h2><div class="section-note">Perbandingan pemasukan dan pengeluaran selama <?= esc($periode['tahun']) ?>.</div></div><span class="badge rounded-pill text-bg-light border">12 Bulan</span></div>
   <div class="cash-summary mb-3"><div><div class="section-note">Total pemasukan</div><div class="cash-value text-success">Rp <?= esc(number_format((float) $grafik['total_masuk'],0,',','.')) ?></div></div><div><div class="section-note">Total pengeluaran</div><div class="cash-value" style="color:#c16b51">Rp <?= esc(number_format((float) $grafik['total_keluar'],0,',','.')) ?></div></div></div>
   <div class="chart-wrap"><canvas id="cashFlowChart" role="img" aria-label="Grafik pemasukan dan pengeluaran bulanan"></canvas><div class="chart-empty" id="cashFlowEmpty">Belum ada transaksi pemasukan atau pengeluaran.</div></div>
  </div></div>
  <div class="col-12 col-lg-5"><div class="insight-card">
   <div class="section-kicker mb-1">BALANCE MONITOR</div><h2 class="section-title mb-1">Perkembangan Saldo</h2><div class="section-note mb-3">Perubahan saldo berdasarkan transaksi bulanan.</div>
   <div class="chart-wrap compact"><canvas id="balanceChart" role="img" aria-label="Grafik perkembangan saldo bulanan"></canvas></div>
   <div class="cash-divider"></div><div class="d-flex justify-content-between align-items-center"><span class="section-note">Saldo akhir periode</span><strong class="cash-value">Rp <?= esc(number_format((float) $saldoAkhir,0,',','.')) ?></strong></div>
  </div></div>
 </section>

 <section class="insight-card mb-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><div class="section-kicker mb-1">FINANCIAL SUMMARY</div><h2 class="section-title mb-0">Ringkasan Arus Kas</h2></div><span class="section-note">Akumulasi seluruh transaksi · <?= esc($periode['tahun']) ?></span></div>
  <div class="row g-3">
   <div class="col-12 col-md-4"><div class="p-3 rounded-3" style="background:#f0f8f5"><div class="section-note mb-1"><i class="bi bi-graph-up-arrow me-1 text-success"></i>Total pemasukan</div><div class="cash-value text-success">Rp <?= esc(number_format((float) $grafik['total_masuk'],0,',','.')) ?></div></div></div>
   <div class="col-12 col-md-4"><div class="p-3 rounded-3" style="background:#fcf4f1"><div class="section-note mb-1"><i class="bi bi-graph-down-arrow me-1" style="color:#c16b51"></i>Total pengeluaran</div><div class="cash-value" style="color:#c16b51">Rp <?= esc(number_format((float) $grafik['total_keluar'],0,',','.')) ?></div></div></div>
   <div class="col-12 col-md-4"><div class="p-3 rounded-3" style="background:#f1f5fa"><div class="section-note mb-1"><i class="bi bi-calculator me-1"></i>Selisih arus kas</div><div class="cash-value">Rp <?= esc(number_format((float) $grafik['total_masuk'] - (float) $grafik['total_keluar'],0,',','.')) ?></div></div></div>
  </div>
 </section>

 <section class="history-card">
  <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
   <div><div class="section-kicker mb-1">TRANSACTION LEDGER</div><h2 class="section-title mb-1">Riwayat Transaksi</h2><p class="section-note mb-0">Rincian pemasukan, pengeluaran, dan saldo berjalan.</p></div>
   <span class="status-pill <?= $periode['status'] === 'DITUTUP' ? 'closed' : '' ?>"><i class="bi bi-<?= $periode['status'] === 'DITUTUP' ? 'lock-fill' : 'broadcast' ?>"></i><?= esc($periode['status'] === 'DITUTUP' ? 'Periode ditutup' : 'Periode berjalan') ?></span>
  </div>
  <div class="filter-panel mb-3"><div class="row g-3 align-items-end">
   <div class="col-12 col-lg-4"><label class="filter-label" for="filterKeterangan">Cari keterangan</label><div class="filter-search"><i class="bi bi-search"></i><input type="search" id="filterKeterangan" class="form-control filter-control" placeholder="Cari item / keterangan transaksi..." autocomplete="off"></div></div>
   <div class="col-6 col-lg-3"><label class="filter-label" for="filterDari">Tanggal dari</label><input type="date" id="filterDari" class="form-control filter-control"></div>
   <div class="col-6 col-lg-3"><label class="filter-label" for="filterSampai">Tanggal sampai</label><input type="date" id="filterSampai" class="form-control filter-control"></div>
   <div class="col-12 col-lg-2"><button type="button" class="btn filter-reset w-100" id="resetFilter"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset filter</button></div>
  </div><div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"><span class="filter-meta" id="filterInfo"><i class="bi bi-funnel me-1"></i>Menampilkan seluruh transaksi</span><span class="filter-meta">Filter langsung tanpa memuat ulang halaman</span></div></div>
  <div class="table-responsive"><table class="table table-saving align-middle"><thead><tr><th>TANGGAL</th><th>ITEM / KETERANGAN</th><th class="text-end">MASUK (RP)</th><th class="text-end">KELUAR (RP)</th><th class="text-end">SALDO (RP)</th></tr></thead>
   <tbody class="opening-group"><tr class="opening"><td><?= esc(date('d/m/Y',strtotime($kategori['tanggal_saldo_awal']))) ?></td><td>Saldo Awal</td><td class="num"><?= esc(number_format((float)$kategori['saldo_awal'],0,',','.')) ?></td><td class="num">—</td><td class="num"><?= esc(number_format((float)$kategori['saldo_awal'],0,',','.')) ?></td></tr></tbody>
   <tbody id="savingPublikRows"><?php if (!$transaksi): ?><tr><td colspan="5" class="text-center text-secondary py-5">Belum ada transaksi.</td></tr><?php else: foreach ($transaksi as $baris): ?><tr><td><?= esc(date('d/m/Y',strtotime($baris['tanggal']))) ?></td><td><?= esc($baris['item']) ?></td><td class="num amount-in"><?= (float)$baris['masuk'] > 0 ? esc(number_format((float)$baris['masuk'],0,',','.')) : '—' ?></td><td class="num amount-out"><?= (float)$baris['keluar'] > 0 ? esc(number_format((float)$baris['keluar'],0,',','.')) : '—' ?></td><td class="num fw-semibold"><?= esc(number_format((float)$baris['saldo'],0,',','.')) ?></td></tr><?php endforeach; endif; ?></tbody>
  </table></div>
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3"><span class="filter-meta" id="paginationInfo"></span><div class="d-flex align-items-center gap-2"><select id="savingPublikPerHalaman" class="form-select form-select-sm filter-control" style="width:auto"><option value="25">25 baris</option><option value="50">50 baris</option><option value="100">100 baris</option></select><div class="btn-group btn-group-sm"><button class="pagination-control" id="savingPublikPrev" type="button">‹ Sebelumnya</button><button class="pagination-control" id="savingPublikNext" type="button">Berikutnya ›</button></div></div></div>
 </section>
 <footer class="text-center mt-4"><div class="footer-note">Informasi ditampilkan untuk umum dalam mode baca-saja.</div><div class="footer-brand small mt-1">ATLAS · FINANCIAL INTELLIGENCE</div></footer>
</main>
<script>
(() => {
 const grafik=<?= json_encode($grafik, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;
 const rupiah=v=>'Rp '+new Intl.NumberFormat('id-ID',{maximumFractionDigits:0}).format(Number(v||0));
 const chartFont={family:'Inter, system-ui, sans-serif'};
 const commonOptions={responsive:true,maintainAspectRatio:false,interaction:{intersect:false,mode:'index'},plugins:{legend:{position:'bottom',labels:{usePointStyle:true,boxWidth:7,boxHeight:7,padding:18,font:{...chartFont,size:11},color:'#718394'}},tooltip:{backgroundColor:'#102942',padding:12,titleFont:{...chartFont,weight:'600'},bodyFont:{...chartFont},callbacks:{label:c=>' '+c.dataset.label+': '+rupiah(c.parsed.y)}}},scales:{x:{grid:{display:false},ticks:{color:'#8192a0',font:{...chartFont,size:10}},border:{display:false}},y:{beginAtZero:false,grid:{color:'rgba(111,139,158,.12)'},ticks:{color:'#8192a0',font:{...chartFont,size:10},callback:v=>new Intl.NumberFormat('id-ID',{notation:'compact',maximumFractionDigits:1}).format(v)},border:{display:false}}}};
 const cashHasData=grafik.masuk.some(v=>v>0)||grafik.keluar.some(v=>v>0);
 if(cashHasData){new Chart(document.getElementById('cashFlowChart'),{type:'bar',data:{labels:grafik.labels,datasets:[{label:'Pemasukan',data:grafik.masuk,backgroundColor:'rgba(43,164,139,.82)',borderRadius:5,maxBarThickness:19},{label:'Pengeluaran',data:grafik.keluar,backgroundColor:'rgba(207,119,91,.78)',borderRadius:5,maxBarThickness:19}]},options:{...commonOptions,scales:{...commonOptions.scales,y:{...commonOptions.scales.y,beginAtZero:true}}}});}else{document.getElementById('cashFlowEmpty').style.display='flex';}
 new Chart(document.getElementById('balanceChart'),{type:'line',data:{labels:grafik.labels,datasets:[{label:'Saldo',data:grafik.saldo,borderColor:'#2699a7',backgroundColor:'rgba(54,183,187,.13)',fill:true,tension:.34,pointRadius:2.5,pointHoverRadius:5,pointBackgroundColor:'#2699a7',borderWidth:2.5}]},options:{...commonOptions,plugins:{...commonOptions.plugins,legend:{display:false}}}});
 const cari=document.getElementById('filterKeterangan'),dari=document.getElementById('filterDari'),sampai=document.getElementById('filterSampai'),reset=document.getElementById('resetFilter');
 const info=document.getElementById('filterInfo'),pageInfo=document.getElementById('paginationInfo'),tbody=document.getElementById('savingPublikRows'),per=document.getElementById('savingPublikPerHalaman'),prev=document.getElementById('savingPublikPrev'),next=document.getElementById('savingPublikNext');
 let halaman=1,totalHalaman=<?= (int)$pagination['total_halaman'] ?>,debounce=null;
 const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
 const angka=v=>new Intl.NumberFormat('id-ID',{maximumFractionDigits:0}).format(Number(v||0));
 async function muat(hal=1){
  halaman=hal;tbody.innerHTML='<tr><td colspan="5" class="text-center text-secondary py-5"><span class="spinner-border spinner-border-sm me-2"></span>Memuat transaksi...</td></tr>';
  const q=new URLSearchParams({halaman:String(halaman),per_halaman:per.value,cari:cari.value,dari:dari.value,sampai:sampai.value});
  try{
   const r=await fetch(location.pathname.replace(/\/$/,'')+'/data?'+q.toString(),{headers:{'X-Requested-With':'XMLHttpRequest'}});
   const j=await r.json();if(!r.ok||!j.berhasil)throw new Error(j.pesan||'Transaksi gagal dimuat.');
   const d=j.data;totalHalaman=d.total_halaman;
   tbody.innerHTML=d.transaksi.length?d.transaksi.map(t=>'<tr><td>'+esc(t.tanggal.split('-').reverse().join('/'))+'</td><td>'+esc(t.item)+'</td><td class="num amount-in">'+(Number(t.masuk)>0?angka(t.masuk):'—')+'</td><td class="num amount-out">'+(Number(t.keluar)>0?angka(t.keluar):'—')+'</td><td class="num fw-semibold">'+angka(t.saldo)+'</td></tr>').join(''):'<tr><td colspan="5" class="text-center text-secondary py-5">Tidak ada transaksi yang cocok.</td></tr>';
   const mulai=d.total_data?(d.halaman-1)*d.per_halaman+1:0,akhir=Math.min(d.halaman*d.per_halaman,d.total_data);
   info.textContent='Menampilkan '+mulai+'–'+akhir+' dari '+d.total_data+' transaksi';
   pageInfo.textContent='Halaman '+d.halaman+' / '+d.total_halaman;
   prev.disabled=d.halaman<=1;next.disabled=d.halaman>=d.total_halaman;
  }catch(e){tbody.innerHTML='<tr><td colspan="5" class="text-center text-danger py-5">'+esc(e.message)+'</td></tr>';info.textContent='Gagal memuat data';pageInfo.textContent='';}
 }
 cari.addEventListener('input',()=>{clearTimeout(debounce);debounce=setTimeout(()=>muat(1),350);});
 [dari,sampai].forEach(el=>el.addEventListener('change',()=>muat(1)));
 reset.addEventListener('click',()=>{cari.value='';dari.value='';sampai.value='';muat(1);});
 per.addEventListener('change',()=>muat(1));prev.addEventListener('click',()=>muat(Math.max(1,halaman-1)));next.addEventListener('click',()=>muat(Math.min(totalHalaman,halaman+1)));
 muat(1);
})();
</script>
</body></html>
