document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    const konfigurasi = window.ATLAS_AGENDA || {};
    const elemenKalender = document.getElementById('kalender-agenda');
    if (!elemenKalender) return;
    if (typeof FullCalendar === 'undefined') {
        elemenKalender.innerHTML = '<div class="alert alert-danger m-3"><i class="bi bi-exclamation-triangle me-2"></i>Komponen kalender belum berhasil dimuat. Pastikan aset FullCalendar tersedia pada public/assets/fullcalendar.</div>';
        const daftarGagal = document.getElementById('agenda-daftar');
        const jumlahGagal = document.getElementById('agenda-jumlah');
        if (daftarGagal) daftarGagal.innerHTML = '<div class="alert alert-warning mb-0">Daftar agenda belum dapat dimuat karena komponen kalender tidak tersedia.</div>';
        if (jumlahGagal) jumlahGagal.textContent = 'Tidak tersedia';
        return;
    }

    const daftar = document.getElementById('agenda-daftar');
    const jumlah = document.getElementById('agenda-jumlah');
    const pagination = document.getElementById('agenda-pagination');
    const paginationInfo = document.getElementById('agenda-pagination-info');
    const tombolSebelumnya = document.getElementById('agenda-halaman-sebelumnya');
    const tombolBerikutnya = document.getElementById('agenda-halaman-berikutnya');
    const keterangan = document.getElementById('agenda-keterangan-daftar');
    const kataKunci = document.getElementById('agenda-kata-kunci');
    const filterTahun = document.getElementById('agenda-filter-tahun');
    const filterTanggalDari = document.getElementById('agenda-filter-tanggal-dari');
    const filterTanggalSampai = document.getElementById('agenda-filter-tanggal-sampai');
    const tabDaftar = document.getElementById('agenda-tab-daftar');
    const filterStatus = document.getElementById('agenda-filter-status');
    const filterJenis = document.getElementById('agenda-filter-jenis');
    const filterPJ = document.getElementById('agenda-filter-pj');
    const filterPeserta = document.getElementById('agenda-filter-peserta');
    const filterPengulangan = document.getElementById('agenda-filter-pengulangan');
    const tombolRentang = document.getElementById('agenda-mode-rentang');
    const petunjukRentang = document.getElementById('agenda-petunjuk-rentang');
    const labelRentang = document.getElementById('agenda-label-rentang');
    const tombolReset = document.getElementById('agenda-reset-filter');
    const tombolBuat = document.getElementById('agenda-buat');
    const formAgenda = document.getElementById('form-agenda');
    const modalAgenda = new bootstrap.Modal(document.getElementById('modal-agenda'));
    const tombolSimpan = document.getElementById('agenda-simpan');
    const modalJudul = document.getElementById('agenda-modal-judul');
    let pilihanFormulir = null;

    let modeRentang = false;
    let tanggalAwalRentang = null;
    let tanggalTerpilih = null;
    let dataKejadian = [];
    let halamanDaftar = 1;
    let kelompokDaftar = 'BERLANGSUNG';
    let totalHalamanDaftar = 1;
    let penundaPencarian = null;

    function tanggalLokal(tanggal) {
        const tahun = tanggal.getFullYear();
        const bulan = String(tanggal.getMonth() + 1).padStart(2, '0');
        const hari = String(tanggal.getDate()).padStart(2, '0');
        return tahun + '-' + bulan + '-' + hari;
    }

    function tambahHari(tanggal, jumlah) {
        const bagian = tanggal.split('-').map(Number);
        const objek = new Date(bagian[0], bagian[1] - 1, bagian[2]);
        objek.setDate(objek.getDate() + jumlah);
        return tanggalLokal(objek);
    }

    function formatTanggal(tanggal) {
        return new Intl.DateTimeFormat('id-ID', {
            weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'
        }).format(new Date(tanggal + 'T00:00:00'));
    }

    async function bacaResponsJSON(respons, konteks) {
        const teks = await respons.text();
        try {
            return JSON.parse(teks);
        } catch (kesalahan) {
            const ringkas = teks.replace(/<[^>]*>/g, ' ').replace(/\\s+/g, ' ').trim().slice(0, 280);
            throw new Error(konteks + ' (HTTP ' + respons.status + '). Server tidak mengirim JSON yang valid.' +
                (ringkas ? ' Respons server: ' + ringkas : ' Respons server kosong.'));
        }
    }

    function aman(teks) {
        return String(teks ?? '').replace(/[&<>"']/g, function (karakter) {
            return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[karakter]);
        });
    }

    function parameterFilter() {
        const parameter = new URLSearchParams();
        if (filterTahun && filterTahun.value && !(filterTanggalDari?.value || filterTanggalSampai?.value)) parameter.set('tahun', filterTahun.value);
        if (filterTanggalDari?.value && filterTanggalSampai?.value) {
            parameter.set('dari', filterTanggalDari.value);
            parameter.set('sampai', filterTanggalSampai.value);
        }
        if (kataKunci.value.trim()) parameter.set('q', kataKunci.value.trim());
        if (filterStatus.value) parameter.set('status', filterStatus.value);
        if (filterJenis.value) parameter.set('jenis_agenda_id', filterJenis.value);
        if (filterPJ.value) parameter.set('penanggung_jawab_id', filterPJ.value);
        if (filterPeserta.value) parameter.set('peserta_id', filterPeserta.value);
        if (filterPengulangan.value) parameter.set('aturan_pengulangan', filterPengulangan.value);
        return parameter;
    }

    async function ambilKejadian(dari, sampai) {
        const parameter = parameterFilter();
        const gunakanRentangTanggal = Boolean(filterTanggalDari?.value && filterTanggalSampai?.value);
        const batasDari = gunakanRentangTanggal ? filterTanggalDari.value : dari;
        const batasSampai = gunakanRentangTanggal ? filterTanggalSampai.value : sampai;
        parameter.set('dari', batasDari > dari ? batasDari : dari);
        parameter.set('sampai', batasSampai < sampai ? batasSampai : sampai);
        const respons = await fetch(konfigurasi.urlData + '?' + parameter.toString(), {
            headers: {'Accept': 'application/json'},
            credentials: 'same-origin'
        });
        const hasil = await bacaResponsJSON(respons, 'Memuat data agenda gagal');
        if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Data agenda gagal dimuat.');
        return hasil.data || [];
    }

    async function ambilHariLibur(dari, sampai) {
        const parameter = new URLSearchParams({start:dari, end:sampai});
        const respons = await fetch(konfigurasi.urlHariLibur + '?' + parameter.toString(), {
            headers: {'Accept':'application/json'},
            credentials: 'same-origin'
        });
        const hasil = await bacaResponsJSON(respons, 'Memuat hari libur gagal');
        if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Hari libur gagal dimuat.');
        return hasil.data || [];
    }

    function muatDaftar(data, deskripsi) {
        dataKejadian = data;
        pagination.classList.add('d-none');
        jumlah.textContent = data.length + ' agenda';
        keterangan.textContent = deskripsi;
        if (!data.length) {
            daftar.innerHTML = '<div class="text-center text-secondary py-5"><i class="bi bi-calendar2-x fs-2 d-block mb-2"></i>Belum ada agenda pada rentang ini.</div>';
            return;
        }

        daftar.innerHTML = data.map(function (item) {
            const tanggal = item.tanggal_mulai || item.tanggal_mulai_asli;
            const idAgenda = item.agenda_id || item.id;
            const objekTanggal = new Date(tanggal + 'T00:00:00');
            const hari = new Intl.DateTimeFormat('id-ID', {day:'2-digit'}).format(objekTanggal);
            const bulan = new Intl.DateTimeFormat('id-ID', {month:'short'}).format(objekTanggal);
            const waktu = item.sepanjang_hari ? 'Sepanjang hari' : ((item.waktu_mulai || '--:--').slice(0,5) + (item.waktu_selesai ? ' – ' + item.waktu_selesai.slice(0,5) : ''));
            const lokasi = item.lokasi ? '<span><i class="bi bi-geo-alt me-1"></i>' + aman(item.lokasi) + '</span>' : '';
            return '<div class="agenda-list-item">' +
                '<div class="agenda-date"><strong>' + hari + '</strong><span>' + aman(bulan) + '</span></div>' +
                '<div class="flex-grow-1 min-w-0">' +
                    '<div class="d-flex flex-wrap align-items-center gap-2">' +
                        '<span class="agenda-list-title">' + aman(item.judul_agenda) + '</span>' +
                        '<span class="agenda-status" data-status="' + aman(item.status_agenda) + '">' + aman((item.status_agenda || 'TERJADWAL').replaceAll('_',' ')) + '</span>' +
                        '<button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" data-detail-agenda="' + aman(idAgenda) + '" data-tanggal-asli="' + aman(item.tanggal_mulai_asli || item.tanggal_mulai) + '" title="Lihat detail agenda" aria-label="Lihat detail agenda"><i class="bi bi-eye"></i></button>' +
                    '</div>' +
                    '<div class="agenda-list-meta"><span><i class="bi bi-clock me-1"></i>' + aman(waktu) + '</span>' +
                    '<span><i class="bi bi-calendar3 me-1"></i>' + aman(formatTanggal(tanggal)) + '</span>' + lokasi + '</div>' +
                '</div></div>';
        }).join('');
    }

    async function muatRentang(dari, sampai, deskripsi) {
        daftar.innerHTML = '<div class="text-center text-secondary py-5"><span class="spinner-border spinner-border-sm me-2"></span>Memuat agenda...</div>';
        try {
            const data = await ambilKejadian(dari, sampai);
            muatDaftar(data, deskripsi);
        } catch (kesalahan) {
            daftar.innerHTML = '<div class="alert alert-danger mb-0">' + aman(kesalahan.message) + '</div>';
            jumlah.textContent = 'Gagal';
        }
    }

    async function muatSemuaAgenda(halaman = 1) {
        halamanDaftar = Math.max(1, halaman);
        daftar.innerHTML = '<div class="text-center text-secondary py-5"><span class="spinner-border spinner-border-sm me-2"></span>Memuat seluruh agenda...</div>';
        try {
            const parameter = parameterFilter();
            parameter.set('kelompok', kelompokDaftar);
            parameter.set('halaman', String(halamanDaftar));
            parameter.set('per_halaman', '20');
            if (filterTanggalDari?.value && filterTanggalSampai?.value) {
                parameter.set('dari', filterTanggalDari.value);
                parameter.set('sampai', filterTanggalSampai.value);
            }
            const respons = await fetch(konfigurasi.urlDaftar + '?' + parameter.toString(), {
                credentials:'same-origin', headers:{'Accept':'application/json'}
            });
            const hasil = await bacaResponsJSON(respons, 'Memuat daftar agenda gagal');
            if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Daftar agenda gagal dimuat.');
            const data = (hasil.data || []).map(item => ({...item, agenda_id:item.id, tanggal_mulai_asli:item.tanggal_mulai}));
            const labelKelompok = kelompokDaftar === 'SELESAI' ? 'Agenda selesai' : (kelompokDaftar === 'DATANG' ? 'Agenda akan datang' : 'Agenda belum selesai, termasuk agenda yang tanggalnya telah lewat');
            muatDaftar(data, labelKelompok + ((filterTanggalDari?.value || filterTanggalSampai?.value) ? ' · Filter tanggal' : ' · Tahun ' + (filterTahun ? filterTahun.value : new Date().getFullYear())));
            const info = hasil.pagination || {};
            totalHalamanDaftar = Math.max(1, Number(info.total_halaman || 1));
            const total = Number(info.total_data || 0);
            paginationInfo.textContent = total ? 'Halaman ' + halamanDaftar + ' dari ' + totalHalamanDaftar + ' · ' + total + ' agenda' : 'Tidak ada agenda';
            tombolSebelumnya.disabled = halamanDaftar <= 1;
            tombolBerikutnya.disabled = halamanDaftar >= totalHalamanDaftar;
            pagination.classList.toggle('d-none', total <= 20);
            jumlah.textContent = total + ' agenda';
        } catch (kesalahan) {
            pagination.classList.add('d-none');
            daftar.innerHTML = '<div class="alert alert-danger mb-0">' + aman(kesalahan.message) + '</div>';
            jumlah.textContent = 'Gagal';
        }
    }

    function perbaruiDaftar() {
        if (tanggalTerpilih) {
            pagination.classList.add('d-none');
            muatRentang(tanggalTerpilih, tanggalTerpilih, 'Agenda tanggal ' + formatTanggal(tanggalTerpilih));
            return;
        }
        if (tanggalAwalRentang && modeRentang) {
            labelRentang.textContent = 'Tanggal awal: ' + formatTanggal(tanggalAwalRentang);
            return;
        }
        muatSemuaAgenda(halamanDaftar);
    }

    const kalender = new FullCalendar.Calendar(elemenKalender, {
        initialView: 'dayGridMonth',
        locale: 'id',
        height: 'auto',
        firstDay: 1,
        dayMaxEvents: 3,
        selectable: false,
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay,listMonth'
        },
        buttonText: {today:'Hari ini', month:'Bulan', week:'Minggu', day:'Hari', list:'Daftar'},
        events: async function (info, success, failure) {
            try {
                const dari = tanggalLokal(info.start);
                const sampai = tanggalLokal(new Date(info.end.getTime() - 86400000));
                const data = await ambilKejadian(dari, sampai);
                let hariLibur = [];
                try {
                    hariLibur = await ambilHariLibur(dari, sampai);
                } catch (kesalahanLibur) {
                    // Kegagalan layanan hari libur tidak boleh menyembunyikan agenda pengguna.
                    console.warn('Data hari libur belum tersedia:', kesalahanLibur.message);
                }
                const eventAgenda = data.map(function (item) {
                    return {
                        id: item.agenda_id + '-' + item.tanggal_mulai_asli,
                        title: item.judul_agenda,
                        start: item.sepanjang_hari ? item.tanggal_mulai : item.tanggal_mulai + (item.waktu_mulai ? 'T' + item.waktu_mulai : ''),
                        end: item.sepanjang_hari ? tambahHari(item.tanggal_selesai, 1) : (item.waktu_selesai ? item.tanggal_selesai + 'T' + item.waktu_selesai : undefined),
                        allDay: !!item.sepanjang_hari,
                        backgroundColor: item.warna || '#2878C7',
                        borderColor: item.warna || '#2878C7',
                        extendedProps: item
                    };
                });
                const eventLibur = hariLibur.map(function (item, indeks) {
                    const nasional = item.jenis_libur === 'LIBUR_NASIONAL';
                    return {
                        id: 'hari-libur-' + item.tanggal_libur + '-' + indeks,
                        title: item.keterangan,
                        start: item.tanggal_libur,
                        allDay: true,
                        backgroundColor: nasional ? '#dc3545' : '#e69a27',
                        borderColor: nasional ? '#dc3545' : '#e69a27',
                        classNames: [nasional ? 'event-libur-nasional' : 'event-cuti-bersama'],
                        extendedProps: {tipe_event:'HARI_LIBUR', jenis_libur:item.jenis_libur, keterangan:item.keterangan}
                    };
                });
                success(eventAgenda.concat(eventLibur));
            } catch (kesalahan) {
                failure(kesalahan);
            }
        },
        datesSet: function () { perbaruiDaftar(); },
        dateClick: function (info) {
            const tanggal = info.dateStr.slice(0,10);
            if (!modeRentang) {
                tanggalTerpilih = tanggal;
                tanggalAwalRentang = null;
                perbaruiDaftar();
                return;
            }
            if (!tanggalAwalRentang) {
                tanggalAwalRentang = tanggal;
                labelRentang.textContent = 'Tanggal awal: ' + formatTanggal(tanggal);
                return;
            }
            let awal = tanggalAwalRentang;
            let akhir = tanggal;
            if (akhir < awal) [awal, akhir] = [akhir, awal];
            tanggalTerpilih = null;
            tanggalAwalRentang = null;
            modeRentang = false;
            petunjukRentang.classList.add('d-none');
            tombolRentang.classList.remove('active');
            kalender.getEventById('agenda-rentang-terpilih')?.remove();
            kalender.addEvent({id:'agenda-rentang-terpilih', start:awal, end:tambahHari(akhir, 1), display:'background', color:'rgba(65,145,220,.28)'});
            pagination.classList.add('d-none');
            muatRentang(awal, akhir, 'Agenda dari ' + formatTanggal(awal) + ' sampai ' + formatTanggal(akhir));
        },
        eventClick: function (info) {
            const item = info.event.extendedProps;
            if (item.tipe_event === 'HARI_LIBUR') {
                const label = item.jenis_libur === 'CUTI_BERSAMA' ? 'Cuti Bersama' : 'Libur Nasional';
                Swal.fire({
                    title: label,
                    text: item.keterangan,
                    icon: 'info',
                    confirmButtonText: 'Tutup'
                });
                return;
            }
            bukaDetailAgenda(Number(item.agenda_id), item.tanggal_mulai_asli, item);
        }
    });

    async function muatPilihanFormulir() {
        const respons = await fetch(konfigurasi.urlFormulir, {credentials:'same-origin', headers:{'Accept':'application/json'}});
        const hasil = await bacaResponsJSON(respons, 'Memproses permintaan agenda gagal');
        if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Pilihan formulir gagal dimuat.');
        pilihanFormulir = hasil.data;
        const isiOpsi = (data, label, nilai) => data.map(x => '<option value="' + aman(x[nilai]) + '">' + aman(x[label]) + '</option>').join('');
        document.getElementById('agenda-jenis').innerHTML = '<option value="">Tanpa jenis</option>' + isiOpsi(pilihanFormulir.jenis, 'nama_jenis', 'id');
        document.getElementById('agenda-pj').innerHTML = '<option value="">Belum ditentukan</option>' + isiOpsi(pilihanFormulir.pengguna, 'nama_lengkap', 'id');
        document.getElementById('agenda-peserta').innerHTML = isiOpsi(pilihanFormulir.pengguna, 'nama_lengkap', 'id');
        document.getElementById('agenda-tugas').innerHTML = isiOpsi(pilihanFormulir.tugas, 'judul_tugas', 'id');

        filterJenis.innerHTML = '<option value="">Semua jenis</option>' + isiOpsi(pilihanFormulir.jenis, 'nama_jenis', 'id');
        const opsiPengguna = isiOpsi(pilihanFormulir.pengguna, 'nama_lengkap', 'id');
        filterPJ.innerHTML = '<option value="">Semua penanggung jawab</option>' + opsiPengguna;
        filterPeserta.innerHTML = '<option value="">Semua peserta</option>' + opsiPengguna;
    }

    function resetFormAgenda() {
        formAgenda.reset();
        document.getElementById('agenda-id').value = '';
        formAgenda.querySelector('[name=interval_pengulangan]').value = 1;
        formAgenda.querySelector('[name=tanggal_mulai]').value = tanggalLokal(new Date());
        formAgenda.querySelector('[name=tanggal_selesai]').value = tanggalLokal(new Date());
    }

    function isiPilihan(selector, values) {
        const el = document.querySelector(selector);
        const set = new Set((values || []).map(x => String(x)));
        Array.from(el.options).forEach(o => { o.selected = set.has(o.value); });
    }


    /**
     * Mengubah satu kejadian atau memisahkan rangkaian mulai kejadian terpilih.
     * Tanggal asli tetap dikirim sebagai kunci kejadian, meskipun tanggal baru digeser.
     */
    async function dialogUbahKejadian(id, tanggalAsli, agenda, kejadian, termasukBerikutnya) {
        const tanggalMulai = (kejadian && kejadian.tanggal_mulai) || tanggalAsli;
        const tanggalSelesai = (kejadian && kejadian.tanggal_selesai) || tanggalMulai;
        const waktuMulai = (kejadian && kejadian.waktu_mulai) || agenda.waktu_mulai || '';
        const waktuSelesai = (kejadian && kejadian.waktu_selesai) || agenda.waktu_selesai || '';
        const status = (kejadian && (kejadian.status_kejadian || kejadian.status_agenda)) || agenda.status_agenda || 'TERJADWAL';

        const html = '<div class="text-start">' +
            '<div class="alert alert-info small">Tanggal efektif: <strong>' + aman(formatTanggal(tanggalAsli)) + '</strong>. ' +
            (termasukBerikutnya ? 'Perubahan berlaku untuk kejadian ini dan seluruh jadwal setelahnya. Jadwal sebelumnya tetap dipertahankan.' : 'Perubahan hanya berlaku pada kejadian yang dipilih.') + '</div>' +
            '<div class="row g-3">' +
            '<div class="col-6"><label class="form-label">Tanggal Mulai</label><input type="date" class="form-control" id="ubah-kejadian-mulai" value="' + aman(tanggalMulai) + '"></div>' +
            '<div class="col-6"><label class="form-label">Tanggal Selesai</label><input type="date" class="form-control" id="ubah-kejadian-selesai" value="' + aman(tanggalSelesai) + '"></div>' +
            '<div class="col-6"><label class="form-label">Waktu Mulai</label><input type="time" class="form-control" id="ubah-kejadian-waktu-mulai" value="' + aman(waktuMulai) + '"></div>' +
            '<div class="col-6"><label class="form-label">Waktu Selesai</label><input type="time" class="form-control" id="ubah-kejadian-waktu-selesai" value="' + aman(waktuSelesai) + '"></div>' +
            (!termasukBerikutnya ? '<div class="col-12"><label class="form-label">Status Kejadian</label><select class="form-select" id="ubah-kejadian-status">' +
                ['TERJADWAL','BERLANGSUNG','SELESAI','DITUNDA','DIBATALKAN'].map(x => '<option value="' + x + '"' + (x === status ? ' selected' : '') + '>' + x.replaceAll('_',' ') + '</option>').join('') +
                '</select></div>' : '') +
            '</div></div>';

        const konfirmasi = await Swal.fire({
            title: termasukBerikutnya ? 'Ubah kejadian dan berikutnya' : 'Ubah satu kejadian',
            html: html,
            width: 620,
            showCancelButton: true,
            confirmButtonText: 'Simpan Perubahan',
            cancelButtonText: 'Batal',
            reverseButtons: true,
            focusConfirm: false,
            preConfirm: function () {
                const mulai = document.getElementById('ubah-kejadian-mulai').value;
                const selesai = document.getElementById('ubah-kejadian-selesai').value;
                if (!mulai || !selesai) {
                    Swal.showValidationMessage('Tanggal mulai dan selesai wajib diisi.');
                    return false;
                }
                if (selesai < mulai) {
                    Swal.showValidationMessage('Tanggal selesai tidak boleh sebelum tanggal mulai.');
                    return false;
                }
                return {
                    tanggal_mulai: mulai,
                    tanggal_selesai: selesai,
                    waktu_mulai: document.getElementById('ubah-kejadian-waktu-mulai').value,
                    waktu_selesai: document.getElementById('ubah-kejadian-waktu-selesai').value,
                    status_kejadian: !termasukBerikutnya ? document.getElementById('ubah-kejadian-status').value : null
                };
            }
        });
        if (!konfirmasi.isConfirmed) return;

        const fd = new FormData();
        const token = formAgenda.querySelector('input[type=hidden]');
        fd.append(token.name, token.value);
        fd.append('tanggal_mulai_asli', tanggalAsli);
        fd.append('tanggal_mulai', konfirmasi.value.tanggal_mulai);
        fd.append('tanggal_selesai', konfirmasi.value.tanggal_selesai);
        fd.append('waktu_mulai', konfirmasi.value.waktu_mulai);
        fd.append('waktu_selesai', konfirmasi.value.waktu_selesai);
        if (!termasukBerikutnya) fd.append('status_kejadian', konfirmasi.value.status_kejadian);

        try {
            const url = konfigurasi.urlDetail + '/' + id + (termasukBerikutnya ? '/berikutnya' : '/kejadian');
            const respons = await fetch(url, {
                method:'POST', body:fd, credentials:'same-origin',
                headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}
            });
            const hasil = await bacaResponsJSON(respons, 'Menyimpan perubahan kejadian gagal');
            if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Perubahan kejadian gagal disimpan.');
            kalender.refetchEvents();
            perbaruiDaftar();
            Swal.fire({toast:true,position:'top-end',icon:'success',title:hasil.pesan,showConfirmButton:false,timer:2000});
        } catch (kesalahan) {
            Swal.fire('Gagal menyimpan perubahan', kesalahan.message, 'error');
        }
    }

    async function bukaDetailAgenda(id, tanggalAsli = '', kejadian = null) {
        try {
            if (!pilihanFormulir) await muatPilihanFormulir();
            const respons = await fetch(konfigurasi.urlDetail + '/' + id, {credentials:'same-origin', headers:{'Accept':'application/json'}});
            const hasil = await respons.json();
            if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Detail agenda gagal dimuat.');
            const a = hasil.data;
            const html = '<div class="text-start">' +
                '<div class="mb-2"><span class="badge text-bg-light">' + aman(a.nama_jenis || 'Tanpa jenis') + '</span> <span class="badge text-bg-secondary">' + aman(a.status_agenda) + '</span></div>' +
                '<h5>' + aman(a.judul_agenda) + '</h5><p class="text-secondary">' + aman(a.deskripsi || 'Tidak ada deskripsi.') + '</p>' +
                '<div class="small mb-2"><i class="bi bi-calendar3 me-2"></i>' + aman(a.tanggal_mulai) + ' – ' + aman(a.tanggal_selesai) + '</div>' +
                '<div class="small mb-2"><i class="bi bi-clock me-2"></i>' + aman(a.sepanjang_hari ? 'Sepanjang hari' : (a.waktu_mulai || '-') + ' – ' + (a.waktu_selesai || '-')) + '</div>' +
                '<div class="small mb-2"><i class="bi bi-geo-alt me-2"></i>' + aman(a.lokasi || 'Lokasi belum ditentukan') + '</div>' +
                '<div class="small mb-2"><strong>Penanggung jawab:</strong> ' + aman((pilihanFormulir.pengguna.find(p => Number(p.id) === Number(a.penanggung_jawab_id)) || {}).nama_lengkap || 'Belum ditentukan') + '</div>' +
                '<div class="small mb-2"><strong>Peserta:</strong> ' + aman((a.peserta || []).map(p => p.nama_lengkap).join(', ') || 'Belum ada peserta') + '</div>' +
                (tanggalAsli ? '<div class="alert alert-light border small mt-3 mb-2">Kejadian yang dipilih: <strong>' + aman(formatTanggal(tanggalAsli)) + '</strong></div>' +
                    '<div class="d-flex flex-wrap gap-2">' +
                    '<button type="button" class="btn btn-sm btn-outline-primary" id="agenda-ubah-kejadian"><i class="bi bi-pencil me-1"></i>Ubah kejadian ini</button>' +
                    (a.aturan_pengulangan !== 'TIDAK' && tanggalAsli > a.tanggal_mulai ? '<button type="button" class="btn btn-sm btn-primary" id="agenda-ubah-berikutnya"><i class="bi bi-calendar2-week me-1"></i>Ubah kejadian ini dan berikutnya</button>' : '') +
                    '<button type="button" class="btn btn-sm btn-outline-danger" id="agenda-batalkan-kejadian"><i class="bi bi-calendar-x me-1"></i>Batalkan kejadian ini</button></div>' : '') +
                '<hr><strong class="small">Riwayat terbaru</strong>' +
                ((a.riwayat || []).slice(0,10).map(r => '<div class="small border-bottom py-2"><div class="fw-semibold">' + aman(r.jenis_aktivitas) + '</div>' + (r.tanggal_mulai_asli ? '<div class="text-primary">Kejadian: ' + aman(formatTanggal(r.tanggal_mulai_asli)) + '</div>' : '') + '<div class="text-secondary">' + aman(r.nama_lengkap || 'Pengguna') + ' · ' + aman(r.dibuat_pada) + '</div></div>').join('') || '<div class="small text-secondary py-2">Belum ada riwayat.</div>') +
                '</div>';
            const hasilDialog = await Swal.fire({
                title:'Detail Agenda', html, width:700, showCancelButton:true,
                confirmButtonText:'Ubah Agenda', cancelButtonText:'Tutup',
                showDenyButton: a.status_agenda !== 'SELESAI', denyButtonText:'Tandai Selesai',
                customClass:{popup:'rounded-4',confirmButton:'rounded-3',cancelButton:'rounded-3',denyButton:'rounded-3'},
                didOpen: function () {
                    const tombolBatal = document.getElementById('agenda-batalkan-kejadian');
                    if (tombolBatal) tombolBatal.addEventListener('click', function () {
                        Swal.close();
                        batalkanKejadian(id, tanggalAsli);
                    });
                    const tombolUbahKejadian = document.getElementById('agenda-ubah-kejadian');
                    if (tombolUbahKejadian) tombolUbahKejadian.addEventListener('click', function () {
                        Swal.close();
                        dialogUbahKejadian(id, tanggalAsli, a, kejadian, false);
                    });
                    const tombolUbahBerikutnya = document.getElementById('agenda-ubah-berikutnya');
                    if (tombolUbahBerikutnya) tombolUbahBerikutnya.addEventListener('click', function () {
                        Swal.close();
                        dialogUbahKejadian(id, tanggalAsli, a, kejadian, true);
                    });
                }
            });
            if (hasilDialog.isConfirmed) bukaEditAgenda(a);
            if (hasilDialog.isDenied) {
                const konfirmasi = await Swal.fire({
                    title:'Tandai agenda selesai?',
                    text:'Agenda akan masuk ke tab Selesai dan tetap tersimpan. Agenda tidak dihapus atau dipindahkan ke arsip.',
                    icon:'question', showCancelButton:true,
                    confirmButtonText:'Ya, tandai selesai', cancelButtonText:'Batal'
                });
                if (konfirmasi.isConfirmed) {
                    const fd = new FormData();
                    const token = formAgenda.querySelector('input[type=hidden]');
                    fd.append(token.name, token.value);
                    const responsSelesai = await fetch(konfigurasi.urlDetail + '/' + id + '/selesai', {
                        method:'POST', body:fd, credentials:'same-origin',
                        headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}
                    });
                    const hasilSelesai = await bacaResponsJSON(responsSelesai, 'Menandai agenda selesai gagal');
                    if (!responsSelesai.ok || !hasilSelesai.berhasil) throw new Error(hasilSelesai.pesan || 'Agenda gagal ditandai selesai.');
                    kalender.refetchEvents();
                    perbaruiDaftar();
                    Swal.fire({toast:true,position:'top-end',icon:'success',title:hasilSelesai.pesan,showConfirmButton:false,timer:1800});
                }
            }
        } catch (e) { Swal.fire('Gagal', e.message, 'error'); }
    }

    async function batalkanKejadian(id, tanggalAsli) {
        try {
            const konfirmasi = await Swal.fire({
                title:'Batalkan kejadian ini?',
                text:'Hanya kejadian pada tanggal yang dipilih yang dibatalkan. Jadwal lain dalam rangkaian tetap berlaku.',
                input:'textarea',
                inputLabel:'Alasan pembatalan',
                inputPlaceholder:'Tuliskan alasan pembatalan...',
                inputAttributes:{'aria-label':'Alasan pembatalan'},
                showCancelButton:true,
                confirmButtonText:'Ya, batalkan kejadian',
                cancelButtonText:'Kembali',
                confirmButtonColor:'#dc3545',
                inputValidator:(nilai) => !nilai.trim() ? 'Alasan pembatalan wajib diisi.' : undefined
            });
            if (!konfirmasi.isConfirmed) return;
            const fd = new FormData();
            const token = formAgenda.querySelector('input[type=hidden]');
            fd.append(token.name, token.value);
            fd.append('tanggal_mulai_asli', tanggalAsli);
            fd.append('dibatalkan', '1');
            fd.append('alasan_perubahan', konfirmasi.value);
            const respons = await fetch(konfigurasi.urlDetail + '/' + id + '/kejadian', {
                method:'POST', body:fd, credentials:'same-origin',
                headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}
            });
            const hasil = await bacaResponsJSON(respons, 'Membatalkan kejadian agenda gagal');
            if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Kejadian gagal dibatalkan.');
            kalender.refetchEvents();
            perbaruiDaftar();
            Swal.fire({toast:true,position:'top-end',icon:'success',title:hasil.pesan,showConfirmButton:false,timer:1800});
        } catch (kesalahan) {
            Swal.fire('Gagal membatalkan kejadian', kesalahan.message, 'error');
        }
    }

    function bukaEditAgenda(a) {
        resetFormAgenda();
        modalJudul.textContent = 'Ubah Seluruh Rangkaian';
        document.getElementById('agenda-id').value = a.id;
        ['judul_agenda','deskripsi','tanggal_mulai','tanggal_selesai','waktu_mulai','waktu_selesai','lokasi','penanggung_jawab_id','sepanjang_hari','aturan_pengulangan','interval_pengulangan','tanggal_akhir_pengulangan','jumlah_pengulangan','catatan_internal'].forEach(n => {
            const el = formAgenda.elements[n];
            if (!el) return;
            if (n === 'sepanjang_hari') el.checked = Number(a[n]) === 1;
            else if (a[n] !== undefined && a[n] !== null) el.value = a[n];
        });
        formAgenda.elements.jenis_agenda_id.value = a.jenis_agenda_id || '';
        isiPilihan('#agenda-peserta', (a.peserta || []).map(p => p.pengguna_id));
        isiPilihan('#agenda-tugas', (a.tugas || []).map(t => t.id));
        isiPilihan('#agenda-pengingat', (a.pengingat || []).map(p => p.menit_sebelum));
        tombolSimpan.textContent = 'Simpan Perubahan';
        modalAgenda.show();
    }

    tombolBuat.addEventListener('click', async function () {
        try {
            if (!pilihanFormulir) await muatPilihanFormulir();
            resetFormAgenda();
            modalJudul.textContent = 'Tambah Agenda';
            tombolSimpan.textContent = 'Simpan Agenda';
            modalAgenda.show();
        } catch (e) { Swal.fire('Gagal memuat formulir', e.message, 'error'); }
    });

    formAgenda.addEventListener('submit', async function (event) {
        event.preventDefault();
        tombolSimpan.disabled = true;
        tombolSimpan.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...';
        try {
            if (!pilihanFormulir) await muatPilihanFormulir();
            const id = document.getElementById('agenda-id').value;
            const url = id ? konfigurasi.urlDetail + '/' + id + '/ubah' : konfigurasi.urlSimpan;
            const respons = await fetch(url, {method:'POST', body:new FormData(formAgenda), credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}});
            const hasil = await respons.json();
            if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Agenda gagal disimpan.');
            modalAgenda.hide();
            kalender.refetchEvents();
            perbaruiDaftar();
            Swal.fire({toast:true,position:'top-end',icon:'success',title:hasil.pesan,showConfirmButton:false,timer:1800});
        } catch (e) { Swal.fire('Gagal menyimpan agenda', e.message, 'error'); }
        finally {
            tombolSimpan.disabled = false;
            tombolSimpan.textContent = document.getElementById('agenda-id').value ? 'Simpan Perubahan' : 'Simpan Agenda';
        }
    });

    daftar.addEventListener('click', function (event) {
        const tombol = event.target.closest('[data-detail-agenda]');
        if (tombol) {
            const kejadian = dataKejadian.find(item =>
                Number(item.agenda_id || item.id) === Number(tombol.dataset.detailAgenda) &&
                String(item.tanggal_mulai_asli || item.tanggal_mulai) === String(tombol.dataset.tanggalAsli || '')
            ) || null;
            bukaDetailAgenda(Number(tombol.dataset.detailAgenda), tombol.dataset.tanggalAsli || '', kejadian);
        }
    });

    kalender.render();
    muatPilihanFormulir().catch(function (kesalahan) {
        console.warn('Pilihan filter agenda belum dapat dimuat:', kesalahan.message);
    });

    tabDaftar.addEventListener('click', function (event) {
        const tombol = event.target.closest('[data-kelompok]');
        if (!tombol) return;
        kelompokDaftar = tombol.dataset.kelompok;
        tabDaftar.querySelectorAll('[data-kelompok]').forEach(t => t.classList.toggle('active', t === tombol));
        halamanDaftar = 1;
        perbaruiDaftar();
    });

    tombolSebelumnya.addEventListener('click', function () {
        if (halamanDaftar > 1) muatSemuaAgenda(halamanDaftar - 1);
    });
    tombolBerikutnya.addEventListener('click', function () {
        if (halamanDaftar < totalHalamanDaftar) muatSemuaAgenda(halamanDaftar + 1);
    });

    tombolRentang.addEventListener('click', function () {
        modeRentang = !modeRentang;
        tanggalAwalRentang = null;
        tanggalTerpilih = null;
        petunjukRentang.classList.toggle('d-none', !modeRentang);
        tombolRentang.classList.toggle('active', modeRentang);
        labelRentang.textContent = modeRentang ? 'Silakan klik tanggal awal.' : '';
        if (!modeRentang) perbaruiDaftar();
    });

    tombolReset.addEventListener('click', function () {
        tanggalTerpilih = null;
        tanggalAwalRentang = null;
        modeRentang = false;
        kataKunci.value = '';
        if (filterTahun) {
            filterTahun.value = String(new Date().getFullYear());
            kalender.gotoDate(new Date());
        }
        kelompokDaftar = 'BERLANGSUNG';
        tabDaftar.querySelectorAll('[data-kelompok]').forEach(t => t.classList.toggle('active', t.dataset.kelompok === kelompokDaftar));
        filterStatus.value = '';
        halamanDaftar = 1;
        filterJenis.value = '';
        filterPJ.value = '';
        filterPeserta.value = '';
        filterPengulangan.value = '';
        if (filterTanggalDari) filterTanggalDari.value = '';
        if (filterTanggalSampai) filterTanggalSampai.value = '';
        petunjukRentang.classList.add('d-none');
        tombolRentang.classList.remove('active');
        kalender.getEventById('agenda-rentang-terpilih')?.remove();
        kalender.refetchEvents();
        perbaruiDaftar();
    });

    function filterBerubah() {
        window.clearTimeout(penundaPencarian);
        halamanDaftar = 1;
        penundaPencarian = window.setTimeout(function () {
            kalender.refetchEvents();
            perbaruiDaftar();
        }, 250);
    }

    kataKunci.addEventListener('input', filterBerubah);
    [filterStatus, filterJenis, filterPJ, filterPeserta, filterPengulangan, filterTanggalDari, filterTanggalSampai].forEach(function (filter) {
        filter.addEventListener('change', filterBerubah);
    });
    if (filterTahun) {
        filterTahun.addEventListener('change', function () {
            const tahunDipilih = Number(filterTahun.value);
            if (tahunDipilih !== null && tahunDipilih >= 1900 && tahunDipilih <= 2200) {
                tanggalTerpilih = null;
                tanggalAwalRentang = null;
                kalender.gotoDate(new Date(tahunDipilih, 0, 1));
            }
            filterBerubah();
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modeRentang) {
            modeRentang = false;
            tanggalAwalRentang = null;
            petunjukRentang.classList.add('d-none');
            tombolRentang.classList.remove('active');
            perbaruiDaftar();
        }
    });
});
