@extends('layouts.app')
@section('title', 'Password Baru - Melawan Hoax')

@section('content')
<section class="auth">
  <div class="kartu">
    <div class="dots"><span></span><span></span><span></span></div>
    <h2>Buat password baru</h2>

    <form method="POST" action="{{ route('password.update', ['peran' => $peran]) }}" class="form">
      @csrf
      <input type="hidden" name="token" value="{{ $token }}">

      <label class="field">Email
        <input type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email">
      </label>
      @error('email')<div class="pesan err">{{ $message }}</div>@enderror

      <label class="field">Password baru (minimal 8 karakter)
        <input type="password" name="password" required autofocus autocomplete="new-password">
      </label>
      @error('password')<div class="pesan err">{{ $message }}</div>@enderror

      <label class="field">Ulangi password baru
        <input type="password" name="password_confirmation" required autocomplete="new-password">
      </label>

      <button class="btn-utama" type="submit">Simpan password baru</button>
    </form>
  </div>
</section>
@endsection
