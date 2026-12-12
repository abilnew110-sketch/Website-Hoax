<?php

namespace App\Services;

use App\Models\AnalisisBot;
use App\Models\Laporan;

/**
 * Bot penyaring: memberi skor risiko 0-100 + alasan untuk setiap link.
 * Bot HANYA memberi saran. Keputusan Asli/Hoax tetap di tangan admin.
 * Bot tidak membuka isi link (hanya menganalisis alamatnya), supaya aman.
 */
class BotAnalyzer
{
    private const PENDEK = [
        'bit.ly', 'tinyurl.com', 't.co', 'goo.gl', 'is.gd', 'cutt.ly', 's.id',
        'rebrand.ly', 'ow.ly', 'shorturl.at', 'tiny.cc', 'buff.ly', 'rb.gy',
    ];

    private const TLD_MENCURIGAKAN = [
        'xyz', 'top', 'click', 'work', 'loan', 'gq', 'ml', 'cf', 'tk', 'ga',
        'zip', 'mov', 'icu', 'cyou', 'buzz', 'rest', 'monster', 'sbs',
    ];

    private const KATA_PANCING = [
        'hadiah', 'gratis', 'klaim', 'undian', 'bonus', 'verifikasi', 'login',
        'blokir', 'giveaway', 'free', 'claim', 'prize', 'bansos', 'saldo', 'diskon',
    ];

    private const KATA_JUDI = ['slot', 'gacor', 'togel', 'judi', 'casino', 'poker', 'maxwin'];

    // Situs berita/resmi yang umum. Domain *.go.id (pemerintah) juga dianggap tepercaya.
    private const TEPERCAYA = [
        'detik.com', 'kompas.com', 'cnnindonesia.com', 'cnbcindonesia.com', 'tempo.co',
        'antaranews.com', 'liputan6.com', 'tribunnews.com', 'kumparan.com', 'bbc.com',
        'reuters.com', 'apnews.com', 'turnbackhoax.id', 'cekfakta.com',
    ];

    /** Analisis alamat saja (tanpa database). Mudah diuji. */
    public function nilaiUrl(string $url): array
    {
        $p = parse_url($url);
        $host = strtolower(trim($p['host'] ?? '', '[]. '));

        if ($host === '') {
            return ['domain' => '', 'skor' => 50, 'tepercaya' => false,
                'alasan' => ['Alamat link tidak bisa dibaca dengan benar.']];
        }

        $hostBersih = preg_replace('/^www\./', '', $host);
        $adalahIp = filter_var($hostBersih, FILTER_VALIDATE_IP) !== false
                      || preg_match('/^\d+$/', $hostBersih) === 1
                      || preg_match('/^0x[0-9a-f]+$/i', $hostBersih) === 1;
        $domain = $adalahIp ? $hostBersih : $this->domainUtama($hostBersih);
        $tepercaya = ! $adalahIp && $this->tepercaya($domain);

        $skor = 0;
        $alasan = [];

        if (strtolower($p['scheme'] ?? '') === 'http') {
            $skor += 10;
            $alasan[] = 'Tidak memakai HTTPS (koneksi tidak aman).';
        }
        if ($adalahIp) {
            $skor += 30;
            $alasan[] = 'Alamat berupa angka IP, bukan nama situs.';
        }
        if (isset($p['user']) || isset($p['pass'])) {
            $skor += 30;
            $alasan[] = "Mengandung '@' di alamat, trik untuk menyamarkan tujuan asli.";
        }
        if (str_contains($host, 'xn--')) {
            $skor += 25;
            $alasan[] = 'Nama domain memakai karakter menyerupai (punycode), sering dipakai meniru situs lain.';
        }
        if (in_array($domain, self::PENDEK, true)) {
            $skor += 20;
            $alasan[] = 'Link pendek: tujuan asli disembunyikan, perlu dibuka hati-hati.';
        }
        if (strlen($url) > 200) {
            $skor += 5;
            $alasan[] = 'Alamat sangat panjang.';
        }

        if (! $tepercaya) {
            $tld = substr(strrchr($hostBersih, '.') ?: '', 1);
            if (in_array($tld, self::TLD_MENCURIGAKAN, true)) {
                $skor += 15;
                $alasan[] = "Akhiran domain .$tld sering dipakai situs penipuan.";
            }
            if (count(explode('.', $hostBersih)) >= 5) {
                $skor += 15;
                $alasan[] = 'Terlalu banyak subdomain.';
            }
            if (substr_count(str_replace('xn--', '', $hostBersih), '-') >= 3) {
                $skor += 10;
                $alasan[] = 'Nama domain berisi banyak tanda hubung.';
            }

            $teks = strtolower(($p['host'] ?? '').($p['path'] ?? '').'?'.($p['query'] ?? ''));
            $pancing = array_values(array_filter(self::KATA_PANCING, fn ($k) => str_contains($teks, $k)));
            if ($pancing) {
                $skor += min(30, 10 * count($pancing));
                $alasan[] = 'Mengandung kata pancingan: '.implode(', ', $pancing).'.';
            }
            $judi = array_values(array_filter(self::KATA_JUDI, fn ($k) => str_contains($teks, $k)));
            if ($judi) {
                $skor += 30;
                $alasan[] = 'Berkaitan dengan judi online: '.implode(', ', $judi).'.';
            }

            if (! $adalahIp) {
                if ($mirip = $this->miripTepercaya($domain)) {
                    $skor += 40;
                    $alasan[] = "Nama domain mirip situs tepercaya $mirip tetapi bukan situs aslinya.";
                } elseif ($merk = $this->memakaiNamaMerk($hostBersih)) {
                    $skor += 30;
                    $alasan[] = "Memakai nama '$merk' tetapi bukan domain resmi situs tersebut.";
                }
            }
        } else {
            $alasan[] = 'Domain termasuk situs berita/resmi yang umum dipercaya. Catatan: domain tepercaya tidak menjamin isinya benar, cek isi beritanya.';
        }

        return ['domain' => $domain, 'skor' => max(0, min(100, $skor)),
            'tepercaya' => $tepercaya, 'alasan' => $alasan];
    }

    /** Analisis lengkap: alamat + riwayat keputusan admin + pola laporan berulang. Disimpan ke database. */
    public function analisis(Laporan $laporan): AnalisisBot
    {
        $h = $this->nilaiUrl($laporan->url);
        $skor = $h['skor'];
        $alasan = $h['alasan'];
        $riwayatAsli = false;

        // 1) Link yang sama persis
        $sama = Laporan::where('url', $laporan->url)->where('id_laporan', '!=', $laporan->id_laporan);
        $nSama = (clone $sama)->count();
        if ($nSama > 0) {
            $skor += min(10, $nSama * 3);
            $alasan[] = "Link yang sama sudah dilaporkan $nSama kali sebelumnya (ramai dilaporkan).";
            $hoax = (clone $sama)->where('status_cek', 'hoax')->count();
            $asli = (clone $sama)->where('status_cek', 'asli')->count();
            if ($hoax > 0 && $asli === 0) {
                $skor += 60;
                $alasan[] = 'Link ini sebelumnya sudah diputuskan HOAX oleh admin.';
            } elseif ($asli > 0 && $hoax === 0) {
                $skor -= 40;
                $riwayatAsli = true;
                $alasan[] = 'Link ini sebelumnya sudah diputuskan ASLI oleh admin.';
            }
        }

        // 2) Domain yang sama (selain link persis sama)
        if ($h['domain'] !== '') {
            $dom = Laporan::where('id_laporan', '!=', $laporan->id_laporan)
                ->where('url', '!=', $laporan->url)
                ->whereHas('analisis', fn ($q) => $q->where('domain', $h['domain']));
            $hoax = (clone $dom)->where('status_cek', 'hoax')->count();
            $asli = (clone $dom)->where('status_cek', 'asli')->count();
            if ($hoax > 0 && $asli === 0) {
                $skor += 40;
                $alasan[] = "Domain {$h['domain']} sebelumnya dinilai HOAX sebanyak $hoax kali.";
            } elseif ($asli > 0 && $hoax === 0) {
                $skor -= 20;
                $riwayatAsli = true;
                $alasan[] = "Domain {$h['domain']} sebelumnya dinilai ASLI sebanyak $asli kali.";
            } elseif ($hoax > 0 && $asli > 0) {
                $alasan[] = "Riwayat domain {$h['domain']} campuran ($hoax hoax, $asli asli): periksa isi linknya satu per satu.";
            }
        }

        $skor = max(0, min(100, $skor));

        if (! $alasan) {
            $alasan[] = 'Bot tidak menemukan ciri mencurigakan pada alamatnya, tetapi domain ini belum dikenal. Perlu dicek manual.';
        }

        return AnalisisBot::updateOrCreate(
            ['id_laporan' => $laporan->id_laporan],
            [
                'skor' => $skor,
                'kategori' => $this->kategori($skor, $h['tepercaya'] || $riwayatAsli),
                'alasan' => $alasan,
                'domain' => $h['domain'],
                'waktu_analisis' => now(),
            ]
        );
    }

    public function kategori(int $skor, bool $dikenalBaik): string
    {
        return match (true) {
            $skor >= 60 => 'berbahaya',
            $skor >= 30 => 'mencurigakan',
            $dikenalBaik => 'kemungkinan_asli',
            default => 'periksa',
        };
    }

    private function domainUtama(string $host): string
    {
        $l = explode('.', $host);
        $n = count($l);
        if ($n <= 2) {
            return $host;
        }
        $tld = $l[$n - 1];
        $sld = $l[$n - 2];
        $tingkat2 = ['co', 'com', 'org', 'net', 'go', 'gov', 'ac', 'edu', 'or', 'web', 'sch', 'my', 'biz', 'mil', 'desa'];
        if (strlen($tld) === 2 && in_array($sld, $tingkat2, true)) {
            return implode('.', array_slice($l, -3));
        }

        return implode('.', array_slice($l, -2));
    }

    private function tepercaya(string $domain): bool
    {
        return in_array($domain, self::TEPERCAYA, true) || str_ends_with($domain, '.go.id');
    }

    private function miripTepercaya(string $domain): ?string
    {
        foreach (self::TEPERCAYA as $t) {
            if ($domain === $t) {
                continue;
            }
            $batas = strlen($t) >= 10 ? 2 : 1;
            if (strlen($t) >= 7 && levenshtein($domain, $t) <= $batas) {
                return $t;
            }
        }

        return null;
    }

    private function memakaiNamaMerk(string $hostBersih): ?string
    {
        foreach (self::TEPERCAYA as $t) {
            $merk = explode('.', $t)[0];
            if (strlen($merk) < 5) {
                continue;
            }
            $resmi = $hostBersih === $t || str_ends_with($hostBersih, '.'.$t);
            if (! $resmi && str_contains($hostBersih, $merk)) {
                return $merk;
            }
        }

        return null;
    }
}
