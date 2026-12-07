(function () {
    'use strict';

    const konfigurasi = window.ATLAS_AGENDA || {};
    const elemenKalender = document.getElementById('kalender-agenda');
    if (!elemenKalender || typeof FullCalendar === 'undefined') return;

    const daftar = document.getElementById('agenda-daftar');
    const jumlah = document.getElementById('agenda-jumlah');
    const keterangan = document.getElementById('agenda-keterangan-daftar');
    const kataKunci = document.getElementById('agenda-kata-kunci');
    const filterStatus = document.getElementById('agenda-filter-status');
    const tombolRentang = document.getElementById('agenda-mode-rentang');
    const petunjukRentang = document.getElementById('agenda-petunjuk-rentang');
    const labelRentang = document.getElementById('agenda-label-rentang');
    const tombolReset = document.getElementById('agenda-reset-filter');

    let modeRentang = false;
    let tanggalAwalRentang = null;
    let tanggalTerpilih = null;
    let dataKejadian = [];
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

    function aman(teks) {
        return String(teks ?? '').replace(/[&<>"']/g, function (karakter) {
            return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[karakter]);
        });
    }

    function parameterFilter() {
        const parameter = new URLSearchParams();
        if (kataKunci.value.trim()) parameter.set('q', kataKunci.value.trim());
        if (filterStatus.value) parameter.set('status', filterStatus.value);
        return parameter;
    }

    async function ambilKejadian(dari, sampai) {
        const parameter = parameterFilter();
        parameter.set('dari', dari);
        parameter.set('sampai', sampai);
        const respons = await fetch(konfigurasi.urlData + '?' + parameter.toString(), {
            headers: {'Accept': 'application/json'},
            credentials: 'same-origin'
        });
        const hasil = await respons.json();
        if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Data agenda gagal dimuat.');
        return hasil.data || [];
    }

    function muatDaftar(data, deskripsi) {
        dataKejadian = data;
        jumlah.textContent = data.length + ' agenda';
        keterangan.textContent = deskripsi;
        if (!data.length) {
            daftar.innerHTML = '<div class="text-center text-secondary py-5"><i class="bi bi-calendar2-x fs-2 d-block mb-2"></i>Belum ada agenda pada rentang ini.</div>';
            return;
        }

        daftar.innerHTML = data.map(function (item) {
            const tanggal = item.tanggal_mulai || item.tanggal_mulai_asli;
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

    function perbaruiDaftar() {
        if (tanggalTerpilih) {
            muatRentang(tanggalTerpilih, tanggalTerpilih, 'Agenda tanggal ' + formatTanggal(tanggalTerpilih));
            return;
        }
        if (tanggalAwalRentang && modeRentang) {
            labelRentang.textContent = 'Tanggal awal: ' + formatTanggal(tanggalAwalRentang);
            return;
        }
        const awal = tanggalLokal(kalender.view.activeStart);
        const akhir = tanggalLokal(new Date(kalender.view.activeEnd.getTime() - 86400000));
        muatRentang(awal, akhir, 'Agenda pada periode kalender yang sedang ditampilkan');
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
                success(data.map(function (item) {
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
                }));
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
            kalender.removeAllEvents();
            kalender.addEvent({start:awal, end:tambahHari(akhir, 1), display:'background', color:'rgba(50,184,207,.18)'});
            muatRentang(awal, akhir, 'Agenda dari ' + formatTanggal(awal) + ' sampai ' + formatTanggal(akhir));
        },
        eventClick: function (info) {
            const item = info.event.extendedProps;
            tanggalTerpilih = item.tanggal_mulai;
            perbaruiDaftar();
        }
    });

    kalender.render();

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
        filterStatus.value = '';
        petunjukRentang.classList.add('d-none');
        tombolRentang.classList.remove('active');
        kalender.removeAllEvents();
        kalender.refetchEvents();
        perbaruiDaftar();
    });

    function filterBerubah() {
        window.clearTimeout(penundaPencarian);
        penundaPencarian = window.setTimeout(function () {
            kalender.refetchEvents();
            perbaruiDaftar();
        }, 250);
    }

    kataKunci.addEventListener('input', filterBerubah);
    filterStatus.addEventListener('change', filterBerubah);

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modeRentang) {
            modeRentang = false;
            tanggalAwalRentang = null;
            petunjukRentang.classList.add('d-none');
            tombolRentang.classList.remove('active');
            perbaruiDaftar();
        }
    });
})();
