<?php

namespace App\Http\Controllers;

use App\Models\Komentar;
use App\Models\Laporan;
use App\Services\PenyimpanFoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class KomentarController extends Controller
{
    public function store(Request $request, Laporan $laporan, PenyimpanFoto $penyimpan)
    {
        $data = $request->validate([
            'isi' => ['nullable', 'string', 'max:1000'],
            'id_komentar_induk' => [
                'nullable',
                'integer',
                Rule::exists('komentar', 'id_komentar')->where('id_laporan', $laporan->getKey()),
            ],
            'foto' => ['nullable', 'array', 'max:3'],
            'foto.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'isi.max' => 'Balasan maksimal 1000 karakter.',
            'id_komentar_induk.exists' => 'Komentar yang dituju tidak ditemukan pada kasus ini.',
            'foto.max' => 'Maksimal 3 foto per balasan.',
            'foto.*.image' => 'Berkas harus berupa foto.',
            'foto.*.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'foto.*.max' => 'Setiap foto maksimal 3 MB.',
            'foto.*.uploaded' => 'Foto gagal diunggah. Ukurannya mungkin melebihi batas server.',
        ]);

        $isi = trim((string) ($data['isi'] ?? ''));
        $files = $request->file('foto', []);

        if ($isi === '' && count($files) === 0) {
            return back()->withErrors(['isi' => 'Tulis balasan atau lampirkan minimal satu foto.'])->withInput();
        }

        $admin = Auth::guard('admin')->user();
        $pengguna = Auth::guard('pengguna')->user();

        $ditutup = false;
        $tersimpan = []; // berkas baru, dihapus lagi jika ada yang gagal

        try {
            DB::transaction(function () use ($laporan, $isi, $files, $data, $admin, $pengguna, $penyimpan, &$ditutup, &$tersimpan) {
                // Kunci baris agar tidak ada balasan masuk tepat saat admin menutup kasus.
                $l = Laporan::whereKey($laporan->getKey())->lockForUpdate()->firstOrFail();
                if (! $l->terbuka()) {
                    $ditutup = true;

                    return;
                }

                $k = $l->komentar()->create([
                    'id_pengguna' => $admin ? null : $pengguna?->getKey(),
                    'id_admin' => $admin?->getKey(),
                    'id_komentar_induk' => $data['id_komentar_induk'] ?? null,
                    'isi' => $isi !== '' ? $isi : null,
                    'waktu_komentar' => now(),
                ]);

                foreach ($files as $file) {
                    $nama = bin2hex(random_bytes(20)).'.jpg';
                    $jalur = Storage::disk('local')->path('bukti/'.$nama);
                    $penyimpan->simpan($file->getRealPath(), $jalur);
                    $tersimpan[] = $jalur;
                    $k->bukti()->create(['berkas' => $nama]);
                }
            });
        } catch (\RuntimeException $e) {
            $this->hapusBerkas($tersimpan);

            return back()->withErrors(['foto' => $e->getMessage()])->withInput();
        } catch (\Throwable $e) {
            $this->hapusBerkas($tersimpan);
            throw $e;
        }

        if ($ditutup) {
            return redirect()->route('kasus.show', $laporan)
                ->with('status', 'Kasus ini sudah ditutup admin, jadi balasan tidak bisa ditambahkan.');
        }

        return redirect()->route('kasus.show', $laporan)->with('status', 'Balasan terkirim.');
    }

    public function toggleLike(Komentar $komentar)
    {
        $admin = Auth::guard('admin')->user();
        $pengguna = Auth::guard('pengguna')->user();
        abort_unless($admin || $pengguna, 403);

        $namaRelasi = $admin ? 'adminYangMenyukai' : 'penggunaYangMenyukai';
        $idAktor = $admin?->getKey() ?? $pengguna?->getKey();
        $disukai = false;

        DB::transaction(function () use ($komentar, $namaRelasi, $idAktor, &$disukai) {
            $komentarTerkunci = Komentar::query()->lockForUpdate()->findOrFail($komentar->getKey());
            $relasiSuka = $komentarTerkunci->{$namaRelasi}();

            if ($relasiSuka->whereKey($idAktor)->exists()) {
                $relasiSuka->detach($idAktor);

                return;
            }

            $relasiSuka->attach($idAktor);
            $disukai = true;
        });

        return back()->with('status', $disukai ? 'Like ditambahkan.' : 'Like dibatalkan.');
    }

    public function destroy(Komentar $komentar)
    {
        $komentar->load(['laporan', 'bukti']);

        $admin = Auth::guard('admin')->user();
        $pengguna = Auth::guard('pengguna')->user();

        // Admin boleh menghapus balasan apa pun. Pengguna hanya balasannya sendiri, selama kasus terbuka.
        $boleh = $admin
            || ($pengguna && $komentar->id_pengguna === $pengguna->getKey() && $komentar->laporan->terbuka());
        abort_unless($boleh, 403);

        foreach ($komentar->bukti as $b) {
            Storage::disk('local')->delete('bukti/'.$b->berkas);
        }
        $laporan = $komentar->laporan;
        $komentar->delete(); // baris bukti_foto ikut terhapus (cascade)

        return redirect()->route('kasus.show', $laporan)->with('status', 'Balasan dihapus.');
    }

    private function hapusBerkas(array $jalur): void
    {
        foreach ($jalur as $j) {
            @unlink($j);
        }
    }
}
