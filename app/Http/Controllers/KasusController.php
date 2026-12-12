<?php

namespace App\Http\Controllers;

use App\Models\Komentar;
use App\Models\Laporan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KasusController extends Controller
{
    public function index(Request $request)
    {
        $tampil = $request->query('status') === 'ditutup' ? 'ditutup' : 'terbuka';

        $query = Laporan::withCount('komentar')->latest('waktu_pelaporan');
        $tampil === 'terbuka' ? $query->whereNull('status_cek') : $query->whereNotNull('status_cek');

        $kasus = $query->paginate(10)->withQueryString();

        return view('kasus.index', compact('kasus', 'tampil'));
    }

    public function show(Laporan $laporan)
    {
        $laporan->load(['pengguna', 'hasil']);

        $admin = Auth::guard('admin')->user();
        $pengguna = Auth::guard('pengguna')->user();

        $queryKomentar = $laporan->komentar()
            ->with(['pengguna', 'admin', 'bukti'])
            ->withCount(['penggunaYangMenyukai', 'adminYangMenyukai']);

        if ($admin) {
            $queryKomentar->with([
                'adminYangMenyukai' => fn ($query) => $query->whereKey($admin->getKey()),
            ]);
        }

        if ($pengguna) {
            $queryKomentar->with([
                'penggunaYangMenyukai' => fn ($query) => $query->whereKey($pengguna->getKey()),
            ]);
        }

        $komentar = $queryKomentar
            ->orderBy('waktu_komentar')
            ->orderBy('id_komentar')
            ->get();

        $komentarBerdasarkanInduk = $komentar->groupBy('id_komentar_induk');
        $pasangBalasan = function (Komentar $komentar) use (&$pasangBalasan, $komentarBerdasarkanInduk): void {
            $balasan = $komentarBerdasarkanInduk->get($komentar->getKey(), collect());
            $komentar->setRelation('balasan', $balasan);

            foreach ($balasan as $balasanAnak) {
                $pasangBalasan($balasanAnak);
            }
        };

        $komentarUtama = $komentar->whereNull('id_komentar_induk')->values();
        foreach ($komentarUtama as $komentar) {
            $pasangBalasan($komentar);
        }

        $terbuka = $laporan->terbuka();
        $jumlahKomentar = $komentar->count();

        return view('kasus.show', compact('laporan', 'komentarUtama', 'jumlahKomentar', 'terbuka'));
    }
}
