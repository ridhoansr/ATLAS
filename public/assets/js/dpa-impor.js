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
                const warna = status === 'DIUNGGAH' ? 'text-bg-info' : (status === 'EKSTRAKSI_GAGAL' || status === 'DITOLAK' ? 'text-bg-danger' : (status === 'HASIL_EKSTRAKSI' ? 'text-bg-success' : (status === 'MENUNGGU_PEMERIKSAAN' ? 'text-bg-warning' : (status === 'DISETUJUI' ? 'text-bg-primary' : 'text-bg-secondary'))));
                const tombol = ['DIUNGGAH','EKSTRAKSI_GAGAL'].includes(status) ? '<button type="button" class="btn btn-sm btn-outline-primary" data-ekstrak="'+item.id+'"><i class="bi bi-file-earmark-text me-1"></i>Ekstrak</button>' : (status === 'HASIL_EKSTRAKSI' ? '<div class="d-flex flex-column gap-1"><button type="button" class="btn btn-sm btn-outline-success" data-pratinjau="'+item.id+'"><i class="bi bi-pencil-square me-1"></i>Periksa & Koreksi</button><button type="button" class="btn btn-sm btn-primary" data-simpan-draft="'+item.id+'"><i class="bi bi-check2-circle me-1"></i>Validasi & Simpan DRAFT</button></div>' : (status === 'MENUNGGU_PEMERIKSAAN' ? '<button type="button" class="btn btn-sm btn-outline-primary" data-pemeriksaan="'+item.id+'"><i class="bi bi-clipboard-check me-1"></i>Periksa DPA DRAFT</button>' : '<span class="text-secondary small">—</span>'));
                return '<tr><td>'+aman(item.nama_file_asli)+'</td><td>'+aman(item.nomor_dokumen || item.nomor_dpa)+'</td><td>'+aman(item.tahun_anggaran)+'</td><td>'+aman(item.metode_ekstraksi || '-')+'</td><td><span class="badge '+warna+'">'+aman(status)+'</span></td><td>'+aman(item.dibuat_pada)+'</td><td>'+tombol+'</td></tr>';
            }).join('') : '<tr><td colspan="7" class="text-center text-secondary py-4">Belum ada dokumen yang diunggah.</td></tr>';
        } catch (error) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center text-danger py-4">'+aman(error.message)+'</td></tr>';
        }
    }

    const formUnggah = el('formUnggahDpa');
    const jenisDokumen = el('jenisDokumenDpa');
    const wadahDpaInduk = el('wadahDpaInduk');
    const dpaInduk = el('dpaInduk');
    const nomorDokumen = el('nomorDokumenDpa');
    const labelNomorDokumen = el('labelNomorDokumen');
    const tahunAnggaran = el('tahunAnggaranDpa');
    const keteranganTahun = el('keteranganTahunDpa');

    async function muatDpaMurni() {
        if (!dpaInduk) return;
        dpaInduk.innerHTML = '<option value="">Memuat daftar DPA Murni...</option>';
        try {
            const hasil = await request(root.dataset.urlDpaMurni);
            dpaInduk.innerHTML = '<option value="">Pilih DPA Murni</option>' + hasil.data.map(item =>
                '<option value="'+aman(item.id)+'" data-tahun="'+aman(item.tahun_anggaran)+'">'+
                aman(item.nomor_dpa)+' — TA '+aman(item.tahun_anggaran)+
                ' (Versi Murni #'+aman(item.nomor_versi)+')</option>'
            ).join('');
            if (!hasil.data.length) dpaInduk.innerHTML = '<option value="">Belum ada DPA Murni yang dapat dipilih</option>';
        } catch (error) {
            dpaInduk.innerHTML = '<option value="">Gagal memuat DPA Murni</option>';
            notifikasi(error.message, 'error');
        }
    }

    function aturFormJenisDokumen() {
        if (!jenisDokumen) return;
        const jenis = jenisDokumen.value;
        const lanjutan = jenis !== 'MURNI';
        wadahDpaInduk?.classList.toggle('d-none', !lanjutan);
        if (dpaInduk) {
            dpaInduk.disabled = !lanjutan;
            dpaInduk.required = lanjutan;
        }
        if (nomorDokumen) {
            nomorDokumen.value = '';
            nomorDokumen.placeholder = lanjutan ? 'Masukkan nomor dokumen sesuai PDF' : 'Masukkan nomor DPA Murni';
        }
        if (labelNomorDokumen) {
            labelNomorDokumen.innerHTML = (jenis === 'PERGESERAN' ? 'Nomor DPA Pergeseran' : (jenis === 'PERUBAHAN' ? 'Nomor DPPA / DPA Perubahan' : 'Nomor DPA Murni')) + ' <span class="text-danger">*</span>';
        }
        if (tahunAnggaran) {
            tahunAnggaran.readOnly = lanjutan;
            tahunAnggaran.classList.toggle('bg-body-secondary', lanjutan);
            if (!lanjutan) tahunAnggaran.value = String(new Date().getFullYear());
            else tahunAnggaran.value = '';
        }
        keteranganTahun?.classList.toggle('d-none', !lanjutan);
        if (lanjutan) muatDpaMurni();
    }

    jenisDokumen?.addEventListener('change', aturFormJenisDokumen);
    dpaInduk?.addEventListener('change', function () {
        const opsi = dpaInduk.selectedOptions[0];
        if (tahunAnggaran) tahunAnggaran.value = opsi?.dataset.tahun || '';
    });
    aturFormJenisDokumen();
    if (formUnggah) formUnggah.addEventListener('submit', async function (event) {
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
            const kegiatan = d.kegiatan || {};
            const subkegiatan = d.subkegiatan || [];
            const baris = d.rekening.map((r, i) => {
                const sebelum = r.pagu_sebelum || '';
                const sesudah = r.pagu_sesudah || r.pagu || '';
                const selisih = r.selisih || '';
                return '<tr>' +
                    '<td><input class="form-control form-control-sm" data-index="'+i+'" data-field="kode" value="'+aman(r.kode)+'" style="min-width:150px"></td>' +
                    '<td><input class="form-control form-control-sm" data-index="'+i+'" data-field="uraian" value="'+aman(r.uraian)+'" style="min-width:260px"></td>' +
                    '<td><input class="form-control form-control-sm text-end" data-index="'+i+'" data-field="pagu_sebelum" value="'+aman(sebelum)+'" style="min-width:120px"></td>' +
                    '<td><input class="form-control form-control-sm text-end" data-index="'+i+'" data-field="pagu_sesudah" value="'+aman(sesudah)+'" style="min-width:120px"></td>' +
                    '<td><input class="form-control form-control-sm text-end" data-index="'+i+'" data-field="selisih" value="'+aman(selisih)+'" style="min-width:110px"></td>' +
                    '<td>'+aman(r.status_perbandingan || 'PERLU DIPERIKSA')+'</td></tr>';
            }).join('');
            const subHtml = subkegiatan.map((s, i) =>
                '<div class="row g-2 mb-2"><div class="col-md-3"><label class="form-label small">Kode subkegiatan</label><input class="form-control form-control-sm" data-sub-index="'+i+'" data-sub-field="kode" value="'+aman(s.kode)+'"></div>' +
                '<div class="col-md-9"><label class="form-label small">Uraian subkegiatan</label><input class="form-control form-control-sm" data-sub-index="'+i+'" data-sub-field="uraian" value="'+aman(s.uraian)+'"></div></div>'
            ).join('');
            const html = '<div class="text-start small mb-3"><div><b>Nomor dokumen:</b> '+aman(d.nomor_dokumen || '-')+'</div><div><b>Tahun:</b> '+aman(d.tahun_anggaran || '-')+'</div></div>' +
                '<div class="border rounded p-2 mb-3 text-start"><strong>Metadata kegiatan</strong><div class="row g-2 mt-1">' +
                '<div class="col-md-3"><label class="form-label small">Kode kegiatan</label><input id="koreksiKodeKegiatan" class="form-control form-control-sm" value="'+aman(kegiatan.kode || '')+'"></div>' +
                '<div class="col-md-7"><label class="form-label small">Uraian kegiatan</label><input id="koreksiUraianKegiatan" class="form-control form-control-sm" value="'+aman(kegiatan.uraian || '')+'"></div>' +
                '<div class="col-md-2"><label class="form-label small">Pagu kegiatan</label><input id="koreksiPaguKegiatan" class="form-control form-control-sm" value="'+aman(kegiatan.pagu || '')+'"></div></div>' +
                '<div class="mt-3"><strong>Subkegiatan</strong>'+subHtml+'</div></div>' +
                '<div class="table-responsive text-start" style="max-height:55vh;overflow:auto"><table class="table table-sm table-bordered align-middle"><thead><tr><th>Kode rekening</th><th>Uraian rekening</th><th>Pagu sebelum</th><th>Pagu sesudah / pagu</th><th>Selisih</th><th>Status awal</th></tr></thead><tbody>'+baris+'</tbody></table></div>' +
                '<p class="text-warning small mt-2 mb-0">Koreksi disimpan sebagai data staging hasil ekstraksi. Belum membuat versi DPA dan belum mengubah pagu aktif. Pastikan nominal menggunakan format Indonesia, misalnya 1.234.567,00.</p>';
            if (window.Swal) {
                const hasilKoreksi = await Swal.fire({
                    title: 'Periksa dan koreksi hasil ekstraksi',
                    html: html,
                    width: '98vw',
                    showCancelButton: true,
                    confirmButtonText: 'Simpan koreksi',
                    cancelButtonText: 'Tutup',
                    focusConfirm: false,
                    preConfirm: () => {
                        const kandidat = d.rekening.map((r, i) => {
                            const nilai = field => document.querySelector('[data-index="'+i+'"][data-field="'+field+'"]')?.value?.trim() || '';
                            const sesudah = nilai('pagu_sesudah');
                            return {...r,
                                kode: nilai('kode'),
                                uraian: nilai('uraian'),
                                pagu_sebelum: nilai('pagu_sebelum') || null,
                                pagu_sesudah: sesudah || null,
                                pagu: sesudah || null,
                                selisih: nilai('selisih') || null
                            };
                        });
                        const sub = subkegiatan.map((s, i) => ({
                            ...s,
                            kode: document.querySelector('[data-sub-index="'+i+'"][data-sub-field="kode"]')?.value?.trim() || '',
                            uraian: document.querySelector('[data-sub-index="'+i+'"][data-sub-field="uraian"]')?.value?.trim() || ''
                        }));
                        return {
                            kandidat_rekening: kandidat,
                            kegiatan: {
                                ...kegiatan,
                                kode: document.getElementById('koreksiKodeKegiatan')?.value?.trim() || '',
                                uraian: document.getElementById('koreksiUraianKegiatan')?.value?.trim() || '',
                                pagu: document.getElementById('koreksiPaguKegiatan')?.value?.trim() || null
                            },
                            subkegiatan: sub
                        };
                    }
                });
                if (hasilKoreksi.isConfirmed) {
                    const form = new FormData();
                    form.append('hasil_koreksi', JSON.stringify(hasilKoreksi.value));
                    await request(root.dataset.urlKoreksi + '/' + tombol.dataset.pratinjau + '/koreksi', {method:'POST', body:form});
                    notifikasi('Koreksi hasil ekstraksi berhasil disimpan.','success');
                }
            } else {
                notifikasi('Fitur koreksi memerlukan komponen dialog ATLAS.','warning');
            }
        } catch (error) {
            notifikasi(error.message, 'error');
        } finally {
            tombol.disabled = false;
        }
    });

    el('isiDaftar').addEventListener('click', async function(event) {
        const tombol = event.target.closest('[data-simpan-draft]');
        if (!tombol) return;
        const id = tombol.dataset.simpanDraft;
        const konfirmasi = await Swal.fire({
            title: 'Simpan sebagai DPA DRAFT?',
            text: 'ATLAS akan membentuk hierarki rekening dan memeriksa total pagu. DPA belum menjadi pagu aktif.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, validasi dan simpan',
            cancelButtonText: 'Batal'
        });
        if (!konfirmasi.isConfirmed) return;
        tombol.disabled = true;
        tombol.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Memvalidasi...';
        try {
            const hasil = await request(root.dataset.urlDraft + '/' + id + '/draft', {method:'POST', body:new FormData()});
            await Swal.fire({
                title: 'DPA berhasil disimpan sebagai DRAFT',
                html: '<p>Nomor versi: <b>'+aman(hasil.data.nomor_versi)+'</b></p><p>Subkegiatan: <b>'+aman(hasil.data.jumlah_subkegiatan)+'</b></p><p>Rekening: <b>'+aman(hasil.data.jumlah_rekening)+'</b></p><p class="text-warning mb-0">Belum aktif dan masih menunggu pemeriksaan/persetujuan.</p>',
                icon: 'success'
            });
            await muatDaftar();
        } catch (error) {
            notifikasi(error.message, 'error');
            tombol.disabled = false;
            tombol.innerHTML = '<i class="bi bi-check2-circle me-1"></i>Validasi & Simpan DRAFT';
        }
    });

    el('isiDaftar').addEventListener('click', async function(event) {
        const tombol = event.target.closest('[data-pemeriksaan]');
        if (!tombol) return;
        tombol.disabled = true;
        try {
            const id = tombol.dataset.pemeriksaan;
            const hasil = await request(root.dataset.urlPemeriksaan + '/' + id + '/pemeriksaan');
            const d = hasil.data;
            const im = d.impor || {};
            const kegiatan = d.kegiatan || {};
            const subMap = {};
            (d.subkegiatan || []).forEach(s => { subMap[s.kode_subkegiatan] = s.uraian_subkegiatan; });
            const baris = (d.rekening || []).map(r => '<tr><td>'+aman(r.kode_subkegiatan)+'</td><td>'+aman(r.kode_rekening)+'</td><td>'+aman(r.uraian_rekening)+'</td><td class="text-end">'+aman(Number(r.jumlah_anggaran).toLocaleString('id-ID',{minimumFractionDigits:2,maximumFractionDigits:2}))+'</td></tr>').join('');
            const html = '<div class="text-start small mb-3"><div><b>Dokumen:</b> '+aman(im.nama_file_asli)+'</div><div><b>Nomor dokumen:</b> '+aman(im.nomor_dokumen || im.nomor_dpa)+'</div><div><b>Nomor DPA Murni induk:</b> '+aman(im.nomor_dpa)+'</div><div><b>Tahun:</b> '+aman(im.tahun_anggaran)+'</div><div><b>Versi:</b> '+aman(im.jenis_versi)+' #'+aman(im.nomor_versi)+'</div><div><b>Kegiatan:</b> '+aman(kegiatan.kode_kegiatan)+' - '+aman(kegiatan.uraian_kegiatan)+'</div><div><b>Pagu kegiatan:</b> Rp '+aman(Number(kegiatan.pagu_kegiatan).toLocaleString('id-ID',{minimumFractionDigits:2,maximumFractionDigits:2}))+'</div><div><b>Jumlah rekening:</b> '+aman(d.jumlah_rekening)+'</div></div><div class="table-responsive text-start" style="max-height:48vh;overflow:auto"><table class="table table-sm table-bordered"><thead><tr><th>Subkegiatan</th><th>Kode rekening</th><th>Uraian rekening</th><th>Pagu</th></tr></thead><tbody>'+baris+'</tbody></table></div><label class="form-label mt-3">Catatan pemeriksaan / alasan penolakan</label><textarea id="catatanPemeriksaanDpa" class="form-control" rows="3" placeholder="Wajib diisi jika DPA ditolak"></textarea>';
            const keputusan = await Swal.fire({
                title:'Pemeriksaan DPA DRAFT',
                html:html,
                width:'95vw',
                showCancelButton:true,
                showDenyButton:true,
                confirmButtonText:'Setujui DPA',
                denyButtonText:'Tolak DPA',
                cancelButtonText:'Tutup',
                confirmButtonColor:'#198754',
                denyButtonColor:'#dc3545',
                preConfirm:()=>({keputusan:'DISETUJUI',catatan:document.getElementById('catatanPemeriksaanDpa')?.value?.trim()||''}),
                preDeny:()=> {
                    const catatan=document.getElementById('catatanPemeriksaanDpa')?.value?.trim()||'';
                    if(!catatan){Swal.showValidationMessage('Alasan penolakan wajib diisi.');return false;}
                    return {keputusan:'DITOLAK',catatan};
                }
            });
            if (keputusan.isConfirmed || keputusan.isDenied) {
                const form = new FormData();
                form.append('keputusan', keputusan.isConfirmed ? 'DISETUJUI' : 'DITOLAK');
                form.append('catatan', keputusan.value?.catatan || '');
                const simpan = await request(root.dataset.urlPutusan + '/' + id + '/putusan',{method:'POST',body:form});
                await Swal.fire({title:'Keputusan tersimpan',text:simpan.pesan,icon:'success'});
                await muatDaftar();
            }
        } catch (error) {
            notifikasi(error.message,'error');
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
            const p = ringkas.perbandingan?.ringkasan || {};
            const detail = '<p>Halaman: '+aman(ringkas.jumlah_halaman)+'</p><p>Kandidat rekening: '+aman(ringkas.jumlah_kandidat_rekening)+'</p><p>Nomor dokumen: '+aman(ringkas.nomor_dokumen || 'Belum terbaca')+'</p><p>Kegiatan: '+aman(ringkas.kegiatan_terbaca || 'Belum terbaca')+'</p><hr><p><b>Perbandingan otomatis</b></p><p>Tetap: '+aman(p.tetap || 0)+' | Berubah: '+aman(p.berubah || 0)+' | Baru: '+aman(p.baru || 0)+' | Tidak ditemukan: '+aman(p.tidak_ditemukan || 0)+'</p><p class="text-warning">Pencocokan awal berdasarkan kode rekening. Perubahan kode, pecah/gabung, dan hasil ambigu tetap perlu verifikasi. Belum disimpan sebagai struktur anggaran.</p>';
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
