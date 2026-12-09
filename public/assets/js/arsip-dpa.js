(function () {
    'use strict';
    const root = document.getElementById('halamanArsipDpa');
    if (!root) return;
    const el = id => document.getElementById(id);
    const uang = n => new Intl.NumberFormat('id-ID', {style:'currency',currency:'IDR',maximumFractionDigits:0}).format(Number(n || 0));
    const aman = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
    let daftarArsip = [];
    let arsipTerfilter = [];

    async function request(url) {
        const response = await fetch(url, {credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'}});
        const data = await response.json();
        if (!response.ok || !data.berhasil) throw new Error(data.pesan || 'Permintaan gagal diproses.');
        return data;
    }

    async function muatDaftar() {
        el('isiDaftarArsip').innerHTML = '<tr><td colspan="7" class="text-center py-4">Memuat arsip...</td></tr>';
        try {
            const hasil = await request(root.dataset.urlDaftar);
            daftarArsip = hasil.data || [];
            isiPilihanFilter();
            terapkanFilterArsip();
        } catch (error) {
            el('isiDaftarArsip').innerHTML = '<tr><td colspan="7" class="text-center text-danger py-4">'+aman(error.message)+'</td></tr>';
        }
    }

    function isiPilihanFilter() {
        const tahun = [...new Set(daftarArsip.map(item => String(item.tahun_anggaran)))].sort((a,b) => b.localeCompare(a));
        const sub = new Map();
        daftarArsip.forEach(item => (item.subkegiatan || []).forEach(s => sub.set(String(s.kode_subkegiatan), s.kode_subkegiatan + ' — ' + s.uraian_subkegiatan)));
        const tahunLama = el('filterTahunArsip').value, subLama = el('filterSubkegiatanArsip').value;
        el('filterTahunArsip').innerHTML = '<option value="">Semua tahun</option>' + tahun.map(t => '<option value="'+aman(t)+'">'+aman(t)+'</option>').join('');
        el('filterSubkegiatanArsip').innerHTML = '<option value="">Semua subkegiatan</option>' + [...sub.entries()].sort((a,b)=>a[0].localeCompare(b[0])).map(([k,v]) => '<option value="'+aman(k)+'">'+aman(v)+'</option>').join('');
        if (tahun.includes(tahunLama)) el('filterTahunArsip').value = tahunLama;
        if (sub.has(subLama)) el('filterSubkegiatanArsip').value = subLama;
    }

    function terapkanFilterArsip() {
        const tahun = el('filterTahunArsip').value, sub = el('filterSubkegiatanArsip').value;
        const cari = el('cariArsip').value.trim().toLocaleLowerCase('id-ID');
        arsipTerfilter = daftarArsip.filter(item => {
            const cocokTahun = !tahun || String(item.tahun_anggaran) === tahun;
            const cocokSub = !sub || (item.subkegiatan || []).some(s => String(s.kode_subkegiatan) === sub);
            const teks = [item.nomor_dpa,item.kode_kegiatan,item.uraian_kegiatan,item.nama_dokumen].join(' ').toLocaleLowerCase('id-ID');
            return cocokTahun && cocokSub && (!cari || teks.includes(cari));
        });
        el('isiDaftarArsip').innerHTML = arsipTerfilter.length ? arsipTerfilter.map((item,index) => `
            <tr>
                <td><div class="fw-semibold">${aman(item.nomor_dpa)} / ${aman(item.tahun_anggaran)}</div>
                    <div class="small text-secondary">${aman(item.kode_kegiatan || '')} — ${aman(item.uraian_kegiatan || item.nama_dokumen || '')}</div>
                    <div class="small text-secondary">Disetujui: ${aman(item.disetujui_pada || '-')}</div></td>
                <td><span class="badge text-bg-primary">${aman(item.jenis_versi)}</span><div class="small text-secondary">Versi ${aman(item.nomor_versi)}</div></td>
                <td class="text-end text-nowrap">${uang(item.pagu)}</td>
                <td class="text-end text-nowrap text-success fw-semibold">${uang(item.total_realisasi)}</td>
                <td class="text-center">${Number(item.jumlah_rekening)}</td><td class="text-center">${Number(item.jumlah_transaksi)}</td>
                <td class="text-end"><button type="button" class="btn btn-sm btn-outline-primary" data-buka-arsip="${index}"><i class="bi bi-eye me-1"></i>Lihat rincian</button></td>
            </tr>`).join('') : '<tr><td colspan="7" class="text-center text-secondary py-5">Tidak ada arsip yang cocok dengan filter.</td></tr>';
    }

    function formatAudit(list) {
        if (!list || !list.length) return '<div class="small text-secondary">Belum ada catatan perubahan.</div>';
        return list.map(a => {
            let lama = a.data_sebelumnya || '';
            let baru = a.data_baru || '';
            try { lama = lama ? JSON.stringify(JSON.parse(lama), null, 2) : '-'; } catch (e) {}
            try { baru = baru ? JSON.stringify(JSON.parse(baru), null, 2) : '-'; } catch (e) {}
            return `<div class="border rounded-2 p-2 mb-2">
                <div class="d-flex flex-wrap justify-content-between gap-2"><strong class="small">${aman(a.aksi)}</strong><span class="small text-secondary">${aman(a.dibuat_pada)} · Pengguna #${aman(a.dilakukan_oleh || '-')}</span></div>
                <div class="small mt-1">Alasan: ${aman(a.alasan || '-')}</div>
                <details class="small mt-2"><summary>Lihat data sebelum dan sesudah</summary>
                    <div class="row g-2 mt-1"><div class="col-12 col-lg-6"><div class="fw-semibold">Sebelum</div><pre class="small text-wrap bg-body-tertiary p-2 rounded">${aman(lama)}</pre></div>
                    <div class="col-12 col-lg-6"><div class="fw-semibold">Sesudah</div><pre class="small text-wrap bg-body-tertiary p-2 rounded">${aman(baru)}</pre></div></div>
                </details>
            </div>`;
        }).join('');
    }

    function renderTransaksi(rows) {
        return rows.map(t => `
            <div class="border rounded-3 p-3 mb-2">
                <div class="d-flex flex-wrap justify-content-between gap-2">
                    <div><div class="fw-semibold">${aman(t.tanggal_transaksi)} · ${aman(t.uraian || 'Tanpa keterangan')}</div>
                        <div class="small text-secondary">Transaksi #${aman(t.id)} · ${aman(t.dibuat_pada || '')}</div></div>
                    <div class="text-end"><div class="fw-bold">${uang(t.nominal)}</div><span class="badge ${t.status_transaksi === 'AKTIF' ? 'text-bg-success' : 'text-bg-secondary'}">${aman(t.status_transaksi)}</span></div>
                </div>
                <div class="small text-secondary mt-2">Dibuat oleh pengguna #${aman(t.dibuat_oleh || '-')}</div>
                <div class="mt-2"><div class="small fw-semibold mb-1">Riwayat koreksi / pembatalan</div>${formatAudit(t.riwayat_perubahan || [])}</div>
            </div>`).join('');
    }

    async function bukaDetail(item) {
        const panel = el('panelDetailArsip');
        panel.classList.remove('d-none');
        el('judulDetailArsip').textContent = item.nomor_dpa + ' / ' + item.tahun_anggaran;
        el('subjudulDetailArsip').textContent = item.jenis_versi + ' · Versi ' + item.nomor_versi + ' · Disetujui ' + (item.disetujui_pada || '-');
        el('isiRincianArsip').innerHTML = '<tr><td colspan="7" class="text-center py-4"><span class="spinner-border spinner-border-sm me-2"></span>Memuat rincian...</td></tr>';
        panel.scrollIntoView({behavior:'smooth',block:'start'});
        try {
            const hasil = await request(root.dataset.urlDetail + '/' + item.dpa_id + '/versi/' + item.versi_id);
            el('arsipTotalPagu').textContent = uang(hasil.total_pagu);
            el('arsipTotalRealisasi').textContent = uang(hasil.total_realisasi);
            el('arsipTotalSisa').textContent = uang(hasil.total_sisa);
            el('arsipMetadataKegiatan').textContent = (hasil.kegiatan.kode_kegiatan || '') + ' — ' + (hasil.kegiatan.uraian_kegiatan || '') + ' · ' + (hasil.jumlah_transaksi || 0) + ' transaksi termasuk yang dibatalkan.';
            const subMap = new Map((hasil.subkegiatan || []).map(s => [String(s.id), s]));
            const grouped = new Map();
            (hasil.rekening || []).forEach(r => {
                const key = String(r.subkegiatan_id);
                if (!grouped.has(key)) grouped.set(key, []);
                grouped.get(key).push(r);
            });
            const html = [];
            grouped.forEach((rows, subId) => {
                const sub = subMap.get(subId) || {};
                html.push(`<tr class="table-light"><td colspan="7" class="fw-semibold">${aman(sub.kode_subkegiatan || '')} — ${aman(sub.uraian_subkegiatan || '')}</td></tr>`);
                rows.forEach(r => {
                    const indent = Math.max(0, Number(r.tingkat) - 1) * 16;
                    const persen = r.persentase === null ? '-' : Number(r.persentase).toLocaleString('id-ID',{maximumFractionDigits:2})+'%';
                    html.push(`<tr>
                        <td class="text-nowrap"><span style="padding-left:${indent}px" class="${r.rekening_akhir ? '' : 'fw-semibold'}">${aman(r.kode_rekening)}</span></td>
                        <td class="${r.rekening_akhir ? '' : 'fw-semibold'}">${aman(r.uraian_rekening)}</td>
                        <td class="text-end text-nowrap">${uang(r.jumlah_anggaran)}</td>
                        <td class="text-end text-nowrap">${uang(r.realisasi)}</td>
                        <td class="text-end text-nowrap">${uang(r.sisa)}</td><td class="text-end">${persen}</td>
                        <td class="text-center">${r.rekening_akhir && r.transaksi.length ? '<button type="button" class="btn btn-sm btn-outline-secondary" data-lihat-transaksi="'+aman(r.id)+'">Lihat ('+r.transaksi.length+')</button>' : (r.rekening_akhir ? '<span class="small text-secondary">—</span>' : '')}</td>
                    </tr>
                    <tr class="d-none" data-transaksi-detail="${aman(r.id)}"><td colspan="7" class="bg-body-tertiary p-3">${renderTransaksi(r.transaksi || [])}</td></tr>`);
                });
            });
            el('isiRincianArsip').innerHTML = html.length ? html.join('') : '<tr><td colspan="7" class="text-center text-secondary py-4">Tidak ada rincian rekening.</td></tr>';
        } catch (error) {
            el('isiRincianArsip').innerHTML = '<tr><td colspan="7" class="text-center text-danger py-4">'+aman(error.message)+'</td></tr>';
        }
    }

    el('isiDaftarArsip').addEventListener('click', event => {
        const button = event.target.closest('[data-buka-arsip]');
        if (button) bukaDetail(arsipTerfilter[Number(button.dataset.bukaArsip)]);
    });
    ['filterTahunArsip','filterSubkegiatanArsip'].forEach(id => el(id).addEventListener('change', terapkanFilterArsip));
    el('cariArsip').addEventListener('input', terapkanFilterArsip);
    el('resetFilterArsip').addEventListener('click', () => {
        el('filterTahunArsip').value = '';
        el('filterSubkegiatanArsip').value = '';
        el('cariArsip').value = '';
        terapkanFilterArsip();
    });
    el('isiRincianArsip').addEventListener('click', event => {
        const button = event.target.closest('[data-lihat-transaksi]');
        if (!button) return;
        const row = el('isiRincianArsip').querySelector('[data-transaksi-detail="'+button.dataset.lihatTransaksi+'"]');
        if (row) row.classList.toggle('d-none');
    });
    el('muatUlangArsip').addEventListener('click', muatDaftar);
    muatDaftar();
})();
