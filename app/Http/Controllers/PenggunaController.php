<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

class PenggunaController extends Controller
{
    public function index()
    {
        $pengguna = Auth::guard('pengguna')->user();

        // Hanya laporan milik pengguna yang sedang login.
        $laporan = $pengguna->laporan()
            ->with('hasil')
            ->latest('waktu_pelaporan')
            ->paginate(10);

        return view('pengguna.dashboard', compact('pengguna', 'laporan'));
    }
}
