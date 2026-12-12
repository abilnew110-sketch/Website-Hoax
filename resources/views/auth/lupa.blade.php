@extends('layouts.app')
@section('title', 'Lupa Password - Melawan Hoax')

@section('content')
<section class="auth">
  <div class="kartu">
    <div class="dots"><span></span><span></span><span></span></div>
    <h2>Lupa password</h2>
    <p class="sub">Masukkan email akun Anda. Kami kirimkan link untuk membuat password baru.</p>

    @if (session('status'))<div class="pesan ok">{{ session('status') }}</div>@endif

    <form method="POST" action="{{ route('password.email') }}" class="form">
      @csrf
      @php $peran = old('peran', 'pengguna'); @endphp

      <div class="peran" role="radiogroup" aria-label="Jenis akun">
        <label><input type="radio" name="peran" value="pengguna" @checked($peran === 'pengguna')><span>Pengguna</span></label>
        <label><input type="radio" name="peran" value="admin" @checked($peran === 'admin')><span>Admin</span></label>
      </div>

      <label class="field">Email
        <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
      </label>
      @error('email')<div class="pesan err">{{ $message }}</div>@enderror
      @error('peran')<div class="pesan err">{{ $message }}</div>@enderror

      <button class="btn-utama" type="submit">Kirim link reset</button>
    </form>

    <p class="alt"><a href="{{ route('login') }}">&larr; Kembali ke halaman masuk</a></p>
  </div>
</section>
@endsection
