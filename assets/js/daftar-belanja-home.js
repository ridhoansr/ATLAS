(function () {
    'use strict';
    const cfg = window.ATLAS_DAFTAR_BELANJA;
    if (!cfg) return;

    const $ = (s, root = document) => root.querySelector(s);
    const $$ = (s, root = document) => [...root.querySelectorAll(s)];
    const daftarBelum = $('#belanjaDaftarBelum');
    const daftarSudah = $('#belanjaDaftarSudah');
    const statusEl = $('#belanjaStatus');
    const tombolKunci = $('#belanjaTombolKunci');
    const modalEl = $('#modalProdukBelanja');
    const modal = window.bootstrap ? bootstrap.Modal.getOrCreateInstance(modalEl) : null;
    let terbuka = !!cfg.terbuka;
    const timerSimpan = new WeakMap();

    const rupiah = nilai => new Intl.NumberFormat('id-ID', {
        style: 'currency', currency: 'IDR', maximumFractionDigits: 0
    }).format(Number(nilai) || 0);
    const angka = nilai => new Intl.NumberFormat('id-ID', {maximumFractionDigits: 3}).format(Number(nilai) || 0);

    function pesan(teks, gagal = false) {
        statusEl.textContent = teks;
        statusEl.classList.toggle('text-danger', gagal);
        statusEl.classList.toggle('text-success', !gagal);
    }

    function csrf() {
        return {
            nama: $('meta[name="csrf-name"]')?.content || 'csrf_test_name',
            hash: $('meta[name="csrf-hash"]')?.content || ''
        };
    }

    async function kirim(url, data = {}) {
        const token = csrf();
        const body = new URLSearchParams();
        Object.entries(data).forEach(([k, v]) => {
            if (Array.isArray(v)) v.forEach(x => body.append(k + '[]', x));
            else body.append(k, v ?? '');
        });
        if (token.hash) body.append(token.nama, token.hash);
        const response = await fetch(url, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8', 'X-Requested-With': 'XMLHttpRequest'},
            body,
            credentials: 'same-origin'
        });
        const hasil = await response.json().catch(() => ({}));
        if (hasil.csrf_hash && $('meta[name="csrf-hash"]')) $('meta[name="csrf-hash"]').content = hasil.csrf_hash;
        if (!response.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Permintaan gagal diproses.');
        return hasil;
    }

    function kosongkanState() {
        $('#belanjaKosongBelum').classList.toggle('d-none', $$('.belanja-item', daftarBelum).length > 0);
        $('#belanjaKosongSudah').classList.toggle('d-none', $$('.belanja-item', daftarSudah).length > 0);
    }

    function hitungRingkasan() {
        const semua = $$('.belanja-item');
        const belum = $$('.belanja-item', daftarBelum).length;
        const sudah = $$('.belanja-item', daftarSudah).length;
        const total = semua.reduce((sum, card) => {
            const jumlah = Number($('.belanja-input-jumlah', card)?.value || 0);
            const harga = Number($('.belanja-input-harga', card)?.value || 0);
            return sum + jumlah * harga;
        }, 0);
        const persen = semua.length ? Math.round(sudah / semua.length * 100) : 0;
        $('#belanjaPersen').textContent = persen + '%';
        $('#belanjaHitung').textContent = sudah + '/' + semua.length;
        $('#belanjaLingkaran').style.setProperty('--persen', persen + '%');
        $('#belanjaSudahRingkas').textContent = sudah + ' produk sudah dibeli';
        $('#belanjaBelumRingkas').textContent = belum + ' produk belum dibeli';
        $('#belanjaJumlahBelum').textContent = belum;
        $('#belanjaJumlahSudah').textContent = sudah;
        $('#belanjaTotalRingkas').textContent = rupiah(total);
        $('#belanjaTotalBawah').textContent = rupiah(total);
        kosongkanState();
    }

    function hitungItem(card) {
        const jumlah = Number($('.belanja-input-jumlah', card)?.value || 0);
        const harga = Number($('.belanja-input-harga', card)?.value || 0);
        $('.belanja-subtotal', card).textContent = rupiah(jumlah * harga);
    }

    function aturMode() {
        document.body.classList.toggle('belanja-mode-edit', terbuka);
        tombolKunci.classList.toggle('btn-outline-secondary', !terbuka);
        tombolKunci.classList.toggle('btn-outline-warning', terbuka);
        tombolKunci.innerHTML = terbuka
            ? '<i class="bi bi-unlock-fill me-1"></i><span>Mode Edit Aktif</span>'
            : '<i class="bi bi-lock-fill me-1"></i><span>Terkunci</span>';
        $('.belanja-input-jumlah, .belanja-input-harga, .belanja-kurang, .belanja-tambah').forEach(el => { el.disabled = !terbuka; });
        $('.belanja-harga-label').forEach(el => { el.hidden = terbuka; });
        $('.belanja-input-harga').forEach(el => { el.hidden = !terbuka; });
        $('#belanjaAksiPengelolaan').classList.toggle('d-none', !terbuka);
        if (window.Sortable) {
            [daftarBelum, daftarSudah].forEach(list => {
                if (list._sortable) list._sortable.option('disabled', !terbuka);
            });
        }
    }

    async function simpanItem(card) {
        if (!terbuka) return;
        clearTimeout(timerSimpan.get(card));
        timerSimpan.set(card, setTimeout(async () => {
            const jumlah = $('.belanja-input-jumlah', card).value;
            const harga = $('.belanja-input-harga', card).value;
            try {
                await kirim(cfg.itemUrl + '/' + card.dataset.id, {kuantitas: jumlah, harga_estimasi: harga});
                $('.belanja-harga-label', card).textContent = 'Harga satuan: ' + rupiah(harga);
                hitungItem(card);
                hitungRingkasan();
                pesan('Perubahan tersimpan otomatis.');
            } catch (e) { pesan(e.message, true); }
        }, 350));
    }

    async function ubahStatus(tombol) {
        const card = tombol.closest('.belanja-item');
        tombol.disabled = true;
        try {
            const hasil = await kirim(cfg.statusUrl + '/' + tombol.dataset.id);
            const target = hasil.sudah_dibeli ? daftarSudah : daftarBelum;
            const asal = card.parentElement;
            card.classList.toggle('is-purchased', hasil.sudah_dibeli);
            $('.belanja-centang', card).innerHTML = hasil.sudah_dibeli ? '<i class="bi bi-check-lg"></i>' : '';
            $('.belanja-centang', card).setAttribute('aria-label', hasil.sudah_dibeli ? 'Sudah dibeli' : 'Belum dibeli');
            const dibeli = $('.belanja-item-dibeli', card);
            dibeli.hidden = !hasil.sudah_dibeli;
            dibeli.textContent = 'Dibeli: ' + angka($('.belanja-input-jumlah', card).value) + ' ' + card.dataset.unit;
            tombol.innerHTML = hasil.sudah_dibeli
                ? '<i class="bi bi-arrow-counterclockwise me-1"></i>Batalkan'
                : '<i class="bi bi-check2 me-1"></i>Tandai Dibeli';
            // Pindahkan hanya setelah server mengonfirmasi perubahan status.
            target.insertBefore(card, target.querySelector('.belanja-kosong'));
            tombol.disabled = false;
            hitungRingkasan();
            pesan(hasil.pesan);
        } catch (e) {
            tombol.disabled = false;
            pesan(e.message, true);
        }
    }

    function resetFormProduk(produk = null) {
        $('#formProdukBelanja').reset();
        $('#produkId').value = produk?.id || '';
        $('#produkNama').value = produk?.nama || '';
        $('#produkJumlah').value = produk?.kuantitas_default ?? '';
        $('#produkSatuan').value = produk?.satuan || '';
        $('#produkHarga').value = produk?.harga_default ?? '';
    }

    function renderMaster() {
        const list = $('#belanjaMasterList');
        list.innerHTML = '';
        cfg.produk.forEach(p => {
            const row = document.createElement('div');
            row.className = 'belanja-master-row';
            const info = document.createElement('div');
            info.className = 'min-w-0';
            const nama = document.createElement('div');
            nama.className = 'fw-semibold';
            nama.textContent = p.nama;
            const meta = document.createElement('div');
            meta.className = 'small text-secondary';
            meta.textContent = angka(p.kuantitas_default) + ' ' + p.satuan + ' · ' + rupiah(p.harga_default);
            info.append(nama, meta);
            const aksi = document.createElement('div');
            aksi.className = 'd-flex gap-1';
            if (Number(p.status_aktif) === 1) {
                const edit = document.createElement('button');
                edit.type = 'button'; edit.className = 'btn btn-sm btn-light border';
                edit.innerHTML = '<i class="bi bi-pencil"></i>'; edit.title = 'Edit';
                edit.addEventListener('click', () => resetFormProduk(p));
                const nonaktif = document.createElement('button');
                nonaktif.type = 'button'; nonaktif.className = 'btn btn-sm btn-outline-danger';
                nonaktif.innerHTML = '<i class="bi bi-x-lg"></i>'; nonaktif.title = 'Nonaktifkan';
                nonaktif.addEventListener('click', () => nonaktifkan(p.id));
                aksi.append(edit, nonaktif);
            } else {
                const badge = document.createElement('span'); badge.className = 'badge text-bg-secondary'; badge.textContent = 'Nonaktif'; aksi.append(badge);
            }
            row.append(info, aksi); list.append(row);
        });
    }

    async function nonaktifkan(id) {
        const konfirmasi = window.Swal ? await Swal.fire({
            icon: 'warning', title: 'Nonaktifkan produk?', text: 'Produk akan dihapus dari daftar periode ini. Riwayat periode sebelumnya tetap tersimpan.',
            showCancelButton: true, confirmButtonText: 'Ya, nonaktifkan', cancelButtonText: 'Batal'
        }) : {isConfirmed: window.confirm('Nonaktifkan produk ini?')};
        if (!konfirmasi.isConfirmed) return;
        try {
            await kirim(cfg.hapusProdukUrl + '/' + id, {periode: cfg.periode});
            pesan('Produk berhasil dinonaktifkan.');
            window.location.reload();
        } catch (e) { pesan(e.message, true); }
    }

    tombolKunci.addEventListener('click', async () => {
        try {
            if (terbuka) {
                await kirim(cfg.kunciUrl);
                terbuka = false;
                aturMode();
                pesan('Daftar belanja dikunci.');
            } else {
                await kirim(cfg.bukaUrl);
                terbuka = true;
                aturMode();
                pesan('Mode pengeditan dibuka.');
            }
        } catch (e) { pesan(e.message, true); }
    });

    document.addEventListener('click', e => {
        const status = e.target.closest('.belanja-tombol-status');
        if (status) { ubahStatus(status); return; }
        const kurang = e.target.closest('.belanja-kurang');
        const tambah = e.target.closest('.belanja-tambah');
        if (kurang || tambah) {
            const card = e.target.closest('.belanja-item');
            const input = $('.belanja-input-jumlah', card);
            input.value = Math.max(0, (Number(input.value) || 0) + (tambah ? 1 : -1));
            hitungItem(card); simpanItem(card);
        }
    });

    document.addEventListener('change', e => {
        if (e.target.matches('.belanja-input-jumlah, .belanja-input-harga')) {
            const card = e.target.closest('.belanja-item');
            hitungItem(card); simpanItem(card);
        }
    });

    $('#belanjaPeriode').addEventListener('change', e => {
        if (e.target.value) window.location.href = window.location.pathname + '?periode=' + encodeURIComponent(e.target.value);
    });

    $('#belanjaTambahProduk').addEventListener('click', () => {
        resetFormProduk();
        if (modal) modal.show();
    });
    $('#belanjaKelolaProduk').addEventListener('click', () => {
        resetFormProduk(); renderMaster();
        if (modal) modal.show();
    });

    $('#formProdukBelanja').addEventListener('submit', async e => {
        e.preventDefault();
        const data = Object.fromEntries(new FormData(e.currentTarget).entries());
        data.periode = cfg.periode;
        try {
            await kirim(cfg.produkUrl, data);
            if (modal) modal.hide();
            window.location.reload();
        } catch (err) { pesan(err.message, true); }
    });

    function aktifkanUrutan(list) {
        if (!window.Sortable) return;
        list._sortable = new Sortable(list, {
            animation: 160, handle: '.belanja-handle', draggable: '.belanja-item',
            filter: '.belanja-kosong', disabled: !terbuka,
            onEnd: async () => {
                const ids = [...$$('.belanja-item', daftarBelum), ...$$('.belanja-item', daftarSudah)].map(x => x.dataset.id);
                try {
                    await kirim(cfg.urutkanUrl, {ids, periode: cfg.periode});
                    pesan('Urutan produk tersimpan.');
                } catch (err) { pesan(err.message, true); }
            }
        });
    }

    aturMode();
    aktifkanUrutan(daftarBelum);
    aktifkanUrutan(daftarSudah);
    $$('.belanja-item').forEach(hitungItem);
    hitungRingkasan();
})();
