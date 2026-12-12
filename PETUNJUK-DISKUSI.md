# Diskusi kasus + foto bukti

## Pasang
1. Salin ke proyek (struktur folder sama). app/Models/Laporan.php MENGGANTI file lama
   (isinya sama + metode komentar(), terbuka(), ringkasUrl()).
2. Buka TAMBAHAN-RUTE.php.txt, salin 3 baris `use` dan blok rute ke routes/web.php.
3. Di resources/views/layouts/app.blade.php, di dalam @if ($yangLogin) tambahkan, sebelum link Pengaturan:
       <li><a class="link" href="{{ route('kasus.index') }}">Kasus</a></li>
4. php artisan migrate        (JANGAN migrate:fresh)

## Opsional: tombol "Diskusi" di tempat lain
- resources/views/pengguna/dashboard.blade.php, di dalam <article class="riwayat">:
       <a class="btn-kecil" href="{{ route('kasus.show', $l) }}">Diskusi</a>
- resources/views/admin/laporan.blade.php, dekat tombol kembali:
       <a class="btn-kecil" href="{{ route('kasus.show', $laporan) }}">Lihat diskusi</a>

## Aturan
- Balasan + foto hanya selama kasus terbuka (status belum Asli/Hoax). Setelah admin menyimpan hasil, kasus ditutup.
- Pengguna menghapus balasannya sendiri (selama terbuka); admin menghapus balasan apa pun.
- Foto: JPG/PNG/WebP, maks 3 foto x 3 MB. Disimpan di storage/app/private/bukti (tidak bisa dibuka lewat URL langsung),
  ditulis ulang sebagai JPEG, data lokasi EXIF dihapus.

## Jika unggah foto gagal
- "Foto gagal diunggah": naikkan upload_max_filesize dan post_max_size di php.ini (XAMPP bawaan 40M, biasanya cukup).
- "Server belum mengaktifkan ekstensi GD": di php.ini pastikan extension=gd tidak diawali ';', lalu restart.

## Uji tanpa Laravel
    php uji_foto.php
