<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PengaturanController extends Controller
{
    /** Peran yang sedang login: 'admin' atau 'pengguna'. */
    private function peran(): string
    {
        return Auth::guard('admin')->check() ? 'admin' : 'pengguna';
    }

    public function index()
    {
        $peran = $this->peran();
        $akun = Auth::guard($peran)->user();

        return view('pengaturan.index', compact('peran', 'akun'));
    }

    public function updateProfil(Request $request)
    {
        $peran = $this->peran();
        $akun = Auth::guard($peran)->user();

        $data = $request->validateWithBag('profil', [
            'nama' => ['required', 'string', 'max:100'],
            'email' => [
                'required', 'email', 'max:150',
                Rule::unique($peran, 'email')->ignore($akun->getKey(), $akun->getKeyName()),
            ],
        ]);

        $akun->update($data);

        return redirect()->route('pengaturan')->with('status_profil', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $peran = $this->peran();
        $akun = Auth::guard($peran)->user();

        $data = $request->validateWithBag('password', [
            'password_lama' => ['required', 'current_password:'.$peran],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:password_lama'],
        ], [
            'password_lama.current_password' => 'Password lama tidak cocok.',
            'password.different' => 'Password baru harus berbeda dari yang lama.',
        ]);

        $akun->update(['password' => $data['password']]); // di-hash otomatis oleh model
        $request->session()->regenerate();

        return redirect()->route('pengaturan')->with('status_password', 'Password berhasil diganti.');
    }

    /** Hanya pengguna. Admin tidak bisa menghapus diri sendiri agar sistem tidak kehilangan admin. */
    public function hapusAkun(Request $request)
    {
        abort_unless($this->peran() === 'pengguna', 403);

        $request->validateWithBag('hapus', [
            'password_hapus' => ['required', 'current_password:pengguna'],
        ], [
            'password_hapus.current_password' => 'Password tidak cocok.',
        ]);

        $akun = Auth::guard('pengguna')->user();

        Auth::guard('pengguna')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $akun->delete(); // laporan lama tetap ada, id_pengguna menjadi kosong (tamu)

        return redirect()->route('home');
    }
}
