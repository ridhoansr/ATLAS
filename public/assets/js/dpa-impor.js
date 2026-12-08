(function () {
    'use strict';
    const root = document.getElementById('halamanImporDpa');
    if (!root) return;
    const el = (id) => document.getElementById(id);
    const aman = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));

    async function request(url, options = {}) {
        const tokenName = document.querySelector('meta[name="csrf-name"]')?.content;
        const tokenHash = document.querySelector('meta[name="csrf-hash"]')?.content;
        const headers = {'X-Requested-With':'XMLHttpRequest', ...(options.headers || {})};
        if (options.body instanceof FormData && tokenName && tokenHash) options.body.append(tokenName, tokenHash);
        const response = await fetch(url, {credentials:'same-origin', ...options, headers});
        const data = await response.json();
        if (data.csrfHash && tokenName) document.querySelector('meta[name="csrf-hash"]')?.setAttribute('content', data.csrfHash);
        if (!response.ok || !data.berhasil) throw new Error(data.pesan || 'Permintaan gagal diproses.');
        return data;
    }

    function notifikasi(pesan, ikon = 'info') {
        if (window.Swal) Swal.fire({toast:true,position:'top-end',timer:3500,showConfirmButton:false,icon:ikon,title:pesan});
    }

    async function muatDaftar() {
        const tbody = el('isiDaftar');
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4"><span class="spinner-border spinner-border-sm me-2"></span>Memuat...</td></tr>';
        try {
            const hasil = await request(root.dataset.urlDaftar);
            tbody.innerHTML = hasil.data.length ? hasil.data.map(item => {
                const status = item.status_impor || 'DIUNGGAH';
                const warna = status === 'DIUNGGAH' ? 'text-bg-info' : (status === 'EKSTRAKSI_GAGAL' ? 'text-bg-danger' : (status === 'HASIL_EKSTRAKSI' ? 'text-bg-success' : 'text-bg-secondary'));
                const tombol = ['DIUNGGAH','EKSTRAKSI_GAGAL'].includes(status) ? '<button type="button" class="btn btn-sm btn-outline-primary" data-ekstrak="'+item.id+'"><i class="bi bi-file-earmark-text me-1"></i>Ekstrak</button>' : '<span class="text-secondary small">—</span>';
                return '<tr><td>'+aman(item.nama_file_asli)+'</td><td>'+aman(item.nomor_dpa)+'</td><td>'+aman(item.tahun_anggaran)+'</td><td>'+aman(item.metode_ekstraksi || '-')+'</td><td><span class="badge '+warna+'">'+aman(status)+'</span></td><td>'+aman(item.dibuat_pada)+'</td><td>'+tombol+'</td></tr>';
            }).join('') : '<tr><td colspan="7" class="text-center text-secondary py-4">Belum ada dokumen yang diunggah.</td></tr>';
        } catch (error) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center text-danger py-4">'+aman(error.message)+'</td></tr>';
        }
    }

    el('formUnggahDpa').addEventListener('submit', async function (event) {
        event.preventDefault();
        const form = event.currentTarget;
        const tombol = el('tombolUnggah');
        const file = form.querySelector('[name="dokumen"]').files[0];
        if (!file) { notifikasi('Pilih dokumen PDF terlebih dahulu.', 'warning'); return; }
        if (file.size > 20 * 1024 * 1024) { notifikasi('Ukuran PDF maksimal 20 MB.', 'warning'); return; }
        if (file.type !== 'application/pdf' && !file.name.toLowerCase().endsWith('.pdf')) { notifikasi('File harus berupa PDF.', 'warning'); return; }

        tombol.disabled = true;
        tombol.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Mengunggah...';
        try {
            const hasil = await request(root.dataset.urlUnggah, {method:'POST',body:new FormData(form)});
            notifikasi(hasil.pesan, 'success');
            form.querySelector('[name="dokumen"]').value = '';
            await muatDaftar();
        } catch (error) {
            notifikasi(error.message, 'error');
        } finally {
            tombol.disabled = false;
            tombol.innerHTML = '<i class="bi bi-cloud-arrow-up me-1"></i>Unggah dokumen';
        }
    });


    el('isiDaftar').addEventListener('click', async function(event) {
        const tombol = event.target.closest('[data-ekstrak]');
        if (!tombol) return;
        const id = tombol.dataset.ekstrak;
        tombol.disabled = true;
        tombol.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        try {
            const hasil = await request(root.dataset.urlEkstrak + '/' + id + '/ekstrak', {method:'POST', body:new FormData()});
            const ringkas = hasil.hasil;
            const detail = '<p>Halaman: '+aman(ringkas.jumlah_halaman)+'</p><p>Kandidat rekening: '+aman(ringkas.jumlah_kandidat_rekening)+'</p><p>Nomor dokumen: '+aman(ringkas.nomor_dokumen || 'Belum terbaca')+'</p><p>Kegiatan: '+aman(ringkas.kegiatan_terbaca || 'Belum terbaca')+'</p><p class="text-warning">Hasil masih perlu diperiksa dan belum disimpan sebagai struktur anggaran.</p>';
            if (window.Swal) await Swal.fire({title:'Ekstraksi selesai',html:detail,icon:'success'});
            else notifikasi(hasil.pesan, 'success');
            await muatDaftar();
        } catch (error) {
            notifikasi(error.message, 'error');
            tombol.disabled = false;
            tombol.innerHTML = '<i class="bi bi-file-earmark-text me-1"></i>Ekstrak';
        }
    });

    el('muatDaftar').addEventListener('click', muatDaftar);
    muatDaftar();
})();
