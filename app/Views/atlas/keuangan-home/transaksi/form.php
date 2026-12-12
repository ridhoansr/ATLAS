<?= $this->extend('atlas/layout') ?>
<?= $this->section('konten') ?>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= base_url('assets/css/transaksi-saku-baiman.css') ?>?v=20261212-1">
<?php $editing = !empty($transaksi); $jenisForm = $transaksi['jenis'] ?? $jenis; $sumberRincian = $rincian ?: [['nama_item'=>'','kategori_id'=>'','subkategori_id'=>'','jumlah'=>'']]; ?>
<div class="card-saku panel transaksi-saku transaksi-saku-form">
    <div class="panel-head"><div><h5 class="panel-title"><?= $editing ? 'Edit Transaksi' : 'Transaksi Baru' ?></h5><div class="panel-subtitle">Tambah beberapa item dalam satu transaksi. Tabungan dicatat melalui menu Tabungan.</div></div><a class="btn-soft" href="<?= site_url('home/keuangan/transaksi') ?>"><i class="bi bi-arrow-left"></i>Kembali</a></div>
    <form id="formTransaksiSaku" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $editing ? (int) $transaksi['id'] : '' ?>">
        <div class="row g-3 mb-3">
            <div class="col-md-3"><label class="form-label">Jenis</label><select class="form-select" name="type" id="txType" <?= $editing ? 'disabled' : '' ?>><option value="expense" <?= $jenisForm === 'pengeluaran' ? 'selected' : '' ?>>Pengeluaran</option><option value="income" <?= $jenisForm === 'pemasukan' ? 'selected' : '' ?>>Pemasukan</option></select><?php if ($editing): ?><input type="hidden" name="type" value="<?= $jenisForm === 'pemasukan' ? 'income' : 'expense' ?>"><?php endif ?></div>
            <div class="col-md-3"><label class="form-label">Tanggal</label><input class="form-control" type="date" name="transaction_date" value="<?= esc($transaksi['tanggal_transaksi'] ?? date('Y-m-d')) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Deskripsi</label><input class="form-control" name="description" value="<?= esc($transaksi['deskripsi'] ?? '') ?>" placeholder="Contoh: Gaji atau Belanja pasar"></div>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-2"><h6 class="panel-title">Rincian Item</h6><button type="button" id="addItem" class="btn-soft"><i class="bi bi-plus-lg"></i>Tambah Item</button></div>
        <div id="items">
        <?php foreach ($sumberRincian as $i => $item): ?>
            <div class="row g-2 align-items-end item-row mb-2">
                <div class="col-md-3"><label class="form-label">Nama Item</label><input class="form-control" name="items[<?= $i ?>][item_name]" value="<?= esc($item['nama_item'] ?? '') ?>" required placeholder="Nama item"></div>
                <div class="col-md-3"><label class="form-label">Kategori</label><select class="form-select category-select" name="items[<?= $i ?>][category_id]" required><option value="">Pilih kategori</option><?php foreach ($kategori as $k): ?><option value="<?= (int) $k['id'] ?>" <?= (int) ($item['kategori_id'] ?? 0) === (int) $k['id'] ? 'selected' : '' ?>><?= esc($k['nama']) ?></option><?php endforeach ?></select></div>
                <div class="col-md-3"><label class="form-label">Subkategori</label><select class="form-select sub-select" name="items[<?= $i ?>][subcategory_id]"><option value="">Pilih subkategori</option><?php foreach ($subkategori as $s): ?><option data-category="<?= (int) $s['kategori_id'] ?>" value="<?= (int) $s['id'] ?>" <?= (int) ($item['subkategori_id'] ?? 0) === (int) $s['id'] ? 'selected' : '' ?>><?= esc($s['nama']) ?></option><?php endforeach ?></select></div>
                <div class="col-md-2"><label class="form-label">Nominal (Rp)</label><input class="form-control amount-input" type="number" min="1" step="1" name="items[<?= $i ?>][amount]" value="<?= esc($item['jumlah'] ?? '') ?>" required placeholder="Nominal"></div>
                <div class="col-md-1"><button type="button" class="btn-danger-soft remove-item w-100"><i class="bi bi-x-lg"></i></button></div>
            </div>
        <?php endforeach ?>
        </div>
        <div class="d-flex justify-content-end mt-3"><div class="text-end"><div class="small-muted">Total transaksi</div><div class="fs-4 fw-bold text-primary" id="totalPreview">Rp 0</div></div></div>
        <div class="row g-3 mt-2"><div class="col-md-6"><label class="form-label">Bukti transaksi (opsional)</label><input class="form-control" type="file" name="receipt" accept=".pdf,.jpg,.jpeg,.png,.webp"><div class="small-muted mt-1">PDF/JPG/PNG/WebP, maksimal 4 MB.</div><?php if (!empty($transaksi['bukti_nama_asli'])): ?><div class="small-muted mt-1">Bukti saat ini: <?= esc($transaksi['bukti_nama_asli']) ?></div><?php endif ?></div><div class="col-md-6"><label class="form-label">Catatan (opsional)</label><textarea class="form-control" name="notes" rows="2"><?= esc($transaksi['catatan'] ?? '') ?></textarea></div></div>
        <button class="btn-saku mt-4" id="simpanTransaksi"><i class="bi bi-save"></i><?= $editing ? 'Simpan Perubahan' : 'Simpan Transaksi' ?></button>
    </form>
</div>
<script>
(() => {
    const form=document.getElementById('formTransaksiSaku'), items=document.getElementById('items');
    let nextIndex=<?= count($sumberRincian) ?>;
    const subData=<?= json_encode(array_map(static fn($s)=>['id'=>$s['id'],'cat'=>$s['kategori_id'],'name'=>$s['nama']],$subkategori), JSON_UNESCAPED_UNICODE) ?>;
    const categories=<?= json_encode(array_map(static fn($k)=>['id'=>$k['id'],'name'=>$k['nama']],$kategori), JSON_UNESCAPED_UNICODE) ?>;
    const escapeHtml=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
    function filterSubs(row){const select=row.querySelector('.sub-select'),cat=row.querySelector('.category-select').value,old=select.value;select.innerHTML='<option value="">Pilih subkategori</option>';subData.filter(x=>String(x.cat)===String(cat)).forEach(x=>{const o=document.createElement('option');o.value=x.id;o.textContent=x.name;if(String(x.id)===String(old))o.selected=true;select.appendChild(o);});}
    function totalCalc(){let n=0;form.querySelectorAll('.amount-input').forEach(x=>n+=Number(x.value||0));document.getElementById('totalPreview').textContent='Rp '+new Intl.NumberFormat('id-ID').format(n);}
    function bind(row){filterSubs(row);row.querySelector('.category-select').addEventListener('change',()=>filterSubs(row));row.querySelector('.amount-input').addEventListener('input',totalCalc);row.querySelector('.remove-item').addEventListener('click',()=>{if(items.querySelectorAll('.item-row').length>1){row.remove();totalCalc();}});}
    items.querySelectorAll('.item-row').forEach(bind);
    document.getElementById('addItem').addEventListener('click',()=>{const i=nextIndex++;const row=document.createElement('div');row.className='row g-2 align-items-end item-row mb-2';row.innerHTML='<div class="col-md-3"><label class="form-label">Nama Item</label><input class="form-control" name="items['+i+'][item_name]" required placeholder="Nama item"></div><div class="col-md-3"><label class="form-label">Kategori</label><select class="form-select category-select" name="items['+i+'][category_id]" required><option value="">Pilih kategori</option>'+categories.map(c=>'<option value="'+c.id+'">'+escapeHtml(c.name)+'</option>').join('')+'</select></div><div class="col-md-3"><label class="form-label">Subkategori</label><select class="form-select sub-select" name="items['+i+'][subcategory_id]"><option value="">Pilih subkategori</option></select></div><div class="col-md-2"><label class="form-label">Nominal (Rp)</label><input class="form-control amount-input" type="number" min="1" step="1" name="items['+i+'][amount]" required placeholder="Nominal"></div><div class="col-md-1"><button type="button" class="btn-danger-soft remove-item w-100"><i class="bi bi-x-lg"></i></button></div>';items.appendChild(row);bind(row);});
    form.addEventListener('submit',async e=>{e.preventDefault();const button=document.getElementById('simpanTransaksi');button.disabled=true;button.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...';try{const response=await fetch(<?= json_encode(site_url('home/keuangan/transaksi/simpan')) ?>,{method:'POST',body:new FormData(form),headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}});const result=await response.json();if(!response.ok||!result.berhasil)throw new Error(result.pesan||'Transaksi gagal disimpan.');await Swal.fire({icon:'success',title:'Berhasil',text:result.pesan,confirmButtonColor:'#143c68'});window.location.href=<?= json_encode(site_url('home/keuangan/transaksi')) ?>;}catch(error){Swal.fire({icon:'error',title:'Tidak berhasil',text:error.message,confirmButtonColor:'#143c68'});button.disabled=false;button.innerHTML='<i class="bi bi-save"></i><?= $editing ? 'Simpan Perubahan' : 'Simpan Transaksi' ?>';}});
    totalCalc();
})();
</script>
<?= $this->endSection() ?>