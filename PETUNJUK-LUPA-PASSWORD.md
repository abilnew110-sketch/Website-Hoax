# Lupa password - langkah pasang

## 1. Edit config/auth.php
Di bagian 'passwords' (bukan 'providers'), TAMBAHKAN dua entri ini
(entri 'users' bawaan boleh dibiarkan):

    'admins' => [
        'provider' => 'admins',
        'table' => 'password_reset_tokens_admin',
        'expire' => 60,
        'throttle' => 60,
    ],
    'penggunas' => [
        'provider' => 'penggunas',
        'table' => 'password_reset_tokens_pengguna',
        'expire' => 60,
        'throttle' => 60,
    ],

## 2. Salin file zip ke proyek (timpa yang sama), lalu:
    php artisan migrate
(JANGAN migrate:fresh agar akun dan data tetap ada.)

## 3. Email saat pengembangan
Secara bawaan MAIL_MAILER=log: email TIDAK benar-benar terkirim, melainkan
ditulis ke storage/logs/laravel.log. Buka file itu, cari "Atur ulang password",
lalu salin link /reset-password/... ke browser.

## 4. Email sungguhan (nanti)
Isi di .env, contoh Gmail (pakai "App Password", bukan password biasa):
    MAIL_MAILER=smtp
    MAIL_HOST=smtp.gmail.com
    MAIL_PORT=587
    MAIL_USERNAME=alamat@gmail.com
    MAIL_PASSWORD=app-password-16-karakter
    MAIL_ENCRYPTION=tls
    MAIL_FROM_ADDRESS=alamat@gmail.com
    MAIL_FROM_NAME="Melawan Hoax"
Lalu: php artisan config:clear
