# Matriks Induk Peran dan Hak Akses ATLAS

Status: rancangan kerja untuk pengembangan bertahap. Dokumen ini tidak menjalankan migration, seeder, atau perubahan database.

## 1. Prinsip

- Satu sistem autentikasi dan otorisasi untuk seluruh ATLAS.
- Permission dibatasi berdasarkan workspace HOME atau OFFICE.
- Route dan Controller wajib memeriksa permission; menyembunyikan tombol/menu saja tidak cukup.
- Hak akses tindakan khusus dipisahkan dari CRUD umum.
- Penambahan modul wajib menambahkan permission ke katalog dan pemeriksaan pada endpoint terkait.
- Pengelolaan Core (pengguna, peran, hak akses, workspace, dan pengaturan sistem) khusus PEMILIK.
- ADMIN menerima seluruh permission operasional HOME dan OFFICE yang terdaftar dalam katalog awal.
- PENGGUNA tidak menerima permission otomatis; pemberian hak dilakukan secara eksplisit.
- PEMILIK memiliki akses penuh melalui mekanisme LayananHakAkses yang sudah ada.

## 2. Matriks peran

| Area | PEMILIK | ADMIN | PENGGUNA |
|---|---|---|---|
| HOME - modul operasional | Penuh | Seluruh permission katalog awal | Sesuai permission yang diberikan |
| OFFICE - modul operasional | Penuh | Seluruh permission katalog awal | Sesuai permission yang diberikan |
| Manajemen pengguna | Penuh | Tidak diizinkan | Tidak diizinkan |
| Manajemen peran dan hak akses | Penuh | Tidak diizinkan | Tidak diizinkan |
| Pengaturan Core | Penuh | Tidak diizinkan | Tidak diizinkan |
| Pengaturan akun sendiri | Sesuai fitur akun | Sesuai fitur akun | Sesuai fitur akun |

## 3. Katalog HOME

### 3.1 Sudah tercantum dalam DataHakAksesGranular

| Modul | Kode permission |
|---|---|
| Beranda | `beranda.lihat` |
| Dashboard Saku Baiman | `keuangan.dashboard.lihat` |
| Transaksi | `keuangan.transaksi.lihat`, `tambah`, `ubah`, `hapus`, `batalkan` |
| Kategori dan subkategori | `keuangan.kategori.lihat`, `tambah`, `ubah`, `hapus`, `status` |
| Anggaran | `keuangan.anggaran.lihat`, `ubah` |
| Tabungan | `keuangan.tabungan.lihat`, `tambah`, `ubah`, `hapus` |
| Pemasukan tetap | `keuangan.pemasukan_tetap.lihat`, `tambah`, `ubah`, `hapus`, `terima`, `batalkan_penerimaan` |
| Pengeluaran tetap | `keuangan.pengeluaran_tetap.lihat`, `tambah`, `ubah`, `hapus`, `bayar`, `batalkan_pembayaran` |
| Rekening | `keuangan.rekening.lihat`, `ubah`, `keuangan.rekening.rekonsiliasi.lihat`, `keuangan.rekening.rekonsiliasi.ubah` |
| Penutupan buku | `keuangan.penutupan.lihat`, `tutup`, `buka_kembali` |
| Laporan | `keuangan.laporan.lihat`, `ekspor_pdf`, `ekspor_excel` |
| Daftar Belanja | `belanja.lihat`, `tambah`, `ubah`, `hapus`, `kunci`, `buka_kunci` |
| Rapor Anak | `rapor.lihat`, permission anak/sekolah/kelas/mata_pelajaran/tahun_ajaran/riwayat/nilai, dan `rapor.status` |

### 3.2 Perlu ditambahkan saat modul terkait siap

| Modul | Rancangan kode permission |
|---|---|
| Emas | `keuangan.emas.lihat`, `keuangan.emas.tambah`, `keuangan.emas.ubah`, `keuangan.emas.hapus`, `keuangan.emas.laporan` |
| Rekap publik | Permission admin untuk mengelola konfigurasi rekap; akses publik tetap mengikuti autentikasi/password khusus yang disepakati, bukan dianggap sebagai akses login biasa |

## 4. Katalog OFFICE

### 4.1 Sudah tercantum dalam DataHakAksesGranular

| Modul | Kode permission |
|---|---|
| Beranda | `beranda.lihat` |
| Agenda | `agenda.lihat`, `tambah`, `ubah`, `hapus` |
| Jenis Agenda | `agenda.jenis.lihat`, `tambah`, `ubah`, `hapus` |
| Arsip Agenda | `agenda.arsip.lihat`, `agenda.arsip.pulihkan` |
| Hari Libur | `agenda.hari_libur.lihat` |
| Petugas | `petugas.lihat`, `tambah`, `ubah`, `nonaktifkan` |
| Tugas | `tugas.lihat`, `tambah`, `ubah`, `hapus` |
| Realisasi | `realisasi.lihat`, `catat`, `ubah`, `batal`, `pdf.unduh` |
| Impor DPA/DPPA | `realisasi.impor`, `ekstrak`, `koreksi`, `draft`, `pemeriksaan`, `persetujuan` |
| Arsip DPA/DPPA | `realisasi.arsip.lihat`, `realisasi.arsip.ubah` |
| Riwayat Perubahan | `realisasi.riwayat.lihat` |
| Saving | `saving.lihat`, `saving.kategori.tambah`, `saving.kategori.hapus`, `saving.saldo_awal.ubah`, `saving.transaksi.tambah`, `saving.transaksi.ubah`, `saving.transaksi.hapus`, `saving.penutupan.tutup`, `saving.penutupan.buka_kembali`, `saving.pdf.unduh` |
| Notifikasi | `notifikasi.lihat`, `notifikasi.baca`, `notifikasi.baca_semua` |

### 4.2 Rancangan untuk modul yang belum masuk katalog granular

| Modul | Rancangan kode permission |
|---|---|
| Proyek | `proyek.lihat`, `proyek.tambah`, `proyek.ubah`, `proyek.hapus`, `proyek.status`, `proyek.anggota.kelola` |
| Dokumen | `dokumen.lihat`, `dokumen.unggah`, `dokumen.unduh`, `dokumen.ubah`, `dokumen.hapus`, `dokumen.arsip`, `dokumen.pulihkan` |
| Inventaris | `inventaris.lihat`, `inventaris.tambah`, `inventaris.ubah`, `inventaris.hapus`, `inventaris.mutasi`, `inventaris.pemeliharaan`, `inventaris.laporan` |
| Rincian Tugas | `tugas.rincian.lihat`, `tugas.rincian.tambah`, `tugas.rincian.ubah`, `tugas.rincian.hapus`, `tugas.rincian.urutkan`, `tugas.rincian.progres`, `tugas.rincian.selesaikan` |

Permission modul rencana tidak ditambahkan ke database sebelum modul dan endpoint-nya disepakati serta siap diimplementasikan.

## 5. Pengaturan Core

Pengelolaan berikut tetap khusus PEMILIK dan tidak dicampur dengan katalog permission operasional workspace:

- Manajemen pengguna dan keanggotaan workspace.
- Pengelolaan peran dan penugasan hak akses.
- Pengaturan inti aplikasi.
- Pengelolaan konfigurasi keamanan dan integrasi inti.

Pemeriksaan PEMILIK saat ini dilakukan langsung oleh controller PenggunaController dan PeranHakAksesController. LayananHakAkses juga memberikan akses penuh kepada peran PEMILIK pada workspace yang bersangkutan.

## 6. Catatan penyelarasan sebelum aktivasi

1. Route penyimpanan riwayat Rapor saat ini menggunakan `rapor.nilai.ubah`, sedangkan katalog memiliki `rapor.riwayat.tambah` dan `rapor.riwayat.ubah`. Selaraskan route dan pemeriksaan Controller sebelum aktivasi.
2. Tugas utama dan rincian tugas saat ini berbagi beberapa permission. Pemisahan permission rincian dilakukan saat kebutuhan pembatasan akses disepakati.
3. Permission Proyek pada katalog lama harus ditinjau saat modul Proyek akan diaktifkan; jangan menganggapnya sudah terintegrasi dengan katalog granular.
4. Modul Emas, Dokumen, dan Inventaris belum boleh dianggap sudah memiliki kontrol akses lengkap hanya karena rancangan kode permission tercantum di dokumen ini.
5. Audit final dilakukan setelah modul-modul yang direncanakan selesai dikembangkan.

## 7. Batas operasional

Dokumen ini hanya menjadi acuan rancangan. Tidak ada migration, seeder, perubahan database, atau aktivasi permission yang dilakukan dengan menambahkan dokumen ini.
