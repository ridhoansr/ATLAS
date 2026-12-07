# Integrasi Hari Libur Nasional ATLAS

## Sumber data

ATLAS mengambil data libur nasional dan cuti bersama dari API OPICA:

`https://app.opica.id/api-libur/api?year=YYYY`

Properti respons yang digunakan:
- `status`: harus bernilai `success`.
- `count`: harus sama dengan jumlah elemen pada `data`.
- `data[].holiday_date`: tanggal dalam format `YYYY-MM-DD`.
- `data[].description`: nama/keterangan hari libur.
- `data[].holiday_type`: `libur_nasional` atau `cuti_bersama`.

## Instalasi database

Setelah perubahan ditarik ke lingkungan lokal, tinjau migration baru:

`app/Database/Migrations/2026-12-07-000006_BuatTabelHariLibur.php`

Migration membuat tabel:
- `hari_libur_nasional`
- `riwayat_sinkronisasi_libur`

Jalankan migration hanya setelah backup database dan persetujuan pemilik sistem:

```bash
php spark migrate
```

## Sinkronisasi manual

Perintah CLI:

```bash
php spark atlas:sinkronisasi-hari-libur
```

Perintah mengambil tahun berjalan dan tahun berikutnya. Perintah ini belum dijalankan otomatis oleh ATLAS; administrator harus menguji secara manual terlebih dahulu setelah migration diterapkan.

## Cronjob cPanel

Setelah pengujian manual berhasil, tambahkan cronjob harian pukul 02.00:

```cron
0 2 * * * cd /home/USERNAME/ATLAS && php spark atlas:sinkronisasi-hari-libur
```

Ganti `/home/USERNAME/ATLAS` dengan lokasi proyek yang benar pada hosting. Pastikan zona waktu cron/PHP server sesuai dengan waktu 02.00 yang dikehendaki. Jangan mengaktifkan cron sebelum migration dan uji sinkronisasi manual berhasil.

## Endpoint kalender internal

`GET /office/agenda/hari-libur?start=YYYY-MM-DD&end=YYYY-MM-DD`

Endpoint memerlukan autentikasi, workspace OFFICE, dan izin `agenda.lihat`. Parameter tanggal bersifat inklusif dan rentang maksimal 371 hari.

## Aturan keamanan sinkronisasi

- Respons HTTP selain 200 ditolak.
- JSON harus valid dan `status` harus `success`.
- Nilai `count` harus sesuai jumlah elemen.
- Tanggal harus valid dan berada pada tahun yang diminta.
- Jenis hanya menerima `libur_nasional` dan `cuti_bersama`.
- Data diproses per tahun dalam transaksi database.
- Jika API gagal atau respons tidak valid, data tersimpan tidak dihapus.
- Data yang tidak lagi diterbitkan API dinonaktifkan, bukan dihapus permanen.
- Data yang sama tidak dibuat berulang; data yang diterbitkan kembali akan diaktifkan kembali.
- Setiap percobaan sinkronisasi dicatat pada `riwayat_sinkronisasi_libur`.

## Pengujian setelah instalasi

1. Jalankan migration setelah backup.
2. Jalankan perintah sinkronisasi manual.
3. Periksa data dan riwayat sinkronisasi di MySQL.
4. Buka Agenda OFFICE dan periksa tampilan libur nasional serta cuti bersama.
5. Uji kondisi API gagal dan pastikan data lama tetap tersedia.
6. Setelah semua pengujian berhasil, aktifkan cronjob cPanel.
