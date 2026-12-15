document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('modalAgendaDashboard');
    const isi = document.getElementById('isiDaftarAgendaDashboard');
    const judul = document.getElementById('judulModalAgendaDashboard');
    if (!modal || !isi) return;

    const endpoint = modal.dataset.url;
    const label = {'hari-ini':'Agenda Hari Ini','mendatang':'Agenda 5 Hari Kerja','selesai':'Agenda Selesai'};
    const escapeHtml = (nilai) => String(nilai ?? '').replace(/[&<>"']/g, karakter => ({
        '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'
    }[karakter]));

    document.querySelectorAll('[data-agenda-jenis]').forEach(tombol => {
        tombol.addEventListener('click', async function () {
            const jenis = this.dataset.agendaJenis;
            judul.textContent = label[jenis] || 'Daftar Agenda';
            isi.innerHTML = '<div class="od-empty"><span class="spinner-border spinner-border-sm me-2"></span>Memuat agenda...</div>';
            bootstrap.Modal.getOrCreateInstance(modal).show();
            try {
                const respons = await fetch(endpoint + '/' + encodeURIComponent(jenis), {
                    headers: {'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}
                });
                const hasil = await respons.json();
                if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Daftar agenda gagal dimuat.');
                if (!hasil.data.length) {
                    isi.innerHTML = '<div class="od-empty"><i class="bi bi-calendar2-x fs-3 d-block mb-2"></i>Tidak ada agenda pada kategori ini.</div>';
                    return;
                }
                isi.innerHTML = hasil.data.map(item => {
                    const tanggal = item.tanggal_mulai ? new Date(item.tanggal_mulai + 'T00:00:00').toLocaleDateString('id-ID',{day:'2-digit',month:'long',year:'numeric'}) : '-';
                    const waktu = item.waktu_mulai ? item.waktu_mulai.slice(0,5) + (item.waktu_selesai ? '–' + item.waktu_selesai.slice(0,5) : '') : 'Sepanjang hari';
                    return '<article class="od-agenda-item"><div class="d-flex justify-content-between gap-2"><div class="fw-bold">' + escapeHtml(item.judul_agenda) + '</div><span class="badge text-bg-light">' + escapeHtml(item.status_agenda || 'TERJADWAL') + '</span></div><div class="small od-muted mt-1"><i class="bi bi-calendar3 me-1"></i>' + escapeHtml(tanggal) + ' · ' + escapeHtml(waktu) + '</div><div class="small od-muted">' + escapeHtml(item.nama_jenis || 'Agenda') + '</div></article>';
                }).join('');
            } catch (kesalahan) {
                isi.innerHTML = '<div class="alert alert-danger mb-0">' + escapeHtml(kesalahan.message) + '</div>';
            }
        });
    });
    const modalTugas = document.getElementById('modalTugasDashboard');
    const isiTugas = document.getElementById('isiDaftarTugasDashboard');
    const judulTugas = document.getElementById('judulModalTugasDashboard');
    if (modalTugas && isiTugas) {
        const labelTugas = {aktif:'Tugas Aktif',proses:'Dalam Proses',selesai:'Tugas Selesai',terlambat:'Tugas Terlambat'};
        document.querySelectorAll('[data-tugas-jenis]').forEach(tombol => {
            tombol.addEventListener('click', async function () {
                const jenis = this.dataset.tugasJenis;
                judulTugas.textContent = labelTugas[jenis] || 'Daftar Tugas';
                isiTugas.innerHTML = '<div class="od-empty"><span class="spinner-border spinner-border-sm me-2"></span>Memuat tugas...</div>';
                bootstrap.Modal.getOrCreateInstance(modalTugas).show();
                try {
                    const respons = await fetch(modalTugas.dataset.url + '/' + encodeURIComponent(jenis), {
                        headers: {'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}
                    });
                    const hasil = await respons.json();
                    if (!respons.ok || !hasil.berhasil) throw new Error(hasil.pesan || 'Daftar tugas gagal dimuat.');
                    if (!hasil.data.length) {
                        isiTugas.innerHTML = '<div class="od-empty"><i class="bi bi-clipboard-check fs-3 d-block mb-2"></i>Tidak ada tugas pada kategori ini.</div>';
                        return;
                    }
                    isiTugas.innerHTML = hasil.data.map(item => {
                        const nama = item.nama_item || item.judul_tugas || 'Tugas tanpa judul';
                        const induk = item.judul_tugas && item.nama_item ? item.judul_tugas : '';
                        const petugas = item.nama_petugas || '';
                        const status = item.status || 'AKTIF';
                        const tenggat = item.tenggat_waktu ? new Date(item.tenggat_waktu + 'T00:00:00').toLocaleDateString('id-ID',{day:'2-digit',month:'long',year:'numeric'}) : 'Tanpa tenggat';
                        const progres = Number(item.persentase_progres || 0);
                        return '<article class="od-agenda-item"><div class="d-flex justify-content-between align-items-start gap-2"><div class="fw-bold">' + escapeHtml(nama) + '</div><span class="badge text-bg-light">' + escapeHtml(status.replaceAll('_',' ')) + '</span></div>' +
                            (induk ? '<div class="small od-muted">' + escapeHtml(induk) + '</div>' : '') +
                            '<div class="d-flex flex-wrap gap-3 small od-muted mt-2"><span><i class="bi bi-person me-1"></i>' + escapeHtml(petugas || 'Belum ditugaskan') + '</span><span><i class="bi bi-calendar3 me-1"></i>' + escapeHtml(tenggat) + '</span></div>' +
                            (item.persentase_progres !== undefined ? '<div class="od-progress mt-2"><span style="width:' + Math.max(0,Math.min(100,progres)) + '%"></span></div><div class="small od-muted mt-1">' + progres + '% selesai</div>' : '') + '</article>';
                    }).join('');
                } catch (kesalahan) {
                    isiTugas.innerHTML = '<div class="alert alert-danger mb-0">' + escapeHtml(kesalahan.message) + '</div>';
                }
            });
        });
    }

});