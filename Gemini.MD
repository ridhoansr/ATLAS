# DOKUMENTASI TEKNIS ATLAS
## Adaptive Task, Life & Activity System

**Jenis Dokumen:** Dokumentasi Teknis Developer  
**Versi Dokumen:** 1.0  
**Tanggal Pembaruan:** 15 Desember 2026  
**Status:** Dokumentasi Pengembangan

---

# 1. IDENTITAS DAN TUJUAN APLIKASI

## 1.1 Identitas Aplikasi

ATLAS merupakan singkatan dari **Adaptive Task, Life & Activity System**, yaitu platform asisten digital terpadu untuk mengelola kehidupan pribadi, rumah tangga, dan pekerjaan kantor.

ATLAS dirancang menggunakan konsep:

**One Platform, Two Workspaces, Multiple Modules.**

Artinya, seluruh fungsi aplikasi berjalan dalam satu platform, menggunakan satu sistem inti, satu autentikasi, dan satu database dengan pembagian dua workspace utama.

## 1.2 Tujuan Aplikasi

ATLAS bertujuan untuk:

1. Mengintegrasikan pengelolaan kebutuhan pribadi, rumah tangga, dan pekerjaan kantor.
2. Menyediakan sistem pengelolaan data yang terpusat.
3. Mempermudah pengelolaan agenda, tugas, keuangan, dan administrasi.
4. Menyediakan sistem hak akses berdasarkan peran pengguna dan workspace.
5. Memungkinkan pengembangan modul baru tanpa harus membangun ulang sistem inti.
6. Menyediakan aplikasi yang responsif dan mendukung penggunaan melalui perangkat mobile.
7. Menjaga keamanan, konsistensi, dan integritas data.

## 1.3 Struktur Workspace

### HOME

Workspace HOME digunakan untuk mengelola kebutuhan pribadi dan rumah tangga.

Modul yang dikembangkan atau direncanakan:

- Dashboard HOME.
- Saku Baiman.
- Transaksi keuangan.
- Anggaran dan pagu.
- Tabungan.
- Emas.
- Rekening.
- Pemasukan tetap.
- Pengeluaran tetap.
- Daftar belanja.
- Saving.
- Agenda pribadi.
- Tugas pribadi.

### OFFICE

Workspace OFFICE digunakan untuk mengelola pekerjaan dan administrasi kantor.

Modul yang dikembangkan atau direncanakan:

- Dashboard OFFICE.
- Agenda kantor.
- Tugas kantor.
- Petugas.
- Jenis agenda.
- Realisasi keuangan.
- Import DPA.
- Arsip DPA.
- Rapor Anak.
- Dokumen dan arsip.
- Inventaris.
- Pengembangan modul administrasi lainnya.

**Catatan arsitektur:** HOME dan OFFICE bukan aplikasi atau Core yang terpisah. Keduanya merupakan workspace yang menggunakan satu ATLAS Core.

---

# 2. TECHNOLOGY STACK

## 2.1 Teknologi Utama

| Komponen | Teknologi |
|---|---|
| Backend Framework | CodeIgniter 4 |
| Bahasa Pemrograman Backend | PHP 8.5 |
| Database | MySQL / MariaDB |
| Admin Template | AdminLTE 4 |
| CSS Framework | Bootstrap 5 |
| Frontend | HTML5, CSS3, JavaScript |
| AJAX | Fetch API |
| Database Migration | CodeIgniter Migration |
| Notifikasi | Bootstrap Toast |
| Dialog Konfirmasi | SweetAlert2 |
| Kalender | FullCalendar |
| Drag and Drop | SortableJS |
| PDF | Dompdf |
| PWA | Web App Manifest dan Service Worker |
| Web Push | Minishlink Web Push |
| Local Development | XAMPP |
| Web Server Lokal | Apache |
| Database Server Lokal | MariaDB |

## 2.2 Versi dan Kompatibilitas

Berdasarkan konfigurasi dependensi yang pernah diperiksa:

- CodeIgniter 4 menggunakan seri 4.7.x.
- Konfigurasi Composer mencantumkan PHP `^8.2`.
- Dompdf menggunakan seri `^3.1`.
- Minishlink Web Push menggunakan versi `11.0`.

Walaupun lingkungan pengembangan ditargetkan menggunakan PHP 8.5, batas versi PHP pada konfigurasi dependensi perlu diperiksa dan disesuaikan apabila diperlukan.

Jangan mengubah framework atau teknologi utama tanpa persetujuan.

## 2.3 Lingkungan Pengembangan

Konfigurasi lingkungan lokal:

| Komponen | Konfigurasi |
|---|---|
| Sistem Operasi | Windows |
| Web Server | XAMPP |
| Direktori Proyek | `C:/xampp/htdocs/ATLAS` |
| Database | `db_atlas` |
| Framework | CodeIgniter 4 |
| PHP | 8.5 |
| Database Server | MariaDB |

---

# 3. ARSITEKTUR APLIKASI

## 3.1 Arsitektur Umum

ATLAS menggunakan satu Core dengan beberapa modul yang terintegrasi.

Komponen utama:

1. Authentication System.
2. User Management.
3. Workspace Management.
4. Role-Based Access Control.
5. Notification System.
6. API dan AJAX Handler.
7. Application Settings.
8. Activity Logging.
9. Modul HOME.
10. Modul OFFICE.

## 3.2 Prinsip Arsitektur

Ketentuan pengembangan:

- Satu instalasi CodeIgniter 4.
- Satu database.
- Satu sistem autentikasi.
- Satu sistem otorisasi.
- Satu sistem notifikasi.
- Satu pengelolaan pengguna.
- Satu pengaturan aplikasi.
- Modul dipisahkan berdasarkan tanggung jawab.
- Integrasi antarmodul menggunakan Service atau API.
- Data dipisahkan berdasarkan pengguna dan workspace sesuai kebutuhan.

Penambahan modul baru tidak boleh mengharuskan perubahan keseluruhan sistem.

## 3.3 Alur Autentikasi

Alur umum:

1. Pengguna membuka aplikasi.
2. Sistem menampilkan halaman login.
3. Pengguna memasukkan username dan password.
4. Sistem memvalidasi kredensial.
5. Sistem membuat session pengguna.
6. Sistem memeriksa workspace dan hak akses.
7. Pengguna diarahkan ke dashboard workspace.
8. Setiap request berikutnya diperiksa melalui filter autentikasi dan otorisasi.

## 3.4 Role dan Hak Akses

Peran utama yang digunakan:

| Peran | Keterangan |
|---|---|
| PEMILIK | Pemilik aplikasi dengan hak akses penuh |
| ADMIN | Administrator dengan hak akses berdasarkan pengaturan |
| PENGGUNA | Pengguna dengan hak akses sesuai penugasan |

Sistem hak akses menggunakan pendekatan berbasis:

- Pengguna.
- Workspace.
- Peran.
- Hak akses.
- Relasi peran dan hak akses.

Hak akses harus diperiksa pada backend, bukan hanya dengan menyembunyikan menu pada frontend.

---

# 4. STRUKTUR FOLDER DAN FUNGSI FILE UTAMA

Struktur berikut menggambarkan organisasi kode aplikasi berdasarkan pola CodeIgniter 4 dan modul ATLAS.

```text
ATLAS/
│
├── app/
│   ├── Config/
│   │   ├── App.php
│   │   ├── Autoload.php
│   │   ├── Database.php
│   │   ├── Filters.php
│   │   ├── Routes.php
│   │   └── ...
│   │
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── PenggunaController.php
│   │   ├── WorkspaceController.php
│   │   ├── PeranHakAksesController.php
│   │   ├── PengaturanController.php
│   │   ├── AgendaController.php
│   │   ├── TugasController.php
│   │   ├── SavingController.php
│   │   ├── RealisasiKeuanganController.php
│   │   └── ...
│   │
│   ├── Database/
│   │   ├── Migrations/
│   │   └── Seeds/
│   │
│   ├── Filters/
│   │   ├── AutentikasiFilter.php
│   │   ├── WorkspaceFilter.php
│   │   └── IzinFilter.php
│   │
│   ├── Libraries/
│   │   └── LayananHakAkses.php
│   │
│   ├── Models/
│   │   ├── PenggunaModel.php
│   │   ├── WorkspaceModel.php
│   │   ├── HakAksesModel.php
│   │   └── ...
│   │
│   ├── Services/
│   │   └── ...
│   │
│   └── Views/
│       ├── auth/
│       └── atlas/
│           ├── layout.php
│           ├── dashboard/
│           ├── pengguna/
│           ├── peran/
│           ├── pengaturan/
│           ├── agenda/
│           ├── tugas/
│           ├── keuangan/
│           ├── saving/
│           └── ...
│
├── public/
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   ├── img/
│   │   ├── adminlte/
│   │   └── ...
│   ├── manifest.json
│   ├── service-worker.js
│   └── index.php
│
├── writable/
│   ├── cache/
│   ├── logs/
│   ├── session/
│   └── uploads/
│
├── tests/
│
├── vendor/
│
├── .env
├── composer.json
└── spark
```

**Catatan:** Struktur di atas merupakan gambaran organisasi proyek, bukan pernyataan bahwa seluruh file dan folder tersebut sudah tersedia atau seluruh fungsinya telah selesai. Pemeriksaan langsung terhadap direktori proyek diperlukan untuk memastikan kondisi aktual.

## 4.1 Folder Config

Lokasi: `app/Config/`

Fungsi:

- Konfigurasi aplikasi.
- Konfigurasi database.
- Konfigurasi routing.
- Registrasi filter.
- Konfigurasi session.
- Pengaturan keamanan.

File penting:

| File | Fungsi |
|---|---|
| `App.php` | Konfigurasi dasar aplikasi |
| `Database.php` | Koneksi database |
| `Routes.php` | Definisi URL dan endpoint |
| `Filters.php` | Registrasi filter aplikasi |

## 4.2 Folder Controllers

Lokasi: `app/Controllers/`

Controller bertugas menangani request dari pengguna dan menghubungkannya dengan Model, Service, serta View.

Controller yang menjadi bagian dari pengembangan:

| Controller | Fungsi |
|---|---|
| `AuthController.php` | Login dan logout |
| `DashboardController.php` | Dashboard utama |
| `PenggunaController.php` | Pengelolaan pengguna |
| `WorkspaceController.php` | Pengelolaan workspace |
| `PeranHakAksesController.php` | Pengelolaan peran dan hak akses |
| `AgendaController.php` | Pengelolaan agenda |
| `TugasController.php` | Pengelolaan tugas |
| `SavingController.php` | Pengelolaan Saving |
| `RealisasiKeuanganController.php` | Pengelolaan realisasi keuangan |
| `RekeningKeuanganController.php` | Pengelolaan rekening Saku Baiman |
| `TabunganKeuanganController.php` | Pengelolaan tabungan Saku Baiman |

## 4.3 Folder Models

Lokasi: `app/Models/`

Model bertanggung jawab atas:

- Interaksi dengan database.
- Pengambilan data.
- Penyimpanan data.
- Pembaruan data.
- Penghapusan data.
- Relasi data.
- Validasi aturan data pada tingkat model jika diperlukan.

Controller tidak boleh menjadi tempat penumpukan query database yang kompleks.

## 4.4 Folder Filters

Lokasi: `app/Filters/`

| File | Fungsi |
|---|---|
| `AutentikasiFilter.php` | Memastikan pengguna telah login |
| `WorkspaceFilter.php` | Memastikan akses sesuai workspace |
| `IzinFilter.php` | Memeriksa hak akses pengguna |

Filter harus diterapkan pada endpoint yang memerlukan autentikasi dan otorisasi.

## 4.5 Folder Libraries

Lokasi: `app/Libraries/`

Berisi fungsi atau layanan pendukung yang dapat digunakan oleh beberapa bagian aplikasi.

File penting:

`LayananHakAkses.php`

Fungsi:

- Memeriksa hak akses.
- Mengelola pemeriksaan peran.
- Memastikan pengguna memiliki izin terhadap suatu tindakan.
- Mendukung pemeriksaan akses berdasarkan workspace.

## 4.6 Folder Database

Lokasi:

- `app/Database/Migrations/`
- `app/Database/Seeds/`

Migrations digunakan untuk membuat dan mengubah struktur database.

Seeds digunakan untuk mengisi data awal seperti:

- Peran pengguna.
- Workspace.
- Hak akses.
- Data master.
- Konfigurasi awal.

Perubahan database harus menggunakan migration dan tidak dilakukan secara langsung tanpa rancangan serta persetujuan.

## 4.7 Folder Views

Lokasi: `app/Views/`

View bertanggung jawab atas tampilan antarmuka.

View utama:

- `atlas/layout.php`: layout utama ATLAS.
- `atlas/dashboard/`: dashboard.
- `atlas/pengguna/`: pengelolaan pengguna.
- `atlas/peran/`: pengelolaan peran dan hak akses.
- Folder modul HOME.
- Folder modul OFFICE.

Setiap modul sebaiknya memiliki folder View sendiri.

## 4.8 Folder Public

Lokasi: `public/`

Berisi aset frontend:

- CSS.
- JavaScript.
- Gambar.
- Ikon.
- AdminLTE.
- Manifest PWA.
- Service Worker.

CSS dan JavaScript modul sebaiknya dipisahkan berdasarkan modul agar mudah dipelihara.

---

# 5. DATABASE DAN SKEMA DATA

## 5.1 Prinsip Database

ATLAS menggunakan satu database utama.

Nama database pengembangan:

`db_atlas`

Ketentuan:

1. Seluruh modul menggunakan database yang sama.
2. Tabel dipisahkan berdasarkan fungsi modul.
3. Setiap tabel memiliki primary key.
4. Relasi menggunakan foreign key jika sesuai.
5. Indeks digunakan untuk kolom yang sering dicari.
6. Operasi multi-tabel menggunakan transaksi database.
7. Data historis tidak boleh berubah tanpa prosedur yang disetujui.
8. Perubahan struktur dilakukan melalui migration CI4.

## 5.2 Tabel Core ATLAS

Tabel inti yang telah menjadi bagian dari rancangan:

| Tabel | Fungsi |
|---|---|
| `pengguna` | Menyimpan akun pengguna |
| `workspace` | Menyimpan daftar workspace |
| `peran` | Menyimpan peran pengguna |
| `pengguna_workspace` | Relasi pengguna dengan workspace |
| `pengaturan_aplikasi` | Menyimpan pengaturan aplikasi |
| `hak_akses` | Master hak akses |
| `peran_hak_akses` | Relasi peran dan hak akses |

## 5.3 Tabel Agenda dan Tugas

Tabel yang berkaitan dengan modul agenda dan tugas mencakup:

- Agenda.
- Jenis agenda.
- Hari libur.
- Tugas.
- Subtugas atau item tugas.
- Petugas.
- Relasi petugas dan tugas jika diperlukan.
- Notifikasi.

Nama dan kolom aktual setiap tabel perlu disesuaikan dengan migration yang tersedia.

## 5.4 Tabel Realisasi Keuangan

Modul realisasi keuangan mencakup kebutuhan data:

- Data DPA.
- Rincian DPA.
- Komponen anggaran.
- Data realisasi.
- Arsip.
- Riwayat perubahan atau audit.

Import DPA harus menjaga konsistensi data dan tidak boleh menimpa data yang sudah tersimpan tanpa validasi.

## 5.5 Tabel Saving

Modul Saving merupakan pencatatan keuangan berdasarkan kategori.

Kebutuhan data meliputi:

- Kategori Saving.
- Saldo awal.
- Transaksi masuk.
- Transaksi keluar.
- Periode.
- Tutup buku.
- Arsip.
- Keterangan transaksi.

Fitur utama:

- Saldo per kategori.
- Saldo gabungan.
- Filter tanggal.
- Pencarian keterangan.
- Cetak laporan PDF.
- Tutup buku dan arsip periode.

**Catatan:** Nama tabel dan struktur kolom aktual harus diperiksa dari migration serta database yang sedang digunakan. Jangan membuat asumsi nama tabel ketika melakukan perubahan.

## 5.6 Tabel Saku Baiman

Saku Baiman merupakan sumber migrasi modul keuangan HOME.

Beberapa tabel legacy yang telah menjadi bagian dari pembahasan integrasi:

| Tabel | Fungsi |
|---|---|
| `categories` | Kategori transaksi |
| `subcategories` | Subkategori transaksi |
| `transactions` | Transaksi pemasukan dan pengeluaran |
| `transaction_items` | Detail transaksi |
| `budgets` | Anggaran atau pagu |
| `savings_movements` | Pergerakan tabungan |
| `recurring_incomes` | Pemasukan tetap |
| `recurring_expenses` | Pengeluaran tetap |
| `ft_accounts` | Data rekening |
| `ft_real_storage_locations` | Lokasi penyimpanan saldo riil |
| `reconciliations` | Data rekonsiliasi |
| `reconciliation_details` | Detail rekonsiliasi |
| `book_closings` | Data tutup buku |
| `audit_logs` | Log aktivitas |

Nama tabel di atas mengikuti nama legacy yang pernah dibahas. Jangan mengubah nama atau struktur tabel tersebut tanpa pemeriksaan dan persetujuan.

## 5.7 Data Session Penting

Variabel session yang digunakan dalam pembahasan aplikasi:

| Variabel | Fungsi |
|---|---|
| `pengguna_id` | ID pengguna yang sedang login |
| `nama_lengkap` | Nama lengkap pengguna |
| `nama_pengguna` | Username |
| `email` | Email pengguna |
| `workspace_id` | ID workspace aktif |
| `workspace_kode` | Kode workspace aktif |
| `workspace_nama` | Nama workspace aktif |

Session harus divalidasi pada setiap request yang memerlukan autentikasi.

## 5.8 CSRF

Untuk request AJAX, token CSRF harus dikelola dengan benar.

Ketentuan:

- Token tersedia pada halaman.
- Fetch API mengirim token sesuai konfigurasi CI4.
- Backend memvalidasi token.
- Jika respons memberikan token terbaru, frontend memperbarui token.
- Kegagalan validasi harus ditangani sebagai error.

---

# 6. MODUL DAN FITUR APLIKASI

## 6.1 Core ATLAS

Fungsi utama:

- Login dan logout.
- Pengelolaan pengguna.
- Pengelolaan workspace.
- Pengelolaan peran.
- Pengelolaan hak akses.
- Pengaturan aplikasi.
- Dashboard.
- Notifikasi.

## 6.2 Modul Agenda

Fitur yang dirancang atau dikembangkan:

- Tambah agenda.
- Edit agenda.
- Hapus agenda.
- Agenda berulang harian.
- Agenda berulang mingguan.
- Agenda berulang bulanan.
- Agenda berulang tahunan.
- Pemilihan rentang tanggal.
- Tampilan kalender.
- Hari libur nasional.
- Cuti bersama.
- Sabtu dan Minggu ditandai sebagai hari libur.

Sumber API hari libur yang pernah digunakan:

`https://app.opica.id/api-libur/api?year=2026`

Zona waktu yang disepakati:

`Asia/Makassar`

Perlu diperhatikan bahwa konfigurasi zona waktu pada seluruh bagian aplikasi harus konsisten.

## 6.3 Modul Tugas

Fitur:

- Tambah tugas.
- Edit tugas.
- Hapus tugas.
- Pengaturan status.
- Persentase penyelesaian 0–100%.
- Sub-item atau subtugas.
- Pengelolaan petugas.
- Drag and drop untuk pengurutan.
- AJAX untuk operasi dinamis.

## 6.4 Modul Realisasi Keuangan

Fitur yang dibahas:

- Import DPA PDF.
- Pengolahan data DPA.
- Data komponen dan rincian.
- Input realisasi.
- Pengelolaan arsip.
- Tampilan input menyerupai lembar kerja Excel.

Import PDF memerlukan pemeriksaan hasil ekstraksi sebelum data disimpan.

## 6.5 Modul Saving

Fitur:

- Pengelolaan kategori.
- Input saldo awal setiap kategori.
- Pencatatan transaksi.
- Tanggal transaksi.
- Saldo per kategori.
- Saldo gabungan.
- Filter tanggal.
- Pencarian keterangan.
- Tutup buku.
- Arsip periode.
- Cetak PDF per kategori.
- Ringkasan dashboard dalam laporan.

## 6.6 Modul Saku Baiman

Saku Baiman diintegrasikan sebagai modul keuangan HOME.

Fitur yang harus dipertahankan:

- Transaksi pemasukan.
- Transaksi pengeluaran.
- Kategori.
- Subkategori.
- Anggaran dan pagu.
- Tabungan.
- Emas.
- Pemasukan tetap.
- Pengeluaran tetap.
- Rekening.
- Rekonsiliasi.
- Tutup buku.
- Daftar belanja.
- Dashboard.
- Laporan.
- Ekspor Excel.
- Ekspor PDF.
- Log aktivitas.

### Emas

Data yang dikelola:

- Jenis emas: Logam Mulia atau Perhiasan.
- Merek.
- Berat dalam gram.
- Tanggal pembelian.
- Harga pembelian total per item.
- Keterangan opsional.

### Rekening

Fitur:

- Pengelolaan field rekening.
- Pencatatan saldo aplikasi.
- Pencatatan saldo riil.
- Rekonsiliasi.
- Simpan otomatis melalui AJAX.

Perbaikan terakhir pada tombol tambah field dan mekanisme penyimpanan otomatis telah dikonfirmasi berjalan oleh pengguna.

---

# 7. STANDAR AJAX DAN RESPONS BACKEND

## 7.1 Penggunaan Fetch API

Operasi berikut harus menggunakan Fetch API jika memungkinkan:

- Create.
- Read.
- Update.
- Delete.
- Pencarian.
- Filter.
- Pagination.
- Detail data.
- Perubahan status.
- Pembaruan tabel.
- Pembaruan dashboard.
- Simpan otomatis.

Tujuannya adalah menghindari reload seluruh halaman.

## 7.2 Format Respons JSON

Respons backend harus konsisten.

Contoh respons sukses:

```json
{
    "status": "success",
    "message": "Data berhasil disimpan.",
    "data": {},
    "csrf_hash": "token-terbaru"
}
```

Contoh respons gagal:

```json
{
    "status": "error",
    "message": "Data gagal disimpan.",
    "errors": {}
}
```

Format aktual dapat menyesuaikan kebutuhan endpoint, tetapi pola respons harus konsisten.

## 7.3 Penanganan Frontend

Setiap operasi AJAX wajib memperhatikan:

1. Loading indicator.
2. Validasi input.
3. Penanganan respons sukses.
4. Penanganan respons gagal.
5. Penanganan error jaringan.
6. Pembaruan data pada halaman.
7. Pembaruan token CSRF jika diperlukan.
8. Pencegahan pengiriman ganda.

Pesan sukses hanya ditampilkan jika backend benar-benar mengembalikan keberhasilan.

---

# 8. STANDAR UI/UX

## 8.1 Identitas Visual

ATLAS harus memiliki tampilan:

- Estetis.
- Futuristik.
- Modern.
- Profesional.
- Minimalis.
- Responsif.
- Mobile-first.

AdminLTE 4 menjadi fondasi layout, sedangkan Bootstrap 5 digunakan untuk komponen antarmuka.

## 8.2 Konsistensi Tampilan

Ketentuan:

- Gunakan warna yang konsisten.
- Gunakan tipografi yang seragam.
- Gunakan ikon yang konsisten.
- Gunakan jarak antar elemen secara proporsional.
- Hindari dashboard terlalu padat.
- Pastikan teks tidak keluar dari komponen.
- Pastikan tombol memiliki fungsi yang jelas.
- Pastikan tabel dapat digunakan pada layar kecil.
- HOME dan OFFICE boleh memiliki aksen warna berbeda tetapi tetap satu identitas ATLAS.

## 8.3 Notifikasi dan Dialog

Gunakan:

- Bootstrap Toast untuk notifikasi.
- Message Box untuk informasi dan validasi.
- SweetAlert2 atau komponen konfirmasi yang disepakati.

Semua pesan menggunakan Bahasa Indonesia.

Jangan menggunakan `alert()` atau `confirm()` bawaan browser untuk interaksi normal.

Tindakan penting seperti penghapusan dan pembatalan harus meminta konfirmasi.

---

# 9. ROLE-BASED ACCESS CONTROL (RBAC)

## 9.1 Prinsip

Hak akses harus diperiksa pada backend.

Menyembunyikan menu saja tidak cukup untuk mengamankan endpoint.

Setiap endpoint harus memeriksa:

- Status login.
- Workspace aktif.
- Peran pengguna.
- Hak akses terhadap modul.
- Hak akses terhadap tindakan.

## 9.2 Contoh Hak Akses

Contoh struktur kode hak akses:

```text
agenda.lihat
agenda.tambah
agenda.ubah
agenda.hapus

tugas.lihat
tugas.tambah
tugas.ubah
tugas.hapus

keuangan.lihat
keuangan.tambah
keuangan.ubah
keuangan.hapus

saving.lihat
saving.tambah
saving.ubah
saving.hapus
```

Kode tersebut merupakan contoh penamaan, bukan daftar final seluruh hak akses yang sudah diterapkan.

## 9.3 Catatan Audit Hak Akses

Hal yang masih perlu diperhatikan:

1. Hak akses Saku Baiman perlu dibuat lebih granular.
2. Hak akses transaksi, anggaran, tabungan, emas, rekening, dan tutup buku perlu dipisahkan.
3. Hak akses ekspor laporan perlu diperiksa.
4. Endpoint notifikasi perlu dipastikan hanya menampilkan data yang berhak dilihat pengguna.
5. Penugasan peran aktual perlu diperiksa langsung pada database.
6. Pengujian harus dilakukan menggunakan akun dengan peran berbeda.

---

# 10. KEAMANAN APLIKASI

ATLAS wajib menerapkan:

1. Password hashing.
2. CSRF protection.
3. Validasi input frontend dan backend.
4. Proteksi SQL Injection.
5. Proteksi XSS.
6. Session security.
7. Role-based access control.
8. Validasi hak akses setiap endpoint.
9. Pengamanan API.
10. Validasi upload file.
11. Audit aktivitas penting.
12. Pembatasan akses file sensitif.
13. Pengamanan konfigurasi aplikasi.

File `.env`, password, API key, secret key, dan kredensial tidak boleh ditempatkan pada direktori publik.

---

# 11. PWA

ATLAS dirancang mendukung Progressive Web App.

Komponen yang diperlukan:

- Web App Manifest.
- Service Worker.
- Ikon aplikasi.
- Splash screen.
- Start URL.
- Scope.
- Cache strategy.
- Pengelolaan pembaruan aplikasi.

ATLAS dapat memiliki beberapa entry point PWA dalam satu domain, misalnya:

- ATLAS utama.
- Saku Baiman.
- ATLAS Task.

Setiap entry point harus memiliki manifest dan scope yang sesuai agar tidak saling mengganggu.

Status implementasi PWA perlu diperiksa langsung pada aplikasi sebelum dinyatakan selesai.

---

# 12. FITUR BELUM SELESAI DAN DAFTAR PEMERIKSAAN

Daftar berikut merupakan backlog berdasarkan pembahasan dan temuan sebelumnya. Status aktual harus diverifikasi kembali pada kode dan lingkungan pengembangan.

## 12.1 Core dan Hak Akses

- [ ] Audit menyeluruh hak akses seluruh modul.
- [ ] Pemisahan hak akses Saku Baiman secara granular.
- [ ] Verifikasi hak akses setiap endpoint.
- [ ] Pengujian akun PEMILIK, ADMIN, dan PENGGUNA.
- [ ] Verifikasi pembatasan data berdasarkan workspace.
- [ ] Verifikasi pembatasan data notifikasi berdasarkan pengguna.

## 12.2 Modul Saku Baiman

- [ ] Audit seluruh route modul keuangan.
- [ ] Verifikasi route pemasukan tetap.
- [ ] Verifikasi route pengeluaran tetap.
- [ ] Audit method `isPeriodClosed()` pada `TabunganKeuanganController`.
- [ ] Verifikasi seluruh proses tambah, edit, dan hapus tabungan.
- [ ] Verifikasi struktur tabel subkategori.
- [ ] Verifikasi mekanisme tutup buku.
- [ ] Verifikasi rekonsiliasi rekening.
- [ ] Verifikasi ekspor laporan.
- [ ] Uji regresi setelah integrasi ke ATLAS.

Beberapa masalah yang pernah muncul:

- `Call to undefined method App\Controllers\TabunganKeuanganController::isPeriodClosed()`.
- `Can't find a route for 'POST: pemasukan-tetap/simpan'`.
- Tabel `ft_subcategories` tidak ditemukan pada salah satu kondisi pengembangan.
- Ketidaksesuaian prefix route dan URL form.
- Masalah pagination dan penyimpanan data pada modul Saving.

Temuan tersebut merupakan riwayat masalah yang perlu diverifikasi. Jangan menganggap seluruhnya masih terjadi atau sudah selesai tanpa pengujian.

## 12.3 Modul Saving

- [ ] Verifikasi tabel periode.
- [ ] Verifikasi saldo awal.
- [ ] Verifikasi saldo per kategori.
- [ ] Verifikasi saldo gabungan.
- [ ] Verifikasi penyimpanan baris melalui AJAX.
- [ ] Verifikasi pagination admin dan publik.
- [ ] Verifikasi tutup buku.
- [ ] Verifikasi arsip periode.
- [ ] Verifikasi hasil PDF.

## 12.4 Modul Realisasi Keuangan

- [ ] Uji import PDF DPA.
- [ ] Uji validasi hasil ekstraksi.
- [ ] Uji penyimpanan data.
- [ ] Uji input realisasi.
- [ ] Uji perubahan dan penghapusan data.
- [ ] Uji arsip.
- [ ] Uji integritas data antarperiode.

## 12.5 Modul Agenda dan Tugas

- [ ] Uji agenda berulang.
- [ ] Uji hari libur nasional.
- [ ] Uji cuti bersama.
- [ ] Uji konsistensi zona waktu.
- [ ] Uji subtugas.
- [ ] Uji drag and drop.
- [ ] Uji pembaruan status dan persentase.

## 12.6 PWA dan Notifikasi

- [ ] Verifikasi manifest.
- [ ] Verifikasi Service Worker.
- [ ] Uji instalasi PWA.
- [ ] Uji cache.
- [ ] Uji notifikasi.
- [ ] Uji pembaruan aplikasi.
- [ ] Uji scope setiap entry point PWA.

## 12.7 Konfigurasi dan Dokumentasi

- [ ] Verifikasi konfigurasi PHP 8.5.
- [ ] Verifikasi seluruh dependensi.
- [ ] Verifikasi zona waktu `Asia/Makassar`.
- [ ] Perbarui dokumentasi README.
- [ ] Lengkapi dokumentasi database.
- [ ] Lengkapi dokumentasi route.
- [ ] Lengkapi dokumentasi API.
- [ ] Lengkapi dokumentasi hak akses.

## 12.8 Catatan Teknis Tambahan

Beberapa hal yang pernah ditemukan dan perlu diperiksa:

1. Konfigurasi Composer masih mencantumkan batas PHP `^8.2`, sementara target lingkungan adalah PHP 8.5.
2. Seeder awal pernah menggunakan `Asia/Jakarta`, sedangkan keputusan proyek adalah `Asia/Makassar`.
3. Terdapat dua migration dengan nomor urutan `000006` pada tanggal yang sama. Identitas dan urutan migration perlu diverifikasi.
4. Ketersediaan Poppler `pdftotext` perlu diperiksa apabila digunakan untuk ekstraksi PDF.
5. Beberapa fitur pernah mengalami error akibat route, method controller, dan struktur tabel yang tidak sinkron.

---

# 13. ATURAN CODING YANG DISEPAKATI

## 13.1 Aturan Arsitektur

- ATLAS Core harus berupa proyek CodeIgniter 4 baru.
- Tidak menggunakan Core Saku Baiman sebagai fondasi.
- Satu Core untuk seluruh modul.
- Satu database.
- Satu sistem autentikasi dan otorisasi.
- HOME dan OFFICE adalah workspace.
- Modul harus bersifat modular.
- Integrasi antarmodul menggunakan Service atau API.

## 13.2 Aturan Database

- Database menggunakan MySQL/MariaDB.
- Nama database, tabel, dan kolom baru menggunakan Bahasa Indonesia.
- Struktur database dirancang sebelum implementasi.
- Perubahan struktur menggunakan migration CI4.
- Gunakan primary key dan foreign key.
- Gunakan indeks sesuai kebutuhan.
- Operasi multi-tabel menggunakan transaksi.
- Jangan mengubah data historis secara sembarangan.
- Jangan menghapus tabel atau kolom tanpa persetujuan.

## 13.3 Aturan Controller, Model, dan Service

- Controller menangani request dan response.
- Model menangani interaksi database.
- Service menangani business logic yang digunakan bersama atau cukup kompleks.
- View hanya menangani tampilan.
- Hindari query kompleks menumpuk di Controller.
- Hindari duplikasi fungsi.
- Pisahkan tanggung jawab setiap file.

## 13.4 Aturan Bahasa

Gunakan Bahasa Indonesia untuk:

- Label antarmuka.
- Pesan validasi.
- Pesan notifikasi.
- Komentar kode untuk logika penting.
- Dokumentasi.
- Nama tabel dan kolom baru.

Nama class dan fungsi bawaan framework tetap mengikuti konvensi aslinya.

## 13.5 Aturan AJAX

- Gunakan Fetch API.
- Gunakan JSON sebagai respons backend.
- Terapkan validasi frontend dan backend.
- Terapkan CSRF.
- Tampilkan loading indicator.
- Tangani error jaringan dan server.
- Perbarui tampilan setelah backend berhasil.
- Jangan menampilkan pesan sukses sebelum backend menyatakan berhasil.

## 13.6 Aturan UI/UX

- AdminLTE 4 sebagai fondasi.
- Bootstrap 5 untuk komponen.
- Desain modern, profesional, futuristik, dan minimalis.
- Mobile-first dan responsif.
- Gunakan ikon secara konsisten.
- Hindari tampilan terlalu padat.
- Hindari elemen keluar dari batas komponen.
- Pertahankan identitas visual ATLAS.
- Pertahankan UI asli Saku Baiman selama proses integrasi, kecuali perubahan telah disetujui.

## 13.7 Aturan Notifikasi

- Gunakan Bootstrap Toast.
- Gunakan Message Box.
- Gunakan SweetAlert2 atau komponen konfirmasi yang disepakati.
- Semua pesan menggunakan Bahasa Indonesia.
- Penghapusan dan tindakan penting harus memiliki konfirmasi.
- Jangan menggunakan `alert()` dan `confirm()` bawaan browser untuk interaksi normal.

## 13.8 Aturan Keamanan

- Password wajib di-hash.
- Terapkan CSRF.
- Validasi input.
- Cegah SQL Injection.
- Cegah XSS.
- Amankan session.
- Terapkan RBAC.
- Periksa hak akses setiap endpoint.
- Validasi upload.
- Catat aktivitas penting.

## 13.9 Aturan Pengembangan dan Perubahan

1. Jangan mulai coding sebelum spesifikasi dan rancangan disetujui.
2. Jangan mengubah kode berjalan tanpa persetujuan.
3. Jangan mengubah database tanpa rancangan dan persetujuan.
4. Jangan menghapus fitur di luar ruang lingkup.
5. Jangan mengganti teknologi utama tanpa persetujuan.
6. Jika spesifikasi tidak jelas, tanyakan terlebih dahulu.
7. Analisis penyebab bug sebelum memperbaikinya.
8. Setiap revisi harus menyebutkan lokasi file dan penjelasan perubahan.
9. Jangan memberikan kode parsial tanpa petunjuk pemasangan.
10. Setiap tahap harus dapat ditinjau dan diuji sebelum melanjutkan.
11. Jangan membuat ZIP sebelum diminta.
12. Jangan mengubah hosting produksi tanpa persetujuan.
13. Jangan menjalankan migration atau cronjob pada server tanpa persetujuan.

## 13.10 Aturan Migrasi Saku Baiman

Saku Baiman merupakan sumber migrasi modul keuangan HOME.

Sebelum migrasi:

1. Lakukan backup.
2. Audit kode.
3. Petakan struktur database.
4. Petakan business logic.
5. Uji perhitungan.
6. Pastikan data historis terjaga.
7. Lakukan pengujian migrasi.
8. Minta persetujuan sebelum perubahan pada aplikasi berjalan.

Data historis, transaksi, saldo, anggaran, dan perhitungan tidak boleh berubah.

Jangan menghapus atau mengubah aplikasi Saku Baiman yang berjalan sebelum ATLAS siap dan migrasi disetujui.

---

# 14. STANDAR PENGUJIAN

Setiap modul wajib diuji sebelum dinyatakan selesai.

## 14.1 Pengujian Fungsional

- [ ] Tambah data.
- [ ] Tampilkan data.
- [ ] Edit data.
- [ ] Hapus data.
- [ ] Pencarian.
- [ ] Filter.
- [ ] Pagination.
- [ ] Detail data.
- [ ] Perubahan status.
- [ ] Perhitungan data.

## 14.2 Pengujian Backend

- [ ] Validasi input.
- [ ] Respons JSON.
- [ ] Penanganan error.
- [ ] Integritas database.
- [ ] Transaksi database.
- [ ] Pemeriksaan CSRF.
- [ ] Pemeriksaan autentikasi.
- [ ] Pemeriksaan hak akses.

## 14.3 Pengujian Frontend

- [ ] Tombol berfungsi.
- [ ] Form berjalan.
- [ ] AJAX berjalan.
- [ ] Loading indicator tampil.
- [ ] Notifikasi tampil.
- [ ] Dialog konfirmasi berfungsi.
- [ ] Tabel diperbarui tanpa reload penuh.
- [ ] Tampilan desktop.
- [ ] Tampilan mobile.

## 14.4 Pengujian Regresi

Setelah perbaikan bug, pastikan fitur lain yang berkaitan tidak ikut rusak.

Pengujian regresi terutama diperlukan pada:

- Transaksi keuangan.
- Tabungan.
- Rekening.
- Rekonsiliasi.
- Tutup buku.
- Saving.
- Hak akses.
- Agenda.
- Tugas.

---

# 15. PRINSIP FINAL PENGEMBANGAN

ATLAS dikembangkan secara bertahap dengan mengutamakan:

1. Integritas data.
2. Keamanan.
3. Stabilitas.
4. Konsistensi arsitektur.
5. Kualitas kode.
6. UI/UX.
7. Kemudahan pemeliharaan.
8. Dokumentasi.
9. Pengujian.

Setiap perubahan harus dapat ditinjau, diuji, dan dipahami sebelum melanjutkan ke tahap berikutnya.

**Prinsip utama: Jangan melakukan perubahan sepihak yang dapat merusak sistem, mengubah data historis, menghilangkan fitur, atau menyimpang dari spesifikasi yang telah disepakati.**
