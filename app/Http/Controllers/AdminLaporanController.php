<?php

namespace App\Http\Controllers;

use App\Models\HasilCek;
use App\Models\Laporan;
use App\Services\BotAnalyzer;
use App\Services\PengambilHalaman;
use App\Services\PenilaiIsi;
use App\Services\PenyimpanFoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminLaporanController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('status', 'belum');
        if (! in_array($filter, ['belum', 'asli', 'hoax', 'semua'], true)) {
            $filter = 'belum';
        }
        $urut = in_array($request->query('urut'), ['risiko', 'isi'], true) ? $request->query('urut') : 'terbaru';

        $query = Laporan::with(['pengguna', 'analisis']);
        match ($filter) {
            'belum' => $query->whereNull('status_cek'),
            'asli' => $query->where('status_cek', 'asli'),
            'hoax' => $query->where('status_cek', 'hoax'),
            default => null,
        };

        if ($urut === 'isi') {
            // Skor isi berita tertinggi dulu; yang belum dinilai di akhir.
            $query->leftJoin('analisis_bot', 'analisis_bot.id_laporan', '=', 'laporan.id_laporan')
                ->select('laporan.*')
                ->orderByRaw('analisis_bot.skor_isi IS NULL')
                ->orderByDesc('analisis_bot.skor_isi')
                ->orderByDesc('laporan.waktu_pelaporan');
        } elseif ($urut === 'risiko') {
            // Skor bot tertinggi dulu; yang belum dianalisis di akhir.
            $query->leftJoin('analisis_bot', 'analisis_bot.id_laporan', '=', 'laporan.id_laporan')
                ->select('laporan.*')
                ->orderByRaw('analisis_bot.skor IS NULL')
                ->orderByDesc('analisis_bot.skor')
                ->orderByDesc('laporan.waktu_pelaporan');
        } else {
            $query->latest('waktu_pelaporan');
        }

        $laporan = $query->paginate(10)->withQueryString();

        // Berapa kali tiap link dilaporkan (untuk menandai laporan berulang).
        $jumlah = Laporan::whereIn('url', $laporan->pluck('url'))
            ->selectRaw('url, COUNT(*) AS n')
            ->groupBy('url')
            ->pluck('n', 'url');

        $stat = [
            'semua' => Laporan::count(),
            'belum' => Laporan::whereNull('status_cek')->count(),
            'asli' => Laporan::where('status_cek', 'asli')->count(),
            'hoax' => Laporan::where('status_cek', 'hoax')->count(),
        ];

        return view('admin.dashboard', compact('laporan', 'stat', 'filter', 'urut', 'jumlah'));
    }

    public function show(Laporan $laporan)
    {
        $laporan->load(['pengguna', 'admin', 'hasil', 'analisis']);

        return view('admin.laporan', compact('laporan'));
    }

    /**
     * Admin menekan tombol: server membaca halaman berita (dengan pengamanan ketat)
     * lalu bot menilai isinya. Sengaja hanya dipicu admin, bukan otomatis untuk setiap link
     * yang dikirim pengguna, agar server tidak bisa dipancing membuka alamat sembarangan.
     */
    public function nilaiIsi(Laporan $laporan, BotAnalyzer $bot, PengambilHalaman $ambil, PenilaiIsi $penilai)
    {
        @set_time_limit(30);

        $analisis = $laporan->analisis ?? $bot->analisis($laporan);

        $hasil = $ambil->ambil($laporan->url);

        if (! $hasil['ok']) {
            $analisis->update([
                'skor_isi' => null, 'status_isi' => $hasil['status'],
                'alasan_isi' => [$hasil['pesan']], 'judul_halaman' => null, 'waktu_isi' => now(),
            ]);

            return back()->with('status', 'Isi berita tidak bisa dibaca otomatis: '.$hasil['pesan']);
        }

        $nilai = $penilai->dariHtml($hasil['html'], $hasil['charset'] ?? null);
        $analisis->update([
            'skor_isi' => $nilai['skor'], 'status_isi' => $nilai['status'],
            'alasan_isi' => $nilai['alasan'], 'judul_halaman' => $nilai['judul_halaman'], 'waktu_isi' => now(),
        ]);

        return back()->with('status', $nilai['skor'] === null
            ? 'Isi halaman terlalu sedikit untuk dinilai. Periksa manual.'
            : 'Penilaian isi selesai. Skor kepercayaan isi: '.(100 - $nilai['skor']).'/100.');
    }

    public function update(Request $request, Laporan $laporan, PenyimpanFoto $penyimpan)
    {
        $data = $request->validate([
            'status_cek' => ['required', 'in:asli,hoax'],
            'kesimpulan' => ['required', 'string', 'max:2000'],
            'foto' => ['nullable', 'array', 'max:3'],
            'foto.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'foto.max' => 'Maksimal 3 foto bukti.',
            'foto.*.image' => 'Berkas harus berupa foto.',
            'foto.*.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'foto.*.max' => 'Setiap foto maksimal 3 MB.',
            'foto.*.uploaded' => 'Foto gagal diunggah. Ukurannya mungkin melebihi batas server.',
        ]);

        $berkas = [];

        try {
            foreach ($request->file('foto', []) as $file) {
                $nama = bin2hex(random_bytes(20)).'.jpg';
                $jalur = Storage::disk('local')->path('bukti/'.$nama);
                $berkas[] = $nama;
                $sumber = $file->getRealPath();
                if ($sumber === false) {
                    throw new \RuntimeException('Foto tidak bisa dibaca.');
                }
                $penyimpan->simpan($sumber, $jalur);
            }
        } catch (\RuntimeException $e) {
            $this->hapusFoto($berkas);

            return back()->withErrors(['foto' => $e->getMessage()])->withInput();
        } catch (\Throwable $e) {
            $this->hapusFoto($berkas);
            throw $e;
        }

        try {
            DB::transaction(function () use ($laporan, $data, $berkas) {
                $laporan->update([
                    'status_cek' => $data['status_cek'],
                    'id_admin' => Auth::guard('admin')->id(),
                ]);

                HasilCek::updateOrCreate(
                    ['id_laporan' => $laporan->id_laporan],
                    ['kesimpulan' => $data['kesimpulan'], 'tanggal_publikasi' => now()]
                );

                if ($berkas !== []) {
                    $komentar = $laporan->komentar()->create([
                        'id_admin' => Auth::guard('admin')->id(),
                        'isi' => null,
                        'waktu_komentar' => now(),
                    ]);

                    foreach ($berkas as $nama) {
                        $komentar->bukti()->create(['berkas' => $nama]);
                    }
                }
            });
        } catch (\Throwable $e) {
            $this->hapusFoto($berkas);
            throw $e;
        }

        return redirect()->route('admin.dashboard')
            ->with('status', 'Hasil pemeriksaan tersimpan.');
    }

    private function hapusFoto(array $berkas): void
    {
        $disk = Storage::disk('local');

        foreach ($berkas as $nama) {
            $path = 'bukti/'.$nama;
            if ($disk->exists($path) && ! $disk->delete($path)) {
                report(new \RuntimeException('Gagal membersihkan foto bukti sementara.'));
            }
        }
    }
}
