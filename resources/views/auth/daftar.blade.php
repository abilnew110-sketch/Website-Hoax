@extends('layouts.app')
@section('title', 'Daftar - Melawan Hoax')

@section('content')
<section class="auth">
  <div class="kartu">
    <div class="dots"><span></span><span></span><span></span></div>
    <h2>Daftar</h2>

    <form method="POST" action="{{ route('daftar.proses') }}" class="form">
      @csrf
      <label class="field">Nama
        <input type="text" name="nama" value="{{ old('nama') }}" required autofocus autocomplete="name">
      </label>
      @error('nama')<div class="pesan err">{{ $message }}</div>@enderror

      <label class="field">Email
        <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
      </label>
      @error('email')<div class="pesan err">{{ $message }}</div>@enderror

      <label class="field">Password (minimal 8 karakter)
        <input type="password" name="password" required autocomplete="new-password">
      </label>
      @error('password')<div class="pesan err">{{ $message }}</div>@enderror

      <label class="field">Ulangi password
        <input type="password" name="password_confirmation" required autocomplete="new-password">
      </label>

      <button class="btn-utama" type="submit">Daftar</button>
    </form>

    <p class="alt">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
  </div>
</section>
@endsection
