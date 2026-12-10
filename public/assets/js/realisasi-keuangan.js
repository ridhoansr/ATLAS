(function () {
    'use strict';
    const root = document.getElementById('halamanRealisasi');
    if (!root) return;
    const el = (id) => document.getElementById(id);
    const uang = (n) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(n || 0));
    const angka = (v) => Number(String(v ?? '').replace(/[^0-9,.-]/g, '').replace(/\./g, '').replace(',', '.')) || 0;
    const aman = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
    let rekeningAktif = 0;
    let dpaAktif = 0;
    let rekeningUntukPencarian = [];
    let daftarDpaBerjalan = [];
    let daftarDpaBelumTutup = [];

    async function request(url, options = {}) {
        const tokenName = document.querySelector('meta[name="csrf-name"]')?.content;
        const tokenHash = document.querySelector('meta[name="csrf-hash"]')?.content;
        const headers = { 'X-Requested-With': 'XMLHttpRequest', ...(options.headers || {}) };
        if (options.body instanceof FormData && tokenName && tokenHash) options.body.append(tokenName, tokenHash);
        const response = await fetch(url, { credentials: 'same-origin', ...options, headers });
        const data = await response.json();
        const newHash = data.csrfHash;
        if (newHash && tokenName) document.querySelector('meta[name="csrf-hash"]')?.setAttribute('content', newHash);
        if (!response.ok || !data.berhasil) throw new Error(data.pesan || 'Permintaan gagal diproses.');
        return data;
    }

    function pesan(teks, tipe = 'info') {
        if (window.Swal) Swal.fire({ toast: true, position: 'top-end', timer: 2800, showConfirmButton: false, icon: tipe, title: teks });
        else console.info(teks);
    }

    async function muatDpa() {
        try {
            const data = await request(root.dataset.urlDpa);
            const select = el('pilihDpa');
            daftarDpaBerjalan = data.berjalan || [];
            daftarDpaBelumTutup = data.belum_tutup_buku || [];
            let opsi = '<option value="">Pilih DPA...</option>';
            if (daftarDpaBerjalan.length) opsi += '<optgroup label="DPA Tahun Berjalan">' + daftarDpaBerjalan.map(d => `<option value="${d.id}">${aman(d.nomor_dpa)} — ${aman(d.tahun_anggaran)}</option>`).join('') + '</optgroup>';
            if (daftarDpaBelumTutup.length) opsi += '<optgroup label="Tahun Sebelumnya — Belum Tutup Buku">' + daftarDpaBelumTutup.map(d => `<option value="${d.id}">${aman(d.nomor_dpa)} — ${aman(d.tahun_anggaran)}</option>`).join('') + '</optgroup>';
            select.innerHTML = opsi;
            const semua = [...daftarDpaBerjalan, ...daftarDpaBelumTutup];
            if (semua.length === 1) { select.value = semua[0].id; await muatTabel(); }
        } catch (e) { el('isiRealisasi').innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4">${aman(e.message)}</td></tr>`; }
    }

    async function muatTabel() {
        dpaAktif = Number(el('pilihDpa').value);
        if (!dpaAktif) return;
        el('isiRealisasi').innerHTML = '<tr><td colspan="6" class="text-center py-4"><span class="spinner-border spinner-border-sm me-2"></span>Memuat data...</td></tr>';
        try {
            const data = await request(root.dataset.urlData + '/' + dpaAktif);
            el('judulDpa').textContent = data.dpa.nomor_dpa + ' / ' + data.dpa.tahun_anggaran;
            const siklus = data.dpa.status_siklus || 'BERJALAN';
            el('statusSiklusDpa').textContent = siklus === 'BELUM_TUTUP_BUKU' ? 'Belum Tutup Buku' : 'Berjalan';
            el('tutupBukuDpa').classList.toggle('d-none', siklus === 'TUTUP_BUKU');
            el('versiDpa').textContent = data.versi ? 'Versi ' + data.versi.nomor_versi + ' — ' + data.versi.jenis_versi : 'Belum ada versi DPA yang disetujui.';
            const kegiatan = data.kegiatan || {};
            el('infoKegiatan').textContent = kegiatan.kode_kegiatan
                ? kegiatan.kode_kegiatan + ' — ' + kegiatan.uraian_kegiatan
                : '';
            const rows = data.rekening || [];
            rekeningUntukPencarian = rows;
            const expected = data.jumlah_rekening_diharapkan;
            const candidates = data.jumlah_kandidat_impor;
            el('infoJumlahRekening').textContent =
                'Rekening tersimpan: ' + rows.length
                + (expected !== null && expected !== undefined ? ' | Catatan saat DRAFT: ' + expected : '')
                + (candidates !== null && candidates !== undefined ? ' | Kandidat hasil ekstraksi: ' + candidates : '');
            const warning = el('peringatanRekening');
            if (expected !== null && expected !== undefined && Number(expected) !== rows.length) {
                warning.textContent = 'PERINGATAN: data DPA tersimpan ' + rows.length + ' rekening, sedangkan catatan impor mencatat ' + expected + '. Jangan mencatat realisasi sebelum data rekening diperiksa.';
                warning.classList.remove('d-none');
            } else {
                warning.textContent = '';
                warning.classList.add('d-none');
            }
            const pagu = rows.filter(r => !r.rekening_induk_id).reduce((a, r) => a + Number(r.jumlah_anggaran), 0);
            const real = rows.filter(r => !r.rekening_induk_id).reduce((a, r) => a + Number(r.realisasi), 0);
            el('totalPagu').textContent = uang(pagu);
            el('totalRealisasi').textContent = uang(real);
            el('totalSisa').textContent = uang(pagu - real);
            const subMap = new Map((data.subkegiatan || []).map(s => [String(s.id), s]));
            const grup = new Map();
            rows.forEach(row => {
                const key = String(row.subkegiatan_id);
                if (!grup.has(key)) grup.set(key, []);
                grup.get(key).push(row);
            });
            const isiBaris = [];
            grup.forEach((daftar, subId) => {
                const sub = subMap.get(subId) || {};
                isiBaris.push(`<tr class="table-light"><td colspan="6" class="fw-semibold py-2">
                    <div>${aman(sub.kode_subkegiatan || daftar[0]?.kode_subkegiatan || '')} — ${aman(sub.uraian_subkegiatan || daftar[0]?.uraian_subkegiatan || 'Subkegiatan')}</div>
                </td></tr>`);
                daftar.forEach(row => {
                    const akhir = Boolean(row.rekening_akhir);
                    const indent = Math.max(0, Number(row.tingkat) - 1) * 18;
                    const persen = row.persentase === null ? '-' : Number(row.persentase).toLocaleString('id-ID', {maximumFractionDigits:2}) + '%';
                    isiBaris.push(`<tr data-rekening="${row.id}" data-induk="${row.rekening_induk_id || ''}" data-cari="${aman(row.kode_rekening + ' ' + row.uraian_rekening)}" class="${akhir ? 'rekening-akhir' : 'rekening-induk'}">
                        <td class="text-nowrap"><span style="padding-left:${indent}px" class="${akhir ? '' : 'fw-semibold'}">${aman(row.kode_rekening)}</span></td>
                        <td class="${akhir ? '' : 'fw-semibold'}">${aman(row.uraian_rekening)}</td>
                        <td class="text-end text-nowrap">${uang(row.jumlah_anggaran)}</td>
                        <td class="text-end text-nowrap">${akhir ? `<button type="button" class="btn btn-link p-0 text-success fw-semibold btn-realisasi" data-id="${row.id}" data-total="${row.realisasi}" title="Kelola realisasi">${uang(row.realisasi)}</button>` : `<span class="fw-semibold">${uang(row.realisasi)}</span>`}</td>
                        <td class="text-end text-nowrap">${uang(row.sisa)}</td><td class="text-end">${persen}</td></tr>`);
                });
            });
            el('isiRealisasi').innerHTML = rows.length
                ? isiBaris.join('')
                : '<tr><td colspan="6" class="text-center text-secondary py-5">Belum ada rekening pada versi DPA ini.</td></tr>';
            if (rows.length && Number(data.jumlah_rekening_tersimpan) !== rows.length) {
                pesan('Jumlah rekening yang diterima tidak konsisten. Periksa data DPA.', 'warning');
            }
        } catch (e) {
            el('isiRealisasi').innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4">${aman(e.message)}</td></tr>`;
        }
    }

    async function bukaRiwayat(rekeningId) {
        rekeningAktif = rekeningId;
        document.querySelectorAll('.baris-riwayat').forEach(n => n.remove());
        const tr = document.querySelector(`tr[data-rekening="${rekeningId}"]`);
        if (!tr) return;
        const detail = document.createElement('tr');
        detail.className = 'baris-riwayat';
        detail.innerHTML = '<td colspan="6" class="bg-body-tertiary p-3"><div class="text-secondary small">Memuat riwayat pembayaran...</div></td>';
        tr.after(detail);
        try {
            const data = await request(root.dataset.urlRiwayat + '/' + rekeningId);
            const transaksi = data.data || [];
            detail.firstElementChild.innerHTML = `
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2"><strong class="small">Riwayat pembayaran</strong><span class="small text-secondary">${transaksi.filter(t => t.status_transaksi === 'AKTIF').length} transaksi aktif</span></div>
                <div class="table-responsive"><table class="table table-sm align-middle mb-2"><thead><tr><th>Tanggal</th><th>Keterangan</th><th class="text-end">Nominal</th><th>Status</th><th></th></tr></thead>
                <tbody>${transaksi.length ? transaksi.map(t => `<tr data-transaksi="${t.id}"><td><input class="form-control form-control-sm edit-tanggal" type="date" value="${aman(t.tanggal_transaksi)}" ${t.status_transaksi !== 'AKTIF' ? 'disabled' : ''}></td><td><input class="form-control form-control-sm edit-uraian" maxlength="255" value="${aman(t.uraian || '')}" placeholder="Keterangan" ${t.status_transaksi !== 'AKTIF' ? 'disabled' : ''}></td><td style="min-width:150px"><input class="form-control form-control-sm text-end edit-nominal" inputmode="numeric" value="${Number(t.nominal).toLocaleString('id-ID')}" ${t.status_transaksi !== 'AKTIF' ? 'disabled' : ''}></td><td><span class="badge ${t.status_transaksi === 'AKTIF' ? 'text-bg-success' : 'text-bg-secondary'}">${t.status_transaksi}</span></td><td class="text-nowrap">${t.status_transaksi === 'AKTIF' ? `<button class="btn btn-sm btn-outline-primary simpan-koreksi" type="button">Simpan</button> <input class="form-control form-control-sm alasan-batal d-inline-block" style="width:150px" placeholder="Alasan batal"> <button class="btn btn-sm btn-outline-danger batalkan-transaksi" type="button">Batalkan</button>` : ''}</td></tr>`).join('') : '<tr><td colspan="5" class="text-center text-secondary">Belum ada pembayaran.</td></tr>'}</tbody></table></div>
                <div class="row g-2 align-items-end"><div class="col-12 col-md-2"><label class="form-label small mb-1">Tanggal</label><input type="date" class="form-control form-control-sm input-tanggal" value="${new Date().toISOString().slice(0,10)}"></div><div class="col-12 col-md-4"><label class="form-label small mb-1">Keterangan</label><input class="form-control form-control-sm input-uraian" maxlength="255" placeholder="Keterangan pembayaran"></div><div class="col-8 col-md-3"><label class="form-label small mb-1">Tambah nominal</label><input class="form-control form-control-sm input-nominal" inputmode="numeric" placeholder="Contoh: 300.000"></div><div class="col-4 col-md-3"><button type="button" class="btn btn-sm btn-success w-100 tambah-transaksi"><i class="bi bi-plus-lg me-1"></i>Tambahkan</button></div></div>`;
        } catch (e) { detail.firstElementChild.innerHTML = '<span class="text-danger">' + aman(e.message) + '</span>'; }
    }

    el('isiRealisasi').addEventListener('click', async (event) => {
        const add = event.target.closest('.btn-realisasi');
        if (add) {
            const rekeningId = Number(add.dataset.id);
            const barisTerbuka = add.closest('tr')?.nextElementSibling;
            // Klik nominal pada rekening yang sama akan menutup riwayat yang sedang terbuka.
            if (barisTerbuka?.classList.contains('baris-riwayat')) {
                barisTerbuka.remove();
                rekeningAktif = 0;
                return;
            }
            await bukaRiwayat(rekeningId);
            return;
        }
        const tambah = event.target.closest('.tambah-transaksi');
        if (tambah) {
            const row = tambah.closest('.baris-riwayat');
            const fd = new FormData();
            fd.append('dpa_rekening_id', rekeningAktif);
            fd.append('tanggal_transaksi', row.querySelector('.input-tanggal').value);
            fd.append('uraian', row.querySelector('.input-uraian').value);
            fd.append('nominal', angka(row.querySelector('.input-nominal').value));
            try { await request(root.dataset.urlSimpan, {method:'POST', body:fd}); pesan('Pembayaran ditambahkan.', 'success'); await muatTabel(); await bukaRiwayat(rekeningAktif); }
            catch(e) { pesan(e.message, 'error'); }
        }
        const koreksi = event.target.closest('.simpan-koreksi');
        if (koreksi) {
            const row = koreksi.closest('tr');
            const fd = new FormData();
            fd.append('tanggal_transaksi', row.querySelector('.edit-tanggal').value);
            fd.append('uraian', row.querySelector('.edit-uraian').value);
            fd.append('nominal', angka(row.querySelector('.edit-nominal').value));
            fd.append('alasan', 'Koreksi melalui tabel realisasi');
            try { await request(root.dataset.urlUbah + '/' + row.dataset.transaksi, {method:'POST', body:fd}); pesan('Koreksi disimpan.', 'success'); await muatTabel(); await bukaRiwayat(rekeningAktif); }
            catch(e) { pesan(e.message, 'error'); }
        }
        const batal = event.target.closest('.batalkan-transaksi');
        if (batal) {
            const row = batal.closest('tr');
            const alasan = row.querySelector('.alasan-batal').value.trim();
            if (!alasan) { pesan('Isi alasan pembatalan pada kolom yang tersedia.', 'warning'); return; }
            const fd = new FormData(); fd.append('alasan', alasan);
            try { await request(root.dataset.urlHapus + '/' + row.dataset.transaksi, {method:'POST', body:fd}); pesan('Transaksi dibatalkan.', 'success'); await muatTabel(); await bukaRiwayat(rekeningAktif); }
            catch(e) { pesan(e.message, 'error'); }
        }
    });

    function terapkanPencarianRekening() {
        const kata = el('cariRekeningRealisasi').value.trim().toLocaleLowerCase('id-ID');
        const cocok = new Set();
        const peta = new Map(rekeningUntukPencarian.map(r => [String(r.id), r]));
        rekeningUntukPencarian.forEach(r => {
            const teks = (String(r.kode_rekening || '') + ' ' + String(r.uraian_rekening || '')).toLocaleLowerCase('id-ID');
            if (!kata || teks.includes(kata)) {
                cocok.add(String(r.id));
                let induk = r.rekening_induk_id;
                while (induk && peta.has(String(induk))) {
                    cocok.add(String(induk));
                    induk = peta.get(String(induk)).rekening_induk_id;
                }
            }
        });
        document.querySelectorAll('#isiRealisasi tr[data-rekening]').forEach(tr => {
            tr.classList.toggle('d-none', !cocok.has(tr.dataset.rekening));
        });
        // Header subkegiatan hanya terlihat bila masih memiliki rekening yang cocok.
        document.querySelectorAll('#isiRealisasi tr.table-light').forEach(header => {
            let next = header.nextElementSibling, tampil = false;
            while (next && !next.classList.contains('table-light')) {
                if (next.matches('tr[data-rekening]:not(.d-none)')) tampil = true;
                next = next.nextElementSibling;
            }
            header.classList.toggle('d-none', !tampil);
        });
        document.querySelectorAll('#isiRealisasi tr.baris-riwayat').forEach(tr => tr.remove());
    }

    el('cariRekeningRealisasi').addEventListener('input', terapkanPencarianRekening);
    el('tutupBukuDpa').addEventListener('click', async () => {
        if (!dpaAktif || !window.Swal) return;
        const konfirmasi = await Swal.fire({title:'Tutup Buku DPA?', text:'DPA akan dipindahkan ke Arsip. Setelah itu transaksi tidak dapat ditambah, dikoreksi, atau dibatalkan melalui menu normal.', input:'textarea', inputLabel:'Alasan tutup buku', inputPlaceholder:'Tuliskan alasan penutupan...', showCancelButton:true, confirmButtonText:'Ya, Tutup Buku', cancelButtonText:'Batal', confirmButtonColor:'#b02a37', inputValidator:value => !String(value || '').trim() ? 'Alasan tutup buku wajib diisi.' : undefined});
        if (!konfirmasi.isConfirmed) return;
        const fd = new FormData(); fd.append('alasan', konfirmasi.value);
        try {
            await request(root.dataset.urlTutupBuku + '/' + dpaAktif + '/tutup-buku', {method:'POST', body:fd});
            pesan('DPA berhasil ditutup buku.', 'success');
            dpaAktif = 0; el('pilihDpa').value = '';
            el('isiRealisasi').innerHTML = '<tr><td colspan="6" class="text-center text-secondary py-5">DPA telah dipindahkan ke Arsip.</td></tr>';
            await muatDpa();
        } catch (e) { pesan(e.message, 'error'); }
    });
    el('pilihDpa').addEventListener('change', muatTabel);
    el('muatUlang').addEventListener('click', muatTabel);
    muatDpa();
})();