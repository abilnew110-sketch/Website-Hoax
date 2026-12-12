@extends('layouts.app')
@section('title', 'Pengaturan Akun - Melawan Hoax')

@section('content')
<section class="auth">
  <div class="tumpuk">

    <div class="kartu">
      <div class="dots"><span></span><span></span><span></span></div>
      <h2>Pengaturan akun</h2>
      <p class="sub">Masuk sebagai <strong>{{ $akun->email }}</strong> <span class="peran-label">{{ $peran === 'admin' ? 'Admin' : 'Pengguna' }}</span></p>
      <a class="kembali" href="{{ $peran === 'admin' ? route('admin.dashboard') : route('pengguna.dashboard') }}">&larr; Kembali ke dashboard</a>
    </div>

    {{-- Profil --}}
    <div class="kartu">
      <h3 class="judul-bagian">Profil</h3>
      @if (session('status_profil'))<div class="pesan ok">{{ session('status_profil') }}</div>@endif

      <form method="POST" action="{{ route('pengaturan.profil') }}" class="form">
        @csrf
        @method('PUT')
        <label class="field">Nama
          <input type="text" name="nama" value="{{ old('nama', $akun->nama) }}" required autocomplete="name">
        </label>
        @error('nama', 'profil')<div class="pesan err">{{ $message }}</div>@enderror

        <label class="field">Email
          <input type="email" name="email" value="{{ old('email', $akun->email) }}" required autocomplete="email">
        </label>
        @error('email', 'profil')<div class="pesan err">{{ $message }}</div>@enderror

        <button class="btn-utama" type="submit">Simpan profil</button>
      </form>
    </div>

    {{-- Password --}}
    <div class="kartu">
      <h3 class="judul-bagian">Ganti password</h3>
      @if (session('status_password'))<div class="pesan ok">{{ session('status_password') }}</div>@endif

      <form method="POST" action="{{ route('pengaturan.password') }}" class="form">
        @csrf
        @method('PUT')
        <label class="field">Password lama
          <input type="password" name="password_lama" required autocomplete="current-password">
        </label>
        @error('password_lama', 'password')<div class="pesan err">{{ $message }}</div>@enderror

        <label class="field">Password baru (minimal 8 karakter)
          <input type="password" name="password" required autocomplete="new-password">
        </label>
        @error('password', 'password')<div class="pesan err">{{ $message }}</div>@enderror

        <label class="field">Ulangi password baru
          <input type="password" name="password_confirmation" required autocomplete="new-password">
        </label>

        <button class="btn-utama" type="submit">Ganti password</button>
      </form>
    </div>

    {{-- Hapus akun: hanya pengguna --}}
    @if ($peran === 'pengguna')
    <div class="kartu bahaya">
      <h3 class="judul-bagian">Hapus akun</h3>
      <p class="sub">Akun Anda akan dihapus permanen. Link yang pernah Anda kirim tetap tersimpan, tetapi tidak lagi terhubung ke nama Anda.</p>

      <form method="POST" action="{{ route('pengaturan.hapus') }}" class="form"
            onsubmit="return confirm('Yakin ingin menghapus akun ini secara permanen?');">
        @csrf
        @method('DELETE')
        <label class="field">Masukkan password untuk konfirmasi
          <input type="password" name="password_hapus" required autocomplete="current-password">
        </label>
        @error('password_hapus', 'hapus')<div class="pesan err">{{ $message }}</div>@enderror

        <button class="btn-bahaya" type="submit">Hapus akun saya</button>
      </form>
    </div>
    @endif

  </div>
</section>
@endsection
