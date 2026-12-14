(function () {
    'use strict';
    const root = document.getElementById('halamanRiwayatPerubahan');
    if (!root) return;

    const el = (id) => document.getElementById(id);
    const aman = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
    const uang = (v) => new Intl.NumberFormat('id-ID', {style:'currency',currency:'IDR',maximumFractionDigits:0}).format(Number(v || 0));
    const waktu = (v) => {
        if (!v) return '-';
        const d = new Date(String(v).replace(' ', 'T'));
        return Number.isNaN(d.getTime()) ? aman(v) : d.toLocaleString('id-ID', {dateStyle:'medium',timeStyle:'short'});
    };
    const labelAksi = (aksi) => ({TAMBAH:'Penambahan',UBAH:'Koreksi',BATAL:'Pembatalan'}[aksi] || aksi);
    const kelasAksi = (aksi) => ({TAMBAH:'success',UBAH:'warning',BATAL:'danger'}[aksi] || 'secondary');
    let halaman = 1;
    let modal;

    async function request(url) {
        const response = await fetch(url, {credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}});
        const data = await response.json();
        if (!response.ok || !data.berhasil) throw new Error(data.pesan || 'Permintaan gagal diproses.');
        return data;
    }

    function parameterFilter() {
        const params = new URLSearchParams({
            halaman: String(halaman),
            batas: '20',
            tanggal_mulai: el('filterTanggalMulai').value,
            tanggal_akhir: el('filterTanggalAkhir').value,
            tahun_anggaran: el('filterTahun').value,
            dpa_id: el('filterDpa').value,
            aksi: el('filterAksi').value,
            pengguna_id: el('filterPengguna').value,
            q: el('filterPencarian').value.trim()
        });
        return params;
    }

    function tampilkanBaris(data) {
        const tbody = el('isiRiwayatPerubahan');
        if (!data.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center text-secondary py-5">Tidak ada riwayat perubahan untuk filter ini.</td></tr>';
            return;
        }
        tbody.innerHTML = data.map(item => {
            const keterangan = item.uraian || '-';
            return `<tr>
                <td class="text-nowrap"><span class="small">${waktu(item.dibuat_pada)}</span></td>
                <td><span class="badge text-bg-${kelasAksi(item.aksi)}">${aman(labelAksi(item.aksi))}</span></td>
                <td><div class="fw-semibold">${aman(item.nomor_dpa)} / ${aman(item.tahun_anggaran)}</div><div class="small text-secondary">${aman(item.kode_rekening)} — ${aman(item.uraian_rekening)}</div></td>
                <td>${aman(keterangan)}</td>
                <td class="text-end text-nowrap">${uang(item.nominal)}</td>
                <td>${aman(item.nama_lengkap || ('Pengguna #' + item.dilakukan_oleh))}</td>
                <td class="text-center"><button type="button" class="btn btn-sm btn-outline-primary tombolDetailRiwayat" data-id="${item.id}" title="Lihat detail"><i class="bi bi-eye"></i></button></td>
            </tr>`;
        }).join('');
    }

    async function muatRiwayat() {
        const tbody = el('isiRiwayatPerubahan');
        tbody.innerHTML = '<tr><td colspan="7" class="text-center text-secondary py-5"><span class="spinner-border spinner-border-sm me-2"></span>Memuat riwayat...</td></tr>';
        try {
            const data = await request(root.dataset.urlDaftar + '?' + parameterFilter().toString());
            tampilkanBaris(data.data || []);
            const ringkasan = data.ringkasan || {};
            el('jumlahSemua').textContent = Number(data.jumlah || 0).toLocaleString('id-ID');
            el('jumlahTambah').textContent = Number(ringkasan.TAMBAH || 0).toLocaleString('id-ID');
            el('jumlahUbah').textContent = Number(ringkasan.UBAH || 0).toLocaleString('id-ID');
            el('jumlahBatal').textContent = Number(ringkasan.BATAL || 0).toLocaleString('id-ID');
            const totalHalaman = Number(data.total_halaman || 0);
            el('infoJumlahRiwayat').textContent = Number(data.jumlah || 0).toLocaleString('id-ID') + ' aktivitas ditemukan';
            el('infoHalamanRiwayat').textContent = 'Halaman ' + data.halaman + ' dari ' + Math.max(1, totalHalaman);
            el('halamanSebelumnya').disabled = Number(data.halaman) <= 1;
            el('halamanBerikutnya').disabled = Number(data.halaman) >= totalHalaman;
        } catch (error) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center text-danger py-5">' + aman(error.message) + '</td></tr>';
            el('infoJumlahRiwayat').textContent = 'Gagal memuat data';
        }
    }

    function nilaiData(data, key) {
        const nilai = data && Object.prototype.hasOwnProperty.call(data, key) ? data[key] : null;
        if (nilai === null || nilai === undefined || nilai === '') return '-';
        if (key === 'nominal') return uang(nilai);
        return aman(nilai);
    }

    function tampilkanDetail(data) {
        const lama = data.data_sebelumnya || {};
        const baru = data.data_baru || {};
        const fields = [
            ['tanggal_transaksi','Tanggal transaksi'],
            ['uraian','Keterangan'],
            ['nominal','Nominal'],
            ['status_transaksi','Status']
        ];
        const kolom = (judul, nilai, ikon) => `<div class="col-12 col-md-6"><div class="rounded-3 bg-body-tertiary p-3 h-100"><div class="small text-secondary mb-2">${judul}</div>${fields.map(([key,label]) => `<div class="d-flex justify-content-between gap-2 border-bottom py-2"><span class="small text-secondary">${label}</span><strong class="small text-end">${nilaiData(nilai,key)}</strong></div>`).join('')}</div></div>`;
        let perbandingan = '';
        if (data.aksi === 'TAMBAH') {
            perbandingan = '<div class="alert alert-success mb-0">Transaksi baru ditambahkan ke rekening.</div>' + kolom('Data transaksi baru', baru, 'plus');
        } else if (data.aksi === 'UBAH') {
            perbandingan = kolom('Sebelum koreksi', lama) + kolom('Sesudah koreksi', baru);
        } else {
            perbandingan = kolom('Data sebelum pembatalan', lama) + '<div class="col-12"><div class="alert alert-danger mb-0">Transaksi dibatalkan. Data transaksi tetap disimpan dan tidak dihapus secara fisik.</div></div>';
        }
        el('detailWaktu').textContent = waktu(data.dibuat_pada);
        el('isiDetailRiwayat').innerHTML = `
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <span class="badge text-bg-${kelasAksi(data.aksi)}">${aman(labelAksi(data.aksi))}</span>
                <span class="small text-secondary">${aman(data.nama_lengkap || ('Pengguna #' + data.dilakukan_oleh))}</span>
            </div>
            <div class="rounded-3 border p-3 mb-3">
                <div class="fw-semibold">${aman(data.nomor_dpa)} / ${aman(data.tahun_anggaran)}</div>
                <div class="small text-secondary mt-1">${aman(data.kode_subkegiatan)} — ${aman(data.uraian_subkegiatan)}</div>
                <div class="small mt-2"><strong>${aman(data.kode_rekening)}</strong> — ${aman(data.uraian_rekening)}</div>
            </div>
            <div class="row g-3">${perbandingan}</div>
            <div class="mt-3"><div class="small text-secondary mb-1">Alasan / catatan</div><div class="rounded-3 bg-body-tertiary p-3">${aman(data.alasan || 'Tidak ada alasan yang dicatat.')}</div></div>`;
    }

    async function bukaDetail(id) {
        if (!modal) modal = bootstrap.Modal.getOrCreateInstance(el('modalDetailRiwayat'));
        el('detailWaktu').textContent = '';
        el('isiDetailRiwayat').innerHTML = '<div class="text-center text-secondary py-4"><span class="spinner-border spinner-border-sm me-2"></span>Memuat detail...</div>';
        modal.show();
        try {
            const hasil = await request(root.dataset.urlDetail + '/' + encodeURIComponent(id));
            tampilkanDetail(hasil.data);
        } catch (error) {
            el('isiDetailRiwayat').innerHTML = '<div class="alert alert-danger mb-0">' + aman(error.message) + '</div>';
        }
    }

    el('tombolTerapkanFilter').addEventListener('click', () => { halaman = 1; muatRiwayat(); });
    el('tombolMuatUlangRiwayat').addEventListener('click', muatRiwayat);
    el('tombolResetFilter').addEventListener('click', () => {
        ['filterTanggalMulai','filterTanggalAkhir','filterTahun','filterDpa','filterAksi','filterPengguna','filterPencarian'].forEach(id => { el(id).value = ''; });
        halaman = 1;
        muatRiwayat();
    });
    el('halamanSebelumnya').addEventListener('click', () => { if (halaman > 1) { halaman--; muatRiwayat(); } });
    el('halamanBerikutnya').addEventListener('click', () => { halaman++; muatRiwayat(); });
    el('isiRiwayatPerubahan').addEventListener('click', (event) => {
        const tombol = event.target.closest('.tombolDetailRiwayat');
        if (tombol) bukaDetail(Number(tombol.dataset.id));
    });
    el('filterPencarian').addEventListener('keydown', (event) => {
        if (event.key === 'Enter') { halaman = 1; muatRiwayat(); }
    });

    muatRiwayat();
})();
