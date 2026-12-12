# Penilaian isi berita - langkah pasang

1. Salin isi zip ke proyek (timpa file yang sama).
2. php artisan migrate        (JANGAN migrate:fresh)
3. Buka halaman Periksa sebuah link di dashboard admin, klik "Nilai isi berita".

## Jika muncul "Sertifikat HTTPS tidak bisa diverifikasi" (umum di XAMPP/Windows)
1. Unduh https://curl.se/ca/cacert.pem , simpan ke C:\xampp\php\extras\ssl\cacert.pem
2. Buka C:\xampp\php\php.ini, cari baris ;curl.cainfo, ubah menjadi:
       curl.cainfo="C:\xampp\php\extras\ssl\cacert.pem"
   (hapus tanda ; di depannya)
3. Pastikan baris extension=curl tidak diawali ;
4. Restart Apache / jalankan ulang php artisan serve.
JANGAN mematikan verifikasi sertifikat sebagai jalan pintas.

## Uji tanpa Laravel
    php uji_isi.php
