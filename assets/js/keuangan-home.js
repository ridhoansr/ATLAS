document.addEventListener('DOMContentLoaded', () => {
    const periode = document.getElementById('keuanganHomePeriode');
    const ringkasan = document.getElementById('keuanganHomeRingkasan');
    const tabel = document.getElementById('keuanganHomeTransaksi');
    const kosong = document.getElementById('keuanganHomeKosong');
    const rupiah = nilai => new Intl.NumberFormat('id-ID', {
        style: 'currency', currency: 'IDR', maximumFractionDigits: 0
    }).format(Number(nilai || 0));
    const aman = nilai => String(nilai ?? '').replace(/[&<>"']/g, karakter => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    })[karakter]);

    function kartu(label, nilai, ikon, warna, tambahan = '') {
        return `<div class="col-12 col-sm-6 col-xl-3"><div class="atlas-card card keuangan-home-kartu h-100"><div class="card-body d-flex align-items-center gap-3"><div class="keuangan-home-ikon ${warna}"><i class="bi ${ikon}"></i></div><div class="min-w-0"><div class="text-secondary small">${label}</div><div class="fs-5 fw-bold text-truncate">${nilai}</div><div class="small text-secondary">${tambahan}</div></div></div></div></div>`;
    }

    async function muat() {
        ringkasan.innerHTML = '<div class="col-12"><div class="atlas-card card p-4 text-center text-secondary"><span class="spinner-border spinner-border-sm me-2"></span>Memuat ringkasan...</div></div>';
        try {
            const respons = await fetch(window.ATLAS_KEUANGAN_HOME.dataUrl + '?periode=' + encodeURIComponent(periode.value), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            const hasil = await respons.json();
            if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Data gagal dimuat.');

            const d = hasil.data;
            ringkasan.innerHTML =
                kartu('Total Pemasukan', rupiah(d.pemasukan), 'bi-arrow-down-left-circle', 'is-income', 'Periode berjalan') +
                kartu('Total Pengeluaran', rupiah(d.pengeluaran), 'bi-arrow-up-right-circle', 'is-expense', 'Periode berjalan') +
                kartu('Selisih', rupiah(d.selisih), 'bi-wallet2', 'is-balance', 'Pemasukan dikurangi pengeluaran') +
                kartu('Transaksi', d.jumlah_transaksi, 'bi-receipt', 'is-count', 'Jumlah transaksi');

            if (!d.transaksi_terbaru.length) {
                tabel.innerHTML = '';
                kosong.classList.remove('d-none');
                return;
            }
            kosong.classList.add('d-none');
            tabel.innerHTML = d.transaksi_terbaru.map(t => `<tr>
                <td class="text-nowrap">${aman(t.tanggal_transaksi)}</td>
                <td class="fw-medium">${aman(t.deskripsi)}</td>
                <td><span class="badge rounded-pill ${t.jenis === 'pemasukan' ? 'text-bg-success' : 'text-bg-warning'}">${t.jenis === 'pemasukan' ? 'Pemasukan' : 'Pengeluaran'}</span></td>
                <td class="text-end fw-semibold text-nowrap">${rupiah(t.total_jumlah)}</td>
            </tr>`).join('');
        } catch (galat) {
            ringkasan.innerHTML = '<div class="col-12"><div class="alert alert-danger mb-0">' + aman(galat.message) + '</div></div>';
            tabel.innerHTML = '';
            kosong.classList.add('d-none');
        }
    }

    periode.addEventListener('change', muat);
    muat();
});
