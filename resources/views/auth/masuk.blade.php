@extends('layouts.app')
@section('title', 'Masuk - Melawan Hoax')

@section('content')
<section class="auth">
  <div class="kartu">
    <div class="dots"><span></span><span></span><span></span></div>
    <h2>Masuk</h2>

    @if (session('status'))<div class="pesan ok">{{ session('status') }}</div>@endif

    <form method="POST" action="{{ route('login.proses') }}" class="form">
      @csrf
      @php $peran = old('peran', request('peran', 'pengguna')); @endphp

      <div class="peran" role="radiogroup" aria-label="Masuk sebagai">
        <label><input type="radio" name="peran" value="pengguna" @checked($peran === 'pengguna')><span>Pengguna</span></label>
        <label><input type="radio" name="peran" value="admin" @checked($peran === 'admin')><span>Admin</span></label>
      </div>

      <label class="field">Email
        <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
      </label>
      @error('email')<div class="pesan err">{{ $message }}</div>@enderror
      @error('peran')<div class="pesan err">{{ $message }}</div>@enderror

      <label class="field">Password
        <input type="password" name="password" required autocomplete="current-password">
      </label>

      <div class="lupa"><a href="{{ route('password.request') }}">Lupa password?</a></div>

      <label class="cek"><input type="checkbox" name="ingat" value="1"> Ingat saya</label>

      <button class="btn-utama" type="submit">Masuk</button>
    </form>

    <p class="alt">Belum punya akun? <a href="{{ route('daftar') }}">Daftar sebagai pengguna</a></p>
  </div>
</section>
@endsection
