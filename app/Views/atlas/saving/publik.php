<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#172b4d">
<title><?= esc($judul) ?> | ATLAS</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
:root{--atlas-navy:#172b4d;--atlas-blue:#24466d;--atlas-cyan:#49b7c8}
body{background:#f3f6fa;color:#24364b}.public-hero{background:radial-gradient(circle at 85% 20%,#327b98 0,transparent 32%),linear-gradient(120deg,var(--atlas-navy),var(--atlas-blue));color:#fff;border-radius:0 0 24px 24px}
.public-card{border:1px solid #e8edf3;border-radius:16px;box-shadow:0 8px 28px #172b4d0c}.summary-card{height:100%;background:#fff;border:1px solid #e8edf3;border-radius:14px;padding:1rem 1.15rem}.summary-card .label{font-size:.78rem;color:#74849a;font-weight:600}.summary-card strong{display:block;font-size:1.35rem;color:#183b5b;margin-top:.35rem}.table-saving{min-width:720px;margin:0}.table-saving thead th{background:#f4f7fb;color:#5d6d80;font-size:.75rem;letter-spacing:.025em;white-space:nowrap;padding:1rem}.table-saving tbody td{padding:.85rem 1rem;vertical-align:middle}.table-saving .num{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}.table-saving .opening{background:#f8fafc;font-weight:600}.footer-note{color:#8795a7;font-size:.8rem}
.public-hero{position:relative;overflow:hidden;background-color:#142943;background-image:radial-gradient(circle at 82% 18%,rgba(67,190,210,.28),transparent 26%),radial-gradient(circle at 8% 95%,rgba(76,119,180,.25),transparent 30%),linear-gradient(118deg,#101f38,#1d4266 68%,#1b6175)}
.public-hero:after{content:"";position:absolute;inset:0;background-image:linear-gradient(rgba(255,255,255,.035) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.035) 1px,transparent 1px);background-size:34px 34px;mask-image:linear-gradient(90deg,transparent,#000)}
.public-hero>.container{position:relative;z-index:1}
.public-eyebrow{display:inline-flex;align-items:center;gap:.5rem;border:1px solid rgba(110,225,235,.35);border-radius:999px;padding:.38rem .8rem;background:rgba(255,255,255,.07);letter-spacing:.12em;font-size:.68rem}
.public-hero h1{letter-spacing:-.035em}
.summary-card{position:relative;overflow:hidden;box-shadow:0 12px 34px rgba(20,44,73,.055);transition:transform .2s,border-color .2s}
.summary-card:after{content:"";position:absolute;width:90px;height:90px;border-radius:50%;right:-34px;top:-38px;background:rgba(55,177,197,.08)}
.summary-card strong{font-variant-numeric:tabular-nums;letter-spacing:-.035em}
.public-card{box-shadow:0 14px 42px rgba(20,44,73,.06)}
.filter-panel{background:linear-gradient(135deg,#f8fbfe,#f1f7fb);border:1px solid #e2ebf3;border-radius:15px;padding:1rem}
.filter-label{font-size:.7rem;font-weight:700;letter-spacing:.08em;color:#6b7f94;text-transform:uppercase;margin-bottom:.4rem}
.filter-control{min-height:44px;border:1px solid #dce6ef;border-radius:10px;background-color:#fff}
.filter-control:focus{border-color:#4db7c8;box-shadow:0 0 0 .2rem rgba(77,183,200,.13)}
.filter-search-wrap{position:relative}.filter-search-wrap .bi-search{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#8a9bad}.filter-search-wrap input{padding-left:40px}
.filter-reset{min-height:44px;border-radius:10px;border:1px solid #d8e4ed;background:#fff;color:#49637c}
.filter-meta{font-size:.78rem;color:#74869a}
.table-saving thead th{position:sticky;top:0;z-index:1;background:#edf3f8}
.table-saving tbody tr{transition:background .15s}
.table-saving tbody tr:hover:not(.opening){background:#f7fbfd}
.table-saving tbody td{border-color:#edf1f5}
.table-saving .opening td{background:#f0f7fa}
.amount-in{color:#13856e;font-weight:600}.amount-out{color:#c16a48;font-weight:600}
@media(max-width:575px){.public-hero{border-radius:0 0 20px 20px}.public-hero h1{font-size:1.65rem}.summary-card strong{font-size:1.15rem}.filter-panel{padding:.85rem}.table-saving{min-width:720px}}
</style>
</head>
<body>
<header class="public-hero py-4 py-md-5 mb-4"><div class="container">
<div class="public-eyebrow text-info fw-semibold mb-3"><i class="bi bi-activity"></i> ATLAS · OFFICE / FINANCE</div>
<h1 class="display-6 fw-bold mb-2"><?= esc($kategori['nama_kategori']) ?></h1>
<p class="text-white-50 mb-0">Informasi pencatatan kas kategori · Tahun <?= esc($periode['tahun']) ?></p>
</div></header>
<main class="container pb-5">
<section class="row g-3 mb-3">
<div class="col-12 col-md-4"><div class="summary-card"><div class="label">SALDO AWAL</div><strong><?= esc('Rp ' . number_format((float)$kategori['saldo_awal'],0,',','.')) ?></strong><small class="text-secondary"><?= esc(date('d/m/Y',strtotime($kategori['tanggal_saldo_awal']))) ?></small></div></div>
<div class="col-12 col-md-4"><div class="summary-card"><div class="label">JUMLAH TRANSAKSI</div><strong><?= count($transaksi) ?></strong><small class="text-secondary">Transaksi tercatat pada periode ini</small></div></div>
<div class="col-12 col-md-4"><div class="summary-card"><div class="label">SALDO AKHIR</div><strong><?= esc('Rp ' . number_format($saldoAkhir,0,',','.')) ?></strong><small class="text-secondary">Per <?= esc($periode['tahun']) ?></small></div></div>
</section>
<section class="public-card bg-white p-3 p-md-4">
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
<div><h2 class="h5 fw-bold mb-1">Riwayat Transaksi</h2><p class="small text-secondary mb-0">Rincian pemasukan, pengeluaran, dan saldo berjalan.</p></div>
<span class="badge rounded-pill text-bg-light border px-3 py-2"><?= esc($periode['status'] === 'DITUTUP' ? 'Periode ditutup' : 'Periode berjalan') ?></span>
</div>
<div class="filter-panel mb-3">
<div class="row g-3 align-items-end">
<div class="col-12 col-lg-4"><label class="filter-label" for="filterKeterangan">Cari keterangan</label><div class="filter-search-wrap"><i class="bi bi-search"></i><input type="search" id="filterKeterangan" class="form-control filter-control" placeholder="Cari item / keterangan transaksi..." autocomplete="off"></div></div>
<div class="col-6 col-lg-3"><label class="filter-label" for="filterDari">Tanggal dari</label><input type="date" id="filterDari" class="form-control filter-control"></div>
<div class="col-6 col-lg-3"><label class="filter-label" for="filterSampai">Tanggal sampai</label><input type="date" id="filterSampai" class="form-control filter-control"></div>
<div class="col-12 col-lg-2"><button type="button" class="btn filter-reset w-100" id="resetFilter"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset filter</button></div>
</div>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"><span class="filter-meta" id="filterInfo"><i class="bi bi-funnel me-1"></i>Menampilkan seluruh transaksi</span><span class="filter-meta">Filter berlaku langsung tanpa memuat ulang halaman</span></div>
</div>
<div class="table-responsive"><table class="table table-saving align-middle">
<thead><tr><th>TANGGAL</th><th>ITEM / KETERANGAN</th><th class="text-end">MASUK (RP)</th><th class="text-end">KELUAR (RP)</th><th class="text-end">SALDO (RP)</th></tr></thead>
<tbody class="opening-group">
<tr class="opening"><td><?= esc(date('d/m/Y',strtotime($kategori['tanggal_saldo_awal']))) ?></td><td>Saldo Awal</td><td class="num"><?= esc(number_format((float)$kategori['saldo_awal'],0,',','.')) ?></td><td class="num">—</td><td class="num"><?= esc(number_format((float)$kategori['saldo_awal'],0,',','.')) ?></td></tr>
</tbody>
<tbody id="savingPublikRows">
<?php if (!$transaksi): ?><tr><td colspan="5" class="text-center text-secondary py-5">Belum ada transaksi.</td></tr><?php else: foreach ($transaksi as $baris): ?>
<tr><td><?= esc(date('d/m/Y',strtotime($baris['tanggal']))) ?></td><td><?= esc($baris['item']) ?></td><td class="num amount-in"><?= (float)$baris['masuk'] > 0 ? esc(number_format((float)$baris['masuk'],0,',','.')) : '—' ?></td><td class="num amount-out"><?= (float)$baris['keluar'] > 0 ? esc(number_format((float)$baris['keluar'],0,',','.')) : '—' ?></td><td class="num fw-semibold"><?= esc(number_format((float)$baris['saldo'],0,',','.')) ?></td></tr>
<?php endforeach; endif; ?>
</tbody>
</table></div>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3"><span class="filter-meta" id="filterInfo"></span><div class="d-flex align-items-center gap-2"><select id="savingPublikPerHalaman" class="form-select form-select-sm" style="width:auto"><option value="25">25 baris</option><option value="50">50 baris</option><option value="100">100 baris</option></select><div class="btn-group btn-group-sm"><button class="btn btn-outline-secondary" id="savingPublikPrev">‹ Sebelumnya</button><button class="btn btn-outline-secondary" id="savingPublikNext">Berikutnya ›</button></div></div></div>
</section>
<p class="footer-note text-center mt-3 mb-0">Informasi ini ditampilkan untuk umum dalam mode baca-saja. ATLAS · OFFICE</p>
<script>
(() => {
 const cari=document.getElementById('filterKeterangan'),dari=document.getElementById('filterDari'),sampai=document.getElementById('filterSampai'),reset=document.getElementById('resetFilter');
 const info=document.getElementById('filterInfo'),tbody=document.getElementById('savingPublikRows'),per=document.getElementById('savingPublikPerHalaman'),prev=document.getElementById('savingPublikPrev'),next=document.getElementById('savingPublikNext');
 let halaman=1,totalHalaman=<?= (int)$pagination['total_halaman'] ?>,debounce=null;
 const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
 const angka=v=>new Intl.NumberFormat('id-ID',{maximumFractionDigits:0}).format(Number(v||0));
 async function muat(hal=1){
  halaman=hal;tbody.innerHTML='<tr><td colspan="5" class="text-center text-secondary py-5">Memuat transaksi...</td></tr>';
  const q=new URLSearchParams({halaman:String(halaman),per_halaman:per.value,cari:cari.value,dari:dari.value,sampai:sampai.value});
  try{
   const r=await fetch(location.pathname+'/data?'+q.toString(),{headers:{'X-Requested-With':'XMLHttpRequest'}});
   const j=await r.json();if(!r.ok||!j.berhasil)throw new Error(j.pesan||'Transaksi gagal dimuat.');
   const d=j.data;totalHalaman=d.total_halaman;
   tbody.innerHTML=d.transaksi.length?d.transaksi.map(t=>'<tr><td>'+esc(t.tanggal.split('-').reverse().join('/'))+'</td><td>'+esc(t.item)+'</td><td class="num amount-in">'+(Number(t.masuk)>0?angka(t.masuk):'—')+'</td><td class="num amount-out">'+(Number(t.keluar)>0?angka(t.keluar):'—')+'</td><td class="num fw-semibold">'+angka(t.saldo)+'</td></tr>').join(''):'<tr><td colspan="5" class="text-center text-secondary py-5">Tidak ada transaksi yang cocok.</td></tr>';
   const mulai=d.total_data?(d.halaman-1)*d.per_halaman+1:0,akhir=Math.min(d.halaman*d.per_halaman,d.total_data);
   info.textContent='Menampilkan '+mulai+'–'+akhir+' dari '+d.total_data+' transaksi · Halaman '+d.halaman+' / '+d.total_halaman;
   prev.disabled=d.halaman<=1;next.disabled=d.halaman>=d.total_halaman;
  }catch(e){tbody.innerHTML='<tr><td colspan="5" class="text-center text-danger py-5">'+esc(e.message)+'</td></tr>';info.textContent='Gagal memuat data';}
 }
 cari.addEventListener('input',()=>{clearTimeout(debounce);debounce=setTimeout(()=>muat(1),350);});
 [dari,sampai].forEach(el=>el.addEventListener('change',()=>muat(1)));
 reset.addEventListener('click',()=>{cari.value='';dari.value='';sampai.value='';muat(1);});
 per.addEventListener('change',()=>muat(1));prev.addEventListener('click',()=>muat(Math.max(1,halaman-1)));next.addEventListener('click',()=>muat(Math.min(totalHalaman,halaman+1)));
 muat(1);
})();
</script>
</main>
</body></html>
