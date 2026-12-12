<?php

namespace App\Services;

/**
 * Menilai gaya penulisan isi berita: skor 0-100, makin TINGGI makin mirip pola hoax/clickbait.
 *
 * PENTING: ini penilaian gaya & kelengkapan sumber, BUKAN pemeriksaan fakta.
 * Berita bergaya tenang bisa saja salah, dan berita bergaya heboh bisa saja benar.
 * Skor hanya membantu admin menentukan prioritas pemeriksaan.
 */
class PenilaiIsi
{
    private const DASAR = 20;

    private const CLICKBAIT_JUDUL = [
        'heboh', 'viral', 'terbongkar', 'gempar', 'mengejutkan', 'wajib baca', 'jangan sampai',
        'tak disangka', 'tidak disangka', 'astaga', 'ngeri', 'sebarkan', 'bocor', 'terungkap',
        'geger', 'mengerikan', 'sadis', 'inilah alasannya', 'ternyata',
    ];

    private const RETORIKA_SEBAR = [
        'sebarkan', 'bagikan ke', 'tolong diteruskan', 'teruskan ke', 'viralkan', 'share ke',
        'broadcast', 'forward', 'sebarluaskan', 'sebar luaskan', 'copas', 'diteruskan ke',
    ];

    private const SUMBER_KABUR = [
        'katanya', 'konon', 'orang dalam', 'sumber terpercaya', 'kabarnya', 'beredar kabar',
        'ada yang bilang', 'info dari teman', 'dari grup sebelah',
    ];

    private const KONSPIRASI_AJAIB = [
        'konspirasi', 'disembunyikan', 'ditutup-tutupi', 'media tidak akan', 'media tidak mau',
        'tidak diberitakan', 'obat ajaib', 'sembuh total', '100% ampuh', 'dijamin', 'mukjizat',
        'khasiat luar biasa', 'terbukti ampuh', 'tanpa efek samping', 'dokter tidak mau',
    ];

    private const DESAKAN = [
        'sebelum dihapus', 'sebelum diblokir', 'segera sebarkan', 'sebelum terlambat',
        'hanya hari ini', 'waktu terbatas', 'darurat',
    ];

    /** Dari HTML mentah ke skor. */
    public function dariHtml(string $html, ?string $charset = null): array
    {
        $info = $this->ekstrak($html, $charset);

        if (mb_strlen($info['teks']) < 100) {
            return ['status' => 'terlalu_pendek', 'skor' => null, 'judul_halaman' => $info['judul'],
                'alasan' => ['Isi halaman terlalu sedikit untuk dinilai (mungkin dimuat dinamis, berbayar, atau berupa video). Periksa manual.']]
                   + ['panjang' => mb_strlen($info['teks'])];
        }

        $n = $this->nilaiTeks($info['judul'], $info['teks'], $info);

        return ['status' => 'ok', 'skor' => $n['skor'], 'alasan' => $n['alasan'],
            'judul_halaman' => $info['judul'], 'panjang' => mb_strlen($info['teks'])];
    }

    /** Bagian murni (tanpa HTML): mudah diuji. */
    public function nilaiTeks(string $judul, string $teks, array $meta = []): array
    {
        $skor = self::DASAR;
        $alasan = [];
        $j = mb_strtolower($judul);
        $t = mb_strtolower($teks);
        $panjang = max(1, mb_strlen($teks));

        // Judul
        $kata = $this->temukan($j, self::CLICKBAIT_JUDUL);
        if ($kata) {
            $skor += min(18, 6 * count($kata));
            $alasan[] = 'Judul bernada sensasional: '.implode(', ', $kata).'.';
        }
        $huruf = preg_replace('/[^\p{L}]/u', '', $judul);
        if (mb_strlen($huruf) >= 10 && mb_strlen(preg_replace('/[^\p{Lu}]/u', '', $huruf)) / mb_strlen($huruf) > 0.6) {
            $skor += 8;
            $alasan[] = 'Judul didominasi huruf kapital.';
        }
        if (substr_count($judul, '!') >= 2) {
            $skor += 6;
            $alasan[] = 'Judul memakai banyak tanda seru.';
        }

        // Isi
        if (substr_count($teks, '!') / $panjang * 1000 > 3) {
            $skor += 8;
            $alasan[] = 'Isi banyak memakai tanda seru.';
        }
        $kata = $this->temukan($t, self::RETORIKA_SEBAR);
        if ($kata) {
            $skor += min(25, 10 * count($kata));
            $alasan[] = 'Ada ajakan menyebarkan: '.implode(', ', $kata).'.';
        }
        $kata = $this->temukan($t, self::SUMBER_KABUR);
        if ($kata) {
            $skor += min(15, 5 * count($kata));
            $alasan[] = 'Sumber tidak jelas: '.implode(', ', $kata).'.';
        }
        $kata = $this->temukan($t, self::KONSPIRASI_AJAIB);
        if ($kata) {
            $skor += min(24, 8 * count($kata));
            $alasan[] = 'Klaim konspirasi/ajaib: '.implode(', ', $kata).'.';
        }
        $kata = $this->temukan($t, self::DESAKAN);
        if ($kata) {
            $skor += min(12, 6 * count($kata));
            $alasan[] = 'Bernada mendesak: '.implode(', ', $kata).'.';
        }

        // Tanda-tanda berita yang bersumber
        $atribusi = preg_match_all('/\b(menurut|ujar|tutur|ungkap|jelas|sebut|mengatakan|dikatakan|kata)\b/u', $t);
        if ($atribusi >= 6) {
            $skor -= 15;
            $alasan[] = "Banyak kutipan/atribusi sumber ($atribusi).";
        } elseif ($atribusi >= 3) {
            $skor -= 10;
            $alasan[] = "Ada kutipan/atribusi sumber ($atribusi).";
        } else {
            $skor += 5;
            $alasan[] = 'Hampir tidak ada kutipan atau atribusi sumber.';
        }

        $punyaTanggal = ! empty($meta['tanggal']);
        $punyaPenulis = ! empty($meta['penulis']);
        if ($punyaTanggal) {
            $skor -= 5;
        }
        if ($punyaPenulis) {
            $skor -= 5;
        }
        if (! empty($meta['berita_terstruktur'])) {
            $skor -= 5;
        }
        if ($punyaTanggal || $punyaPenulis) {
            $alasan[] = 'Terdapat '.implode(' dan ', array_filter([$punyaTanggal ? 'tanggal terbit' : null, $punyaPenulis ? 'nama penulis' : null])).'.';
        } else {
            $skor += 10;
            $alasan[] = 'Tidak ada tanggal terbit maupun nama penulis.';
        }
        if (mb_strlen($teks) < 300) {
            $skor += 5;
            $alasan[] = 'Isi sangat singkat.';
        }

        return ['skor' => max(0, min(100, $skor)), 'alasan' => $alasan];
    }

    private function temukan(string $teks, array $daftar): array
    {
        return array_values(array_filter($daftar, fn ($k) => str_contains($teks, $k)));
    }

    /** Ambil judul, teks utama, dan penanda (tanggal/penulis/JSON-LD) dari HTML. */
    private function ekstrak(string $html, ?string $charset): array
    {
        if (! $charset && preg_match('/<meta[^>]+charset=["\']?([\w-]+)/i', $html, $m)) {
            $charset = $m[1];
        }
        if ($charset && ! preg_match('/^utf-?8$/i', $charset)) {
            $html = @mb_convert_encoding($html, 'UTF-8', $charset) ?: $html;
        }

        libxml_use_internal_errors(true);
        $dom = new \DOMDocument;
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        $xp = new \DOMXPath($dom);

        $meta = fn (string $q) => trim((string) $xp->evaluate("string($q)"));

        $judul = $meta('//meta[@property="og:title"]/@content')
              ?: $meta('//h1[1]')
              ?: trim((string) $xp->evaluate('string(//title)'));

        // Penanda, diambil SEBELUM node dibuang
        $tanggal = $meta('//meta[@property="article:published_time"]/@content')
                ?: $meta('//meta[@name="date"]/@content')
                ?: $meta('//time[1]/@datetime');
        $penulis = $meta('//meta[@name="author"]/@content')
                ?: $meta('//meta[@property="article:author"]/@content')
                ?: ($xp->query('//*[contains(translate(@class,"AUTHORBYLINE","authorbyline"),"author") or contains(translate(@class,"BYLINE","byline"),"byline")]')->length ? '1' : '');
        $terstruktur = false;
        foreach ($xp->query('//script[@type="application/ld+json"]') as $s) {
            $d = json_decode(trim($s->textContent), true);
            if (is_array($d)) {
                $this->jelajahLd($d, $terstruktur, $tanggal, $penulis);
            }
        }

        foreach (['script', 'style', 'nav', 'footer', 'aside', 'header', 'form', 'noscript', 'iframe', 'svg'] as $tag) {
            foreach (iterator_to_array($dom->getElementsByTagName($tag)) as $n) {
                $n->parentNode?->removeChild($n);
            }
        }

        $paragraf = [];
        $nodes = $xp->query('//article//p');
        if (! $nodes || $nodes->length === 0) {
            $nodes = $xp->query('//p');
        }
        foreach ($nodes as $p) {
            $x = trim(preg_replace('/\s+/u', ' ', $p->textContent));
            if (mb_strlen($x) >= 40) {
                $paragraf[] = $x;
            }
        }
        $teks = $paragraf
            ? implode(' ', $paragraf)
            : trim(preg_replace('/\s+/u', ' ', (string) $xp->evaluate('string(//body)')));

        return [
            'judul' => mb_substr($judul, 0, 300),
            'teks' => mb_substr($teks, 0, 30000),
            'tanggal' => $tanggal !== '', 'penulis' => $penulis !== '', 'berita_terstruktur' => $terstruktur,
        ];
    }

    private function jelajahLd(array $d, bool &$terstruktur, string &$tanggal, string &$penulis): void
    {
        $tipe = $d['@type'] ?? null;
        $tipe = is_array($tipe) ? implode(',', $tipe) : (string) $tipe;
        if ($tipe !== '' && stripos($tipe, 'Article') !== false) {
            $terstruktur = true;
            $tanggal = $tanggal ?: (string) ($d['datePublished'] ?? '');
            $penulis = $penulis ?: (isset($d['author']) ? '1' : '');
        }
        foreach ($d as $v) {
            if (is_array($v)) {
                $this->jelajahLd($v, $terstruktur, $tanggal, $penulis);
            }
        }
    }
}
