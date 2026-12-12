<?php

namespace App\Services;

/**
 * Mengunduh halaman web dengan aman untuk dinilai isinya.
 *
 * Pengamanan:
 *  - hanya http/https, hanya port 80/443
 *  - alamat tujuan di-resolve LALU dikunci (CURLOPT_RESOLVE): ditolak bila IP privat/internal
 *    (mencegah SSRF ke localhost, jaringan lokal, metadata cloud)
 *  - redirect diikuti manual (maks 3) dan SETIAP lompatan diperiksa ulang
 *  - batas waktu, batas ukuran, hanya tipe teks/HTML; tidak ada JavaScript yang dijalankan
 */
class PengambilHalaman
{
    private const MAKS_LOMPAT = 3;

    private const MAKS_BYTE = 400_000;

    private const TIMEOUT = 8;

    private const MEDIA_SOSIAL = [
        'facebook.com', 'fb.com', 'fb.watch', 'instagram.com', 'tiktok.com', 'x.com',
        'twitter.com', 'youtube.com', 'youtu.be', 'wa.me', 'whatsapp.com', 't.me',
        'threads.net', 'linkedin.com',
    ];

    /** @return array{ok:bool,status:string,pesan?:string,html?:string,charset?:?string,terpotong?:bool,url_akhir?:string} */
    public function ambil(string $url): array
    {
        for ($lompat = 0; $lompat <= self::MAKS_LOMPAT; $lompat++) {
            $tujuan = $this->periksaTujuan($url);
            if (isset($tujuan['gagal'])) {
                return $this->gagal($tujuan['status'], $tujuan['gagal']);
            }

            $r = $this->unduh($url, $tujuan);
            if (isset($r['gagal'])) {
                return $this->gagal('gagal', $r['gagal']);
            }

            if (in_array($r['kode'], [301, 302, 303, 307, 308], true) && $r['lokasi'] !== null) {
                $url = $this->gabung($url, $r['lokasi']);

                continue;
            }
            if ($r['kode'] >= 400 || $r['kode'] === 0) {
                return $this->gagal('gagal', "Situs membalas kode {$r['kode']} (mungkin menolak akses otomatis).");
            }
            if (! preg_match('~(text/html|application/xhtml|text/plain)~i', (string) $r['tipe'])) {
                return $this->gagal('bukan_teks', 'Tujuan link bukan halaman teks (mungkin video, gambar, atau berkas).');
            }

            return ['ok' => true, 'status' => 'ok', 'html' => $r['isi'], 'charset' => $r['charset'],
                'terpotong' => $r['terpotong'], 'url_akhir' => $url];
        }

        return $this->gagal('gagal', 'Terlalu banyak pengalihan (redirect).');
    }

    /** Validasi alamat + resolve DNS + tolak IP internal. */
    public function periksaTujuan(string $url): array
    {
        $p = parse_url($url);
        $skema = strtolower($p['scheme'] ?? '');
        $host = strtolower(trim($p['host'] ?? '', '[]'));
        $port = $p['port'] ?? ($skema === 'https' ? 443 : 80);

        if (! in_array($skema, ['http', 'https'], true) || $host === '') {
            return ['status' => 'diblokir', 'gagal' => 'Alamat tidak valid (hanya http/https).'];
        }
        if (isset($p['user']) || isset($p['pass'])) {
            return ['status' => 'diblokir', 'gagal' => 'Alamat berisi nama pengguna/password, ditolak demi keamanan.'];
        }
        if (! in_array($port, [80, 443], true)) {
            return ['status' => 'diblokir', 'gagal' => "Port $port tidak diizinkan (hanya 80 dan 443)."];
        }

        $domain = preg_replace('/^www\./', '', $host);
        foreach (self::MEDIA_SOSIAL as $m) {
            if ($domain === $m || str_ends_with($domain, '.'.$m)) {
                return ['status' => 'media_sosial', 'gagal' => 'Media sosial tidak bisa dibaca otomatis (perlu login atau dimuat dinamis). Periksa manual.'];
            }
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips = [$host];
        } else {
            $ips = @gethostbynamel($host) ?: [];
        }
        if (! $ips) {
            return ['status' => 'gagal', 'gagal' => 'Alamat situs tidak ditemukan (DNS).'];
        }
        foreach ($ips as $ip) {
            if (! $this->ipPublik($ip)) {
                return ['status' => 'diblokir', 'gagal' => 'Alamat mengarah ke jaringan internal/privat, ditolak demi keamanan.'];
            }
        }

        return ['host' => $host, 'port' => $port, 'ip' => $ips[0]];
    }

    public function ipPublik(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return false; // dipaksa IPv4 saja agar pemeriksaan sederhana dan pasti
        }
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return false;
        }
        $n = ip2long($ip);
        if ($n === false) {
            return false;
        }
        // 100.64.0.0/10 (CGNAT) dan 192.0.0.0/24, 198.18.0.0/15
        foreach ([['100.64.0.0', 10], ['192.0.0.0', 24], ['198.18.0.0', 15]] as [$basis, $bit]) {
            $mask = -1 << (32 - $bit);
            if (($n & $mask) === (ip2long($basis) & $mask)) {
                return false;
            }
        }

        return true;
    }

    private function unduh(string $url, array $tujuan): array
    {
        $isi = '';
        $terpotong = false;
        $tipe = null;
        $charset = null;
        $lokasi = null;

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => self::TIMEOUT,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_RESOLVE => ["{$tujuan['host']}:{$tujuan['port']}:{$tujuan['ip']}"],
            CURLOPT_USERAGENT => 'MelawanHoaxBot/1.0 (pemeriksa informasi)',
            CURLOPT_ENCODING => '',
            CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml;q=0.9,*/*;q=0.5', 'Accept-Language: id,en;q=0.7'],
            CURLOPT_HEADERFUNCTION => function ($c, $h) use (&$tipe, &$charset, &$lokasi) {
                if (stripos($h, 'content-type:') === 0) {
                    $tipe = trim(substr($h, 13));
                    if (preg_match('/charset=([\w-]+)/i', $tipe, $m)) {
                        $charset = $m[1];
                    }
                } elseif (stripos($h, 'location:') === 0) {
                    $lokasi = trim(substr($h, 9));
                }

                return strlen($h);
            },
            CURLOPT_WRITEFUNCTION => function ($c, $data) use (&$isi, &$terpotong) {
                $isi .= $data;
                if (strlen($isi) > self::MAKS_BYTE) {
                    $isi = substr($isi, 0, self::MAKS_BYTE);
                    $terpotong = true;

                    return 0; // hentikan unduhan
                }

                return strlen($data);
            },
        ]);

        curl_exec($ch);
        $errno = curl_errno($ch);
        $kode = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $pesan = curl_error($ch);
        curl_close($ch);

        if ($errno !== 0 && ! ($terpotong && $errno === CURLE_WRITE_ERROR)) {
            return ['gagal' => $this->pesanCurl($errno, $pesan)];
        }

        return compact('isi', 'terpotong', 'tipe', 'charset', 'lokasi', 'kode');
    }

    private function pesanCurl(int $errno, string $pesan): string
    {
        return match (true) {
            in_array($errno, [CURLE_SSL_CACERT, 60, 77], true) => 'Sertifikat HTTPS tidak bisa diverifikasi di server ini (di XAMPP, atur curl.cainfo di php.ini). Detail: '.$pesan,
            $errno === CURLE_OPERATION_TIMEDOUT => 'Situs terlalu lama merespons (batas '.self::TIMEOUT.' detik).',
            default => "Gagal mengunduh halaman: $pesan",
        };
    }

    private function gabung(string $dasar, string $lokasi): string
    {
        $l = parse_url($lokasi);
        if (isset($l['scheme'])) {
            return $lokasi;
        }
        $d = parse_url($dasar);
        $awal = $d['scheme'].'://'.$d['host'].(isset($d['port']) ? ':'.$d['port'] : '');
        if (str_starts_with($lokasi, '//')) {
            return $d['scheme'].':'.$lokasi;
        }
        if (str_starts_with($lokasi, '/')) {
            return $awal.$lokasi;
        }
        $jalur = isset($d['path']) ? preg_replace('~/[^/]*$~', '/', $d['path']) : '/';

        return $awal.$jalur.$lokasi;
    }

    private function gagal(string $status, string $pesan): array
    {
        return ['ok' => false, 'status' => $status, 'pesan' => $pesan];
    }
}
