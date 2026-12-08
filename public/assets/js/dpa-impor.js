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
                const tombol = ['DIUNGGAH','EKSTRAKSI_GAGAL'].includes(status) ? '<button type="button" class="btn btn-sm btn-outline-primary" data-ekstrak="'+item.id+'"><i class="bi bi-file-earmark-text me-1"></i>Ekstrak</button>' : (status === 'HASIL_EKSTRAKSI' ? '<button type="button" class="btn btn-sm btn-outline-success" data-pratinjau="'+item.id+'"><i class="bi bi-eye me-1"></i>Pratinjau</button>' : '<span class="text-secondary small">—</span>');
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
        const tombol = event.target.closest('[data-pratinjau]');
        if (!tombol) return;
        tombol.disabled = true;
        try {
            const hasil = await request(root.dataset.urlPratinjau + '/' + tombol.dataset.pratinjau + '/pratinjau');
            const d = hasil.data;
            const baris = d.rekening.map(r => '<tr><td>'+aman(r.kode)+'</td><td>'+aman(r.uraian)+'</td><td class="text-end">'+aman(r.pagu_versi_sebelumnya || r.pagu_sebelum || r.pagu || '-')+'</td><td class="text-end">'+aman(r.pagu_sesudah || r.pagu || '-')+'</td><td class="text-end">'+aman(r.selisih || '-')+'</td><td>'+aman(r.status_perbandingan || 'PERLU DIPERIKSA')+'</td></tr>').join('');
            const html = '<div class="text-start small mb-2"><div><b>Nomor:</b> '+aman(d.nomor_dokumen || '-')+'</div><div><b>Tahun:</b> '+aman(d.tahun_anggaran || '-')+'</div><div><b>Kegiatan:</b> '+aman(d.kegiatan || '-')+'</div><div><b>Subkegiatan:</b> '+aman(d.subkegiatan || '-')+'</div></div><div class="table-responsive" style="max-height:55vh;overflow:auto"><table class="table table-sm table-bordered text-start"><thead><tr><th>Kode rekening</th><th>Uraian</th><th class="text-end">Sebelum / Pagu</th><th class="text-end">Sesudah</th><th class="text-end">Selisih</th><th>Status pencocokan</th></tr></thead><tbody>'+baris+'</tbody></table></div><p class="text-warning small mt-2 mb-0">Seluruh baris masih kandidat pembacaan. Periksa hierarki dan nominal sebelum penyimpanan.</p>';
            if (window.Swal) await Swal.fire({title:'Pratinjau hasil ekstraksi',html:html,width:'96vw',showConfirmButton:true,confirmButtonText:'Tutup'});
            else notifikasi('Pratinjau berhasil dimuat.', 'success');
        } catch (error) {
            notifikasi(error.message, 'error');
        } finally {
            tombol.disabled = false;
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
            const p = ringkas.perbandingan?.ringkasan || {};\n            const detail = '<p>Halaman: '+aman(ringkas.jumlah_halaman)+'</p><p>Kandidat rekening: '+aman(ringkas.jumlah_kandidat_rekening)+'</p><p>Nomor dokumen: '+aman(ringkas.nomor_dokumen || 'Belum terbaca')+'</p><p>Kegiatan: '+aman(ringkas.kegiatan_terbaca || 'Belum terbaca')+'</p><hr><p><b>Perbandingan otomatis</b></p><p>Tetap: '+aman(p.tetap || 0)+' | Berubah: '+aman(p.berubah || 0)+' | Baru: '+aman(p.baru || 0)+' | Tidak ditemukan: '+aman(p.tidak_ditemukan || 0)+'</p><p class="text-warning">Pencocokan awal berdasarkan kode rekening. Perubahan kode, pecah/gabung, dan hasil ambigu tetap perlu verifikasi. Belum disimpan sebagai struktur anggaran.</p>';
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
