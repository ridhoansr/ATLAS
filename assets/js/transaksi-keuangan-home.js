document.addEventListener('DOMContentLoaded', () => {
    const cfg = window.ATLAS_TRANSAKSI_HOME;
    const tbody = document.getElementById('daftarTransaksi');
    const csrf = () => ({[cfg.csrfName]: cfg.csrfHash});
    const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
    const rupiah = value => 'Rp ' + new Intl.NumberFormat('id-ID',{maximumFractionDigits:0}).format(Number(value || 0));
    const tanggal = value => {const p=String(value||'').split('-');return p.length===3 ? p[2]+'/'+p[1]+'/'+p[0] : esc(value);};
    async function request(url, options={}) {
        const response = await fetch(url, { ...options, headers: {'X-Requested-With':'XMLHttpRequest','Accept':'application/json',...(options.headers||{})} });
        const result = await response.json();
        if (result.csrf_hash) cfg.csrfHash = result.csrf_hash;
        if (!response.ok || !result.berhasil) throw new Error(result.pesan || 'Permintaan tidak dapat diproses.');
        return result;
    }
    function gambar(rows) {
        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="8"><div class="empty-state"><i class="bi bi-receipt"></i>Belum ada transaksi.</div></td></tr>';
            return;
        }
        tbody.innerHTML = rows.map(row => {
            const kategori = (row.nama_kategori || '').split('|||').filter(Boolean);
            const subkategori = (row.nama_subkategori || '').split('|||').filter(Boolean);
            const jenis = row.jenis === 'pemasukan';
            const aksi = row.sumber === 'manual'
                ? '<a class="btn-soft" href="'+cfg.detailUrl+'/'+row.id+'" title="Detail"><i class="bi bi-eye"></i></a> <a class="btn-soft" href="'+cfg.dataUrl.replace(/\\/data$/, '')+'/'+row.id+'/edit" title="Edit"><i class="bi bi-pencil"></i></a> <button type="button" class="btn-danger-soft" data-hapus="'+row.id+'" title="Hapus"><i class="bi bi-trash"></i></button>'
                : '<a class="btn-soft" href="'+cfg.detailUrl+'/'+row.id+'" title="Detail"><i class="bi bi-eye"></i></a>';
            return '<tr><td class="text-nowrap">'+tanggal(row.tanggal_transaksi)+'</td>'
                +'<td><span class="badge-soft '+(jenis?'badge-income':'badge-expense')+'">'+(jenis?'Pemasukan':'Pengeluaran')+'</span></td>'
                +'<td><strong>'+esc(row.deskripsi)+'</strong>'+(row.sumber!=='manual'?'<div class="small-muted">'+(jenis?'Pemasukan tetap':'Pengeluaran tetap')+'</div>':'')+'</td>'
                +'<td class="transaction-taxonomy-cell">'+(kategori.length?kategori.map(x=>'<span class="transaction-taxonomy-chip">'+esc(x)+'</span>').join(''):'<span class="small-muted">—</span>')+'</td>'
                +'<td class="transaction-taxonomy-cell">'+(subkategori.length?subkategori.map(x=>'<span class="transaction-taxonomy-chip transaction-subcategory-chip">'+esc(x)+'</span>').join(''):'<span class="small-muted">—</span>')+'</td>'
                +'<td class="text-nowrap">'+Number(row.jumlah_item||0)+' item</td><td class="text-end fw-bold text-nowrap">'+rupiah(row.total_jumlah)+'</td><td class="text-end"><div class="d-inline-flex gap-1">'+aksi+'</div></td></tr>';
        }).join('');
    }
    async function muat() {
        tbody.innerHTML='<tr><td colspan="8"><div class="empty-state"><span class="spinner-border spinner-border-sm"></span>Memuat transaksi...</div></td></tr>';
        try {
            const periode=document.getElementById('periodeTransaksi').value;
            const result=await request(cfg.dataUrl+(periode?'?periode='+encodeURIComponent(periode):''));
            gambar(result.data||[]);
        } catch(error) {
            tbody.innerHTML='<tr><td colspan="8"><div class="empty-state text-danger">'+esc(error.message)+'</div></td></tr>';
        }
    }
    document.getElementById('filterTransaksi').addEventListener('submit', event=>{event.preventDefault();muat();});
    tbody.addEventListener('click', async event=>{
        const button=event.target.closest('[data-hapus]');
        if(!button)return;
        const konfirmasi=await Swal.fire({icon:'warning',title:'Hapus transaksi?',text:'Hapus transaksi ini secara permanen? Saldo, laporan, dan anggaran akan dihitung ulang.',showCancelButton:true,confirmButtonText:'Ya, hapus',cancelButtonText:'Batal',confirmButtonColor:'#b95144',reverseButtons:true});
        if(!konfirmasi.isConfirmed)return;
        button.disabled=true;
        try {
            await request(cfg.hapusUrl+'/'+button.dataset.hapus,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams(csrf())});
            await muat();
            await Swal.fire({icon:'success',title:'Berhasil',text:'Transaksi berhasil dihapus.',confirmButtonColor:'#143c68'});
        } catch(error) {
            button.disabled=false;
            Swal.fire({icon:'error',title:'Tidak berhasil',text:error.message,confirmButtonColor:'#143c68'});
        }
    });
    muat();
});