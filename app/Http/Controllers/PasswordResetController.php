<?php

namespace App\Http\Controllers;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class PasswordResetController extends Controller
{
    private function broker(string $peran)
    {
        return Password::broker($peran === 'admin' ? 'admins' : 'penggunas');
    }

    public function showLupa()
    {
        return view('auth.lupa');
    }

    public function kirimLink(Request $request)
    {
        $data = $request->validate([
            'peran' => ['required', 'in:admin,pengguna'],
            'email' => ['required', 'email'],
        ]);

        $this->broker($data['peran'])->sendResetLink(['email' => $data['email']]);

        // Pesan sama apa pun hasilnya, supaya orang tidak bisa menebak email mana yang terdaftar.
        return back()->with('status', 'Jika email itu terdaftar, link untuk mengatur ulang password sudah dikirim. Periksa kotak masuk Anda.');
    }

    public function showReset(Request $request, string $peran, string $token)
    {
        return view('auth.reset', [
            'peran' => $peran,
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(Request $request, string $peran)
    {
        abort_unless(in_array($peran, ['admin', 'pengguna'], true), 404);

        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = $this->broker($peran)->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($akun, string $password) {
                $akun->forceFill(['password' => $password])->save(); // di-hash oleh model
                event(new PasswordReset($akun));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login', ['peran' => $peran])
                ->with('status', 'Password berhasil diganti. Silakan masuk dengan password baru.');
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => 'Link tidak valid atau sudah kedaluwarsa. Silakan minta link baru.']);
    }
}
