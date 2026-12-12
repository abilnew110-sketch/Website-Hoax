<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.masuk');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'peran' => ['required', 'in:admin,pengguna'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $peran = $data['peran'];
        $lain = $peran === 'admin' ? 'pengguna' : 'admin';

        if (Auth::guard($peran)->attempt(
            ['email' => $data['email'], 'password' => $data['password']],
            $request->boolean('ingat')
        )) {
            Auth::guard($lain)->logout();      // satu peran aktif per sesi
            $request->session()->regenerate(); // cegah session fixation

            // Pengguna yang tadi mengirim link sebelum login: kembali ke beranda
            // supaya link yang diketik terisi lagi dan tinggal dikirim.
            if ($peran === 'pengguna' && $request->session()->has('url_tertunda')) {
                return redirect()->route('home');
            }

            return redirect()->intended(
                route($peran === 'admin' ? 'admin.dashboard' : 'pengguna.dashboard')
            );
        }

        return back()
            ->withInput($request->only('email', 'peran'))
            ->withErrors(['email' => 'Email atau password salah.']);
    }

    public function showDaftar()
    {
        return view('auth.daftar');
    }

    public function daftar(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:pengguna,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $pengguna = Pengguna::create($data); // password di-hash otomatis oleh model

        Auth::guard('admin')->logout();
        Auth::guard('pengguna')->login($pengguna);
        $request->session()->regenerate();

        return redirect()->route('pengguna.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();
        Auth::guard('pengguna')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
