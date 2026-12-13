# Platform Simulasi CAT CPNS & SKB PLP Ahli Pertama

Aplikasi web simulasi ujian **Computer Assisted Test (CAT)** untuk persiapan seleksi CPNS formasi **Pranata Laboratorium Pendidikan (PLP) Ahli Pertama** di lingkungan **Kementerian Pendidikan Tinggi, Sains, dan Teknologi (Politeknik Negeri Samarinda)**. Aplikasi dibuat dengan Laravel 13 dan menggunakan SQLite sebagai database lokal.

## Ringkasan fitur

- **Simulasi SKD**: 110 soal (TWK 30, TIU 35, TKP 45), 100 menit, dengan passing grade BKN (TWK ≥ 65, TIU ≥ 80, TKP ≥ 166).
- **Simulasi SKB PLP Ahli Pertama**: 100 soal, 90 menit, mencakup kompetensi PLP, pengelolaan dan keselamatan laboratorium, perangkat dan jaringan, serta tata kelola pendidikan vokasi.
- **Latihan fokus**: latihan TWK, TIU, TKP, atau SKB dengan jumlah soal dan durasi yang dapat dipilih.
- **Pengacakan soal anti-duplikasi**: soal yang belum pernah muncul diprioritaskan; jika stok tidak mencukupi, sistem melengkapi kuota dengan soal yang lebih lama dikerjakan.
- **Antarmuka CAT**: penghitung waktu tervalidasi server, simpan jawaban otomatis, navigasi status soal, pintasan keyboard, dan pengumpulan otomatis saat waktu habis.
- **Review hasil**: filter soal dan kategori, rincian skor termasuk skor opsi TKP, alasan jawaban, dan langkah penyelesaian TIU.
- **Impor bank soal**: seeder idempoten dan impor batch JSON melalui CLI atau halaman web.

## Persyaratan

- PHP **8.3 atau lebih baru**, dengan ekstensi `pdo_sqlite` dan `sqlite3`.
- Composer.
- Node.js dan npm.

## Instalasi lokal

Clone repository, lalu jalankan perintah berikut dari folder proyek:

```sh
composer install
npm ci
```

Salin `.env.example` menjadi `.env` (di PowerShell gunakan `Copy-Item .env.example .env`; di macOS/Linux gunakan `cp .env.example .env`), lalu siapkan database dan kunci aplikasi:

```sh
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan key:generate
php artisan migrate --seed
```

Bangun aset frontend dan jalankan aplikasi:

```sh
npm run build
php artisan serve
```

Buka <http://127.0.0.1:8000>.

Seeder mengimpor bank soal dari berkas JSON di `database/data/` ke database SQLite lokal. File database dan `.env` tidak perlu dibagikan atau di-commit; database akan dibuat ulang saat instalasi.

Untuk pengembangan frontend, jalankan `npm run dev` di terminal terpisah dari `php artisan serve`.

## Impor batch soal

Impor file JSON melalui Artisan:

```sh
php artisan questions:import database/data/batch_baru.json
```

Atau buka menu **Bank Soal & Impor JSON** di `/questions/import` untuk mengunggah file `.json` atau menempelkan array JSON soal. Impor menggunakan `code` sebagai identitas soal untuk menambah atau memperbarui data tanpa menghapus riwayat sesi.

## Pengujian

```sh
php artisan test
```

## Catatan konfigurasi

- Atur kredensial dan konfigurasi lokal di `.env`; jangan commit file tersebut.
- Aplikasi dikonfigurasi untuk memakai SQLite secara lokal. Untuk penggunaan selain lokal, tinjau konfigurasi database, keamanan aplikasi, dan penanganan data terlebih dahulu.
