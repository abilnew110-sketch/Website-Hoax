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

## Deploy ke Vercel

Buat database PostgreSQL dan Web Service dari repository GitHub. Pilih runtime **Docker** dan paket **Free**. Isi environment variables pada pengaturan service:

- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_KEY` dari `php artisan key:generate --show`
- `APP_URL` dan `ASSET_URL` dengan URL HTTPS Render setelah service dibuat
- `DB_CONNECTION=pgsql`
- `DB_URL` dengan **Internal Database URL** dari PostgreSQL Render
- `SEED_ADMIN_NAME`, `SEED_ADMIN_EMAIL`, dan `SEED_ADMIN_PASSWORD` untuk akun admin pertama
- `LOG_CHANNEL=stderr`

Dockerfile menjalankan migrasi dan seeder saat service mulai. Seeder tidak menggandakan laporan contoh saat restart dan tidak menimpa akun admin yang sudah ada. Setelah admin pertama dibuat, variabel `SEED_ADMIN_*` dapat dihapus dari pengaturan Render.

Render Free menidurkan web service setelah 15 menit tanpa trafik. PostgreSQL Free berakhir setelah 30 hari, dan berkas lokal seperti foto unggahan tidak persisten.
