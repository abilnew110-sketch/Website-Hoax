<?php

namespace App\Services;

/**
 * Menyimpan foto bukti dengan aman. Foto TIDAK disimpan apa adanya: gambar di-decode lalu
 * ditulis ulang sebagai JPEG baru. Efeknya:
 *  - berkas yang menyamar sebagai foto (mis. PHP/script yang diberi header JPEG) tidak lolos
 *  - data tersembunyi seperti lokasi GPS (EXIF) hilang, melindungi privasi pengirim
 *  - ukuran dikecilkan (maks 1600 px) sehingga hemat penyimpanan
 * Murni PHP + GD, tidak bergantung pada Laravel.
 */
class PenyimpanFoto
{
    private const MAKS_SISI = 1600;

    /** @throws \RuntimeException dengan pesan yang aman ditampilkan ke pengguna */
    public function simpan(string $sumber, string $tujuan): void
    {
        if (! extension_loaded('gd')) {
            throw new \RuntimeException('Server belum mengaktifkan ekstensi GD untuk memproses foto.');
        }

        $info = @getimagesize($sumber);
        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new \RuntimeException('Berkas bukan foto JPG, PNG, atau WebP yang valid.');
        }

        [$lebar, $tinggi] = $info;
        $maks = $this->maksPiksel();
        if ($lebar < 1 || $tinggi < 1 || $lebar * $tinggi > $maks) {
            $mp = max(1, (int) floor($maks / 1_000_000));
            throw new \RuntimeException("Resolusi foto terlalu besar. Kecilkan dulu fotonya (maksimal sekitar $mp megapiksel).");
        }

        $gambar = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($sumber),
            IMAGETYPE_PNG => @imagecreatefrompng($sumber),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sumber) : false,
        };
        if ($gambar === false) {
            throw new \RuntimeException('Foto rusak atau tidak bisa dibaca.');
        }

        // Putar sesuai orientasi kamera (EXIF) sebelum data EXIF dibuang.
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($sumber);
            $putar = match ((int) ($exif['Orientation'] ?? 1)) {
                3 => 180, 6 => -90, 8 => 90, default => 0
            };
            if ($putar !== 0 && ($r = @imagerotate($gambar, $putar, 0)) !== false) {
                $gambar = $r;
            }
        }

        $l = imagesx($gambar);
        $t = imagesy($gambar);
        if (max($l, $t) > self::MAKS_SISI) {
            $skala = self::MAKS_SISI / max($l, $t);
            $kecil = @imagescale($gambar, max(1, (int) round($l * $skala)), max(1, (int) round($t * $skala)), IMG_BICUBIC);
            if ($kecil !== false) {
                $gambar = $kecil;
                $l = imagesx($gambar);
                $t = imagesy($gambar);
            }
        }

        // Ratakan ke latar putih (PNG transparan tidak jadi hitam di JPEG).
        $kanvas = imagecreatetruecolor($l, $t);
        imagefill($kanvas, 0, 0, imagecolorallocate($kanvas, 255, 255, 255));
        imagecopy($kanvas, $gambar, 0, 0, 0, 0, $l, $t);

        $dir = dirname($tujuan);
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new \RuntimeException('Folder penyimpanan foto tidak bisa dibuat.');
        }
        if (! @imagejpeg($kanvas, $tujuan, 85)) {
            throw new \RuntimeException('Foto gagal disimpan.');
        }
    }

    /** Batas piksel agar decode tidak menghabiskan memori PHP (JPEG di-decode 4 byte/piksel). */
    private function maksPiksel(): int
    {
        $batas = ini_get('memory_limit');
        if ($batas === '-1') {
            return 60_000_000;
        }
        $byte = (int) $batas;
        $unit = strtolower(substr($batas, -1));
        $byte *= match ($unit) {
            'g' => 1024 ** 3, 'm' => 1024 ** 2, 'k' => 1024, default => 1
        };

        $tersedia = $byte - memory_get_usage() - 16 * 1024 * 1024;

        return max(2_000_000, min(60_000_000, (int) floor($tersedia / 5)));
    }
}
