# Praktikum Laravel 707012400038 – Modul 11/12
Backend Blog Post (Poin E) dan SiPustaka (Poin F).

## Perbaikan
- Log sebelumnya menunjukkan SQLSTATE [1049] Unknown database 'blog_laravel'. Perintah praktikum:database membuat database lokal apabila belum ada, tanpa menghapus data.
- Route Blog Post/auth yang sudah ada dipertahankan.
- Ditambahkan model, migration, controller dan endpoint books dan loans yang cocok dengan project Flutter SiPustaka. Akses pinjaman milik pengguna diperiksa di backend.
- Port standar 8000 sesuai konfigurasi default Flutter Chrome.
- .env asli, log, cache, .git dan vendor sengaja tidak dimasukkan. Setup membuat .env lokal dari .env.example dan memasang dependency bila belum ada.

## Langkah Windows
1. Ekstrak ZIP ke folder baru (jangan timpa backup project lama).
2. Start MySQL pada XAMPP.
3. Buka folder project Laravel yang berisi artisan dan setup.ps1 di VS Code.
4. Jalankan:
   ```powershell
   powershell -ExecutionPolicy Bypass -File .\setup.ps1
   ```
   Jika ingin 3 contoh buku untuk latihan, gunakan `powershell -ExecutionPolicy Bypass -File .\setup.ps1 -Demo` **sebagai alternatif**, bukan saat server sudah berjalan.
5. Biarkan terminal server berjalan. Cek API di browser:
   - http://127.0.0.1:8000/api/posts
   - http://127.0.0.1:8000/api/books
   Respons kosong [] berarti API dan database berjalan, tetapi belum ada data.
6. Jalankan Flutter di terminal project Flutter yang terpisah: `flutter run -d chrome`.

## Jika setup gagal
- PHP minimal 8.2 dengan pdo_mysql; Composer perlu tersedia di PATH.
- Default database: MySQL lokal XAMPP, DB_DATABASE=blog_laravel, DB_USERNAME=root, DB_PASSWORD kosong. Jika konfigurasi Anda berbeda, ubah .env saja. Jangan publikasikan .env.
- Alternatif: impor database/setup_mysql.sql di phpMyAdmin, lalu jalankan composer install, php artisan key:generate (jika APP_KEY kosong), php artisan migrate, dan php artisan serve.
- Migrasi biasa tidak menghapus tabel. Jangan gunakan migrate:fresh atau migrate:reset pada database berisi data penting.
- Untuk emulator/HP fisik (bukan Chrome lokal), server perlu dijalankan secara terpisah dengan `php artisan serve --host=0.0.0.0 --port=8000` dan alamat API pada Flutter disesuaikan.

## Kontrak API
Publik:
- POST /api/auth/register dan POST /api/auth/login
- GET /api/posts, GET /api/posts/{id}, GET /api/posts/{id}/file
- GET /api/books, GET /api/books/{id}, GET /api/books/{id}/cover

Bearer token Laravel Sanctum:
- GET /api/auth/me, POST /api/auth/logout
- POST/PATCH/DELETE /api/posts (PATCH dan DELETE menggunakan id)
- POST /api/books, PATCH dan DELETE /api/books/{id}. Sampul memakai multipart field cover, maksimal 2 MB (jpg/jpeg/png). Untuk ubah dengan file: POST dan field _method=PATCH.
- GET/POST /api/loans; GET/PATCH/DELETE /api/loans/{id}. Tanggal berbentuk YYYY-MM-DD. POST memakai book_id, tanggal_pinjam. PATCH memakai status Dikembalikan dan tanggal_kembali.
- Buku dengan riwayat pinjam tidak bisa langsung dihapus (409) supaya riwayat tidak hilang. Stok dikurangi saat meminjam dan dikembalikan satu kali saat buku dikembalikan.

## Pengujian
`php artisan test --filter=PraktikumApiTest` menjalankan test fitur dengan database SQLite in-memory (perlu ekstensi PDO SQLite aktif) sehingga tidak mengubah database MySQL praktikum. `php artisan route:list --path=api` untuk memeriksa route API.
Source telah ditinjau secara statis; eksekusi PHP/MySQL belum dapat dilakukan di lingkungan penyusunan.
