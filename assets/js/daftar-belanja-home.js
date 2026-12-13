(function () {
    'use strict';
    const cfg = window.ATLAS_DAFTAR_BELANJA;
    if (!cfg) return;

    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
    const app = $('#belanjaApp');
    const daftarBelum = $('#belanjaDaftarBelum');
    const daftarSudah = $('#belanjaDaftarSudah');
    const statusEl = $('#belanjaStatus');
    const tombolKunci = $('#belanjaTombolKunci');
    const modalEl = $('#modalProdukBelanja');
    let modal = null;
    function instanceModal() {
        if (!modal && window.bootstrap && modalEl) modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
        return modal;
    }
    const form = $('#formProdukBelanja');
    const nonaktifBtn = $('#produkNonaktifkan');
    let terbuka = !!cfg.terbuka;
    const timerSimpan = new WeakMap();

    const rupiah = nilai => new Intl.NumberFormat('id-ID', {style:'currency',currency:'IDR',maximumFractionDigits:0}).format(Number(nilai)||0);
    const angka = nilai => new Intl.NumberFormat('id-ID', {maximumFractionDigits:0}).format(Number(nilai)||0);

    function pesan(teks, gagal = false) {
        statusEl.textContent = teks;
        statusEl.classList.toggle('gagal', gagal);
        statusEl.classList.toggle('berhasil', !gagal);
    }
    function tokenCSRF() {
        return {nama: $('meta[name="csrf-name"]')?.content || 'csrf_test_name', hash: $('meta[name="csrf-hash"]')?.content || ''};
    }
    async function kirim(url, data = {}) {
        const token = tokenCSRF();
        const body = new URLSearchParams();
        Object.entries(data).forEach(([k,v]) => {
            if (Array.isArray(v)) v.forEach(x => body.append(k+'[]',x));
            else body.append(k,v ?? '');
        });
        if (token.hash) body.append(token.nama,token.hash);
        const response = await fetch(url,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8','X-Requested-With':'XMLHttpRequest'},body,credentials:'same-origin'});
        const hasil = await response.json().catch(() => ({}));
        if (hasil.csrf_hash && $('meta[name="csrf-hash"]')) $('meta[name="csrf-hash"]').content = hasil.csrf_hash;
        if (!response.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Permintaan gagal diproses.');
        return hasil;
    }

    function perbaruiKosong() {
        $('#belanjaKosongBelum').classList.toggle('d-none',$$('.belanja-item',daftarBelum).length>0);
        $('#belanjaKosongSudah').classList.toggle('d-none',$$('.belanja-item',daftarSudah).length>0);
    }
    function hitungRingkasan() {
        const semua = $$('.belanja-item');
        const belum = $$('.belanja-item',daftarBelum).length;
        const sudah = $$('.belanja-item',daftarSudah).length;
        const total = semua.reduce((sum,card) => sum + (Number($('.belanja-input-jumlah',card)?.value||0) * Number($('.belanja-input-harga',card)?.value||0)),0);
        const persen = semua.length ? Math.round(sudah/semua.length*100) : 0;
        $('#belanjaPersen').textContent = persen+'%';
        $('#belanjaHitung').textContent = sudah+'/'+semua.length;
        $('#belanjaLingkaran').style.setProperty('--persen',persen+'%');
        $('#belanjaSudahRingkas').textContent = sudah+' produk sudah dibeli';
        $('#belanjaBelumRingkas').textContent = belum+' produk belum dibeli · '+persen+'% selesai';
        $('#belanjaJumlahBelum').textContent = belum;
        $('#belanjaJumlahSudah').textContent = sudah;
        $('#belanjaProgressBar').style.width = persen+'%';
        $('#belanjaTotalBawah').textContent = rupiah(total);
        perbaruiKosong();
    }
    function hitungItem(card) {
        const jumlah = Number($('.belanja-input-jumlah',card)?.value||0);
        const harga = Number($('.belanja-input-harga',card)?.value||0);
        $('.belanja-subtotal',card).textContent = 'Total: '+rupiah(jumlah*harga);
    }
    function aturMode() {
        app.classList.toggle('belanja-mode-edit',terbuka);
        tombolKunci.classList.toggle('locked',!terbuka);
        tombolKunci.classList.toggle('unlocked',terbuka);
        tombolKunci.innerHTML = terbuka
            ? '<span class="belanja-lock-icon"><i class="bi bi-unlock-fill"></i></span><span><strong>Mode Edit Aktif</strong><small>Simpan perubahan lalu kunci</small></span><i class="bi bi-chevron-right ms-auto"></i>'
            : '<span class="belanja-lock-icon"><i class="bi bi-lock-fill"></i></span><span><strong>Terkunci</strong><small>Buka mode pengeditan</small></span><i class="bi bi-chevron-right ms-auto"></i>';
        $$('.belanja-input-jumlah,.belanja-input-harga,.belanja-kurang,.belanja-tambah,.belanja-edit-produk').forEach(el => {el.disabled=!terbuka;});
        $$('.belanja-harga-label').forEach(el => {el.hidden=terbuka;});
        $$('.belanja-input-harga').forEach(el => {el.hidden=!terbuka;});
        $$('.belanja-aksi-edit').forEach(el => el.classList.toggle('d-none',!terbuka));
        if (daftarBelum._sortable) daftarBelum._sortable.option('disabled',!terbuka);
        if (daftarSudah._sortable) daftarSudah._sortable.option('disabled',!terbuka);
    }
    async function simpanItem(card) {
        if (!terbuka) return;
        clearTimeout(timerSimpan.get(card));
        pesan('Menyimpan perubahan…');
        timerSimpan.set(card,setTimeout(async()=>{
            const jumlah=String(Math.max(0,Math.round(Number($('.belanja-input-jumlah',card).value)||0)));
            const harga=$('.belanja-input-harga',card).value;
            try {
                const jumlahBulat = String(Math.max(0, Math.round(Number(jumlah) || 0)));
                $('.belanja-input-jumlah',card).value = jumlahBulat;
                await kirim(cfg.itemUrl+'/'+card.dataset.id,{kuantitas:jumlahBulat,harga_estimasi:harga});
                $('.belanja-harga-label',card).textContent='Harga satuan: '+rupiah(harga);
                hitungItem(card);hitungRingkasan();pesan('Perubahan tersimpan otomatis.');
            } catch(e) {pesan(e.message,true);}
        },350));
    }
    async function ubahStatus(tombol) {
        const card=tombol.closest('.belanja-item');
        tombol.disabled=true;
        try {
            const hasil=await kirim(cfg.statusUrl+'/'+tombol.dataset.id);
            const target=hasil.sudah_dibeli?daftarSudah:daftarBelum;
            card.classList.toggle('is-purchased',hasil.sudah_dibeli);
            $('.belanja-centang',card).innerHTML=hasil.sudah_dibeli?'<i class="bi bi-check-lg"></i>':'';
            $('.belanja-centang',card).setAttribute('aria-label',hasil.sudah_dibeli?'Sudah dibeli':'Belum dibeli');
            const dibeli=$('.belanja-item-dibeli',card);
            if (dibeli) {dibeli.hidden=!hasil.sudah_dibeli;dibeli.textContent='Dibeli: '+angka($('.belanja-input-jumlah',card).value)+' '+card.dataset.unit;}
            tombol.innerHTML=hasil.sudah_dibeli?'<i class="bi bi-check-circle-fill me-1"></i>Sudah Dibeli':'<i class="bi bi-check2 me-1"></i>Tandai Dibeli';
            target.insertBefore(card,target.querySelector('.belanja-kosong'));
            hitungRingkasan();pesan(hasil.pesan);
        } catch(e) {pesan(e.message,true);}
        finally {tombol.disabled=false;}
    }
    function bukaFormProduk(produk=null) {
        form.reset();
        $('#produkId').value=produk?.id||'';
        $('#produkNama').value=produk?.nama||'';
        $('#produkJumlah').value=produk ? Math.max(0, Math.round(Number(produk.kuantitas_default)||0)) : '';
        $('#produkSatuan').value=produk?.satuan||'';
        $('#produkHarga').value=produk?.harga_default??'';
        $('#produkModalJudul').textContent=produk?'Edit Master Produk':'Tambah Produk';
        nonaktifBtn.classList.toggle('d-none',!produk);
        if (produk) nonaktifBtn.dataset.id=produk.id;
        const instance = instanceModal();
        if (instance) instance.show();
        else pesan('Komponen formulir belum siap. Muat ulang halaman dan coba kembali.', true);
    }
    async function nonaktifkanProduk() {
        const id=nonaktifBtn.dataset.id;
        if (!id) return;
        if (!window.Swal) {pesan('Dialog konfirmasi tidak tersedia. Produk tidak dinonaktifkan.',true);return;}
        const konfirmasi=await Swal.fire({icon:'warning',title:'Nonaktifkan produk?',text:'Produk dihapus dari daftar periode ini, tetapi riwayat periode sebelumnya tetap disimpan.',showCancelButton:true,confirmButtonText:'Ya, nonaktifkan',cancelButtonText:'Batal',reverseButtons:true});
        if (!konfirmasi.isConfirmed) return;
        nonaktifBtn.disabled=true;
        try {
            await kirim(cfg.hapusProdukUrl+'/'+id,{periode:cfg.periode});
            const instance = instanceModal();
            if (instance) instance.hide();
            pesan('Produk berhasil dinonaktifkan.');window.location.reload();
        } catch(e) {pesan(e.message,true);}
        finally {nonaktifBtn.disabled=false;}
    }
    tombolKunci.addEventListener('click',async()=>{
        tombolKunci.disabled=true;
        try {
            if (terbuka) {await kirim(cfg.kunciUrl);terbuka=false;aturMode();pesan('Daftar belanja dikunci.');}
            else {await kirim(cfg.bukaUrl);terbuka=true;aturMode();pesan('Mode pengeditan dibuka.');}
        } catch(e) {pesan(e.message,true);}
        finally {tombolKunci.disabled=false;}
    });
    document.addEventListener('click',e=>{
        const status=e.target.closest('.belanja-tombol-status');
        if (status) {ubahStatus(status);return;}
        const kurang=e.target.closest('.belanja-kurang'),tambah=e.target.closest('.belanja-tambah');
        if (kurang||tambah) {
            const card=e.target.closest('.belanja-item'),input=$('.belanja-input-jumlah',card);
            input.value=Math.max(0,parseInt(input.value,10)||0)+(tambah?1:-1);
            hitungItem(card);simpanItem(card);return;
        }
        const edit=e.target.closest('.belanja-edit-produk');
        if (edit) {
            const produk=cfg.produk.find(p=>Number(p.id)===Number(edit.dataset.produkId));
            if (produk) bukaFormProduk(produk);
        }
    });
    document.addEventListener('change',e=>{
        if(e.target.matches('.belanja-input-jumlah,.belanja-input-harga')) {
            const card=e.target.closest('.belanja-item');hitungItem(card);simpanItem(card);
        }
    });
    $('#belanjaPeriode').addEventListener('change',e=>{
        if(e.target.value) window.location.href=window.location.pathname+'?periode='+encodeURIComponent(e.target.value);
    });
    $('#belanjaRiwayat').addEventListener('click',()=>{$('#belanjaPeriode').focus();$('#belanjaPeriode').click();});
    $('#belanjaTambahProduk').addEventListener('click',()=>bukaFormProduk());
    nonaktifBtn.addEventListener('click',nonaktifkanProduk);
    form.addEventListener('submit',async e=>{
        e.preventDefault();
        const submit=form.querySelector('[type=submit]');submit.disabled=true;
        const data=Object.fromEntries(new FormData(form).entries());data.periode=cfg.periode;
        try {await kirim(cfg.produkUrl,data);const instance=instanceModal();if(instance)instance.hide();window.location.reload();}
        catch(err){pesan(err.message,true);}
        finally {submit.disabled=false;}
    });
    function aktifkanUrutan(list) {
        if(!window.Sortable)return;
        list._sortable=new Sortable(list,{animation:160,handle:'.belanja-handle',draggable:'.belanja-item',filter:'.belanja-kosong',disabled:!terbuka,onEnd:async()=>{
            const ids=[...$$('.belanja-item',daftarBelum),...$$('.belanja-item',daftarSudah)].map(x=>x.dataset.id);
            try {await kirim(cfg.urutkanUrl,{ids,periode:cfg.periode});pesan('Urutan produk tersimpan.');}
            catch(err){pesan(err.message,true);}
        }});
    }
    aturMode();
    aktifkanUrutan(daftarBelum);aktifkanUrutan(daftarSudah);
    $$('.belanja-item').forEach(hitungItem);
    hitungRingkasan();
})();