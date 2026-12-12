# Website Hoax

Aplikasi Laravel untuk melaporkan tautan atau berita, melakukan analisis awal, berdiskusi, dan melihat hasil pemeriksaan admin.

## Persyaratan

- PHP 8.3 atau lebih baru
- Composer
- Node.js dan npm

## Menjalankan secara lokal

```powershell
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
composer run setup
```

Sebelum menjalankan seeder, isi `SEED_ADMIN_NAME`, `SEED_ADMIN_EMAIL`, dan `SEED_ADMIN_PASSWORD` di file `.env` lokal. Lalu buat akun admin dan data contoh:

```powershell
php artisan db:seed
```

Jalankan server lokal:

```powershell
php artisan serve
```

Nilai rahasia hanya disimpan di `.env` atau pengaturan environment hosting, jangan diunggah ke GitHub.

## Pengujian

```powershell
php artisan test
```
