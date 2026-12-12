<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'Melawan Hoax')</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;700&family=Lora:wght@700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/melawan-hoax.css') }}">
</head>
<body>
  @php
    $admin = Auth::guard('admin')->user();
    $pengguna = Auth::guard('pengguna')->user();
    $yangLogin = $admin ?? $pengguna;
  @endphp
  <nav class="nav">
    <a class="brand" href="{{ url('/') }}"><i></i> Melawan Hoax</a>
    <ul>
      <li><a class="link" href="{{ url('/') }}">Beranda</a></li>
      <li><a class="link" href="{{ route('kasus.index') }}">Diskusi</a></li>
      @if ($yangLogin)
        <li><a class="link" href="{{ $admin ? route('admin.dashboard') : route('pengguna.dashboard') }}">
          {{ $yangLogin->nama }} <small>({{ $admin ? 'Admin' : 'Pengguna' }})</small></a></li>
        <li><a class="link" href="{{ route('pengaturan') }}">Pengaturan</a></li>
        <li>
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="link btn-keluar">Keluar</button>
          </form>
        </li>
      @else
        <li><a class="link btn-masuk" href="{{ route('login') }}">Masuk</a></li>
      @endif
    </ul>
  </nav>

  @yield('content')

  <footer class="footer">Meluruskan informasi yang salah, agar semua orang tahu sesuai apa adanya.</footer>
</body>
</html>
