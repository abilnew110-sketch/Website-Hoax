<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Services\BotAnalyzer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index()
    {
        // Kasus SELESAI (sudah diputuskan admin).
        $terbaru = Laporan::whereNotNull('status_cek')
            ->latest('waktu_pelaporan')
            ->limit(2)
            ->get()
            ->map(fn ($l) => [
                'id' => $l->getKey(),
                'judul' => $l->judul,
                'url' => $this->ringkas($l->url),
                'tautan' => $this->tautanAman($l->url),
                'status' => $l->status_cek,
            ]);

        // Kasus BELUM SELESAI juga dapat dilihat pengunjung.
        $berjalan = Laporan::whereNull('status_cek')
            ->latest('waktu_pelaporan')
            ->limit(2)
            ->get()
            ->map(fn ($l) => [
                'id' => $l->getKey(),
                'judul' => $l->judul,
                'url' => $this->ringkas($l->url),
            ]);

        $urlTertunda = session()->pull('url_tertunda');
        $judulTertunda = session()->pull('judul_tertunda');

        return view('home', compact('terbaru', 'berjalan', 'urlTertunda', 'judulTertunda'));
    }

    public function cek(Request $request)
    {
        // Tambahkan https:// jika pengguna hanya mengetik "contoh.com".
        $url = trim((string) $request->input('url'));
        if ($url !== '' && ! preg_match('~^https?://~i', $url)) {
            $url = 'https://'.$url;
        }
        $request->merge(['url' => $url]);

        $request->merge(['judul' => trim((string) $request->input('judul'))]);

        $data = $request->validate(
            [
                'judul' => ['required', 'string', 'min:3', 'max:200'],
                'url' => ['required', 'url:http,https', 'max:2048'],
            ],
            [
                'judul.required' => 'Judul yang ingin dilaporkan wajib diisi.',
                'judul.min' => 'Judul minimal 3 karakter.',
                'url.required' => 'Link wajib diisi.',
                'url.url' => 'Kolom ini hanya menerima link yang valid, misalnya contoh.com/berita.',
            ]
        );

        // Setiap link harus terikat ke akun pengirim.
        $pengguna = Auth::guard('pengguna')->user();
        if (! $pengguna) {
            session(['url_tertunda' => $url, 'judul_tertunda' => $data['judul']]);

            return redirect()->route('login')
                ->with('status', 'Masuk dulu agar link Anda tersimpan di riwayat akun. Belum punya akun? Silakan daftar.');
        }

        // Link yang sama dari akun yang sama tidak disimpan dua kali.
        $sudahAda = $pengguna->laporan()->where('url', $url)->exists();
        if ($sudahAda) {
            return redirect()->route('pengguna.dashboard')
                ->with('status', 'Link ini sudah pernah Anda kirim. Lihat statusnya di riwayat di bawah.');
        }

        $laporan = $pengguna->laporan()->create([
            'judul' => $data['judul'],
            'waktu_pelaporan' => now(),
            'url' => $url,
        ]);

        // Bot langsung menganalisis agar admin punya saran begitu link masuk.
        // Jika bot gagal, pengiriman laporan tetap berhasil.
        try {
            app(BotAnalyzer::class)->analisis($laporan);
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('pengguna.dashboard')
            ->with('status', 'Terima kasih! Link Anda sudah masuk dan akan diperiksa admin.');
    }

    // Tampilkan hanya domain + path (buang query/fragment yang bisa memuat token pribadi).
    private function ringkas(string $url): string
    {
        $p = parse_url(url: $url);

        return ($p['host'] ?? $url).($p['path'] ?? '');
    }

    // Tujuan klik di daftar publik: tanpa query/fragment, supaya token pribadi pengirim tidak ikut bocor.
    // Hanya http/https; selain itu null (ditampilkan sebagai teks biasa).
    private function tautanAman(string $url): ?string
    {
        $p = parse_url($url);
        if (! in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true) || empty($p['host'])) {
            return null;
        }

        return strtolower($p['scheme']).'://'.$p['host']
            .(isset($p['port']) ? ':'.$p['port'] : '').($p['path'] ?? '');
    }
}
