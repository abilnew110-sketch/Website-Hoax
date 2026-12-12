@extends('layouts.app')

@section('content')
@php $bolehKirim = Auth::guard('pengguna')->check(); @endphp
<section class="hero">
  <div>
    <div class="eyebrow">Mari kenalan dengan</div>
    <h1>Melawan<br>Hoax</h1>
    <p class="lead">Website pengecek informasi dan link yang mencurigakan.</p>
  </div>

  <div class="kartu">
    <div class="dots"><span></span><span></span><span></span></div>

    <form class="cari-form" method="POST" action="{{ route('cek') }}">
      @csrf
      <label class="kotak">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#1b3a6b" stroke-width="3" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
        <input type="text" name="judul" value="{{ old('judul', $judulTertunda ?? '') }}" maxlength="200"
               placeholder="Judul yang ingin dilaporkan" aria-label="Judul yang ingin dilaporkan" required @disabled(! $bolehKirim)>
      </label>
      @error('judul')<div class="pesan err">{{ $message }}</div>@enderror

      <div class="cari">
        <label class="kotak">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#1b3a6b" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></svg>
          <input type="text" inputmode="url" name="url" value="{{ old('url', $urlTertunda ?? '') }}" maxlength="2048"
                 placeholder="Tempel link di sini (hanya link)" aria-label="Link" autocomplete="off" required @disabled(! $bolehKirim)>
        </label>
        <button type="submit" aria-label="Kirim laporan" @disabled(! $bolehKirim)>&rarr;</button>
      </div>
      @error('url')<div class="pesan err">{{ $message }}</div>@enderror
    </form>

    @if (! $bolehKirim)
      <div class="pesan info">
        @if (Auth::guard('admin')->check())
          Akun admin tidak dapat mengirim laporan. Masuk sebagai pengguna untuk mengirim link.
        @else
          Hanya akun terdaftar yang dapat mengirim link.
          <a href="{{ route('login') }}">Masuk</a> atau <a href="{{ route('daftar') }}">daftar</a> dulu.
        @endif
      </div>
    @endif

    @if (session('status'))<div class="pesan ok">{{ session('status') }}</div>@endif

    <div class="status-list">
      <section>
        <h3>Sedang diperiksa</h3>
        @forelse ($berjalan as $b)
          <div class="item">
            <span class="ikon kuning">&hellip;</span>
            <span class="url">
              <strong class="judul-kecil">{{ $b['judul'] }}</strong><br>
              <small class="url-kecil">{{ $b['url'] }}</small><br>
              <a class="tautan-diskusi" href="{{ route('kasus.show', $b['id']) }}">Buka diskusi &rarr;</a>
            </span>
            <span class="badge belum">MENUNGGU</span>
          </div>
        @empty
          <div class="item"><span class="ikon teal">&#10003;</span><span>Tidak ada kasus yang sedang menunggu.</span></div>
        @endforelse
      </section>

      <section>
        <h3>Sudah selesai diperiksa</h3>
        @forelse ($terbaru as $laporan)
          <div class="item">
            <span class="ikon {{ $laporan['status'] === 'asli' ? 'teal' : 'kuning' }}">{{ $laporan['status'] === 'asli' ? '✓' : '!' }}</span>
            <span class="url">
              <strong class="judul-kecil">{{ $laporan['judul'] }}</strong><br>
              @if ($laporan['tautan'])
                <small class="url-kecil"><a class="link-biru" href="{{ $laporan['tautan'] }}" target="_blank" rel="noopener noreferrer nofollow"
                  @if ($laporan['status'] === 'hoax') onclick="return confirm('Link ini sudah dinilai HOAX dan bisa berbahaya. Tetap buka?');" @endif>{{ $laporan['url'] }}</a></small>
              @else
                <small class="url-kecil">{{ $laporan['url'] }}</small>
              @endif
              <br><a class="tautan-diskusi" href="{{ route('kasus.show', $laporan['id']) }}">Lihat diskusi</a>
            </span>
            <span class="badge {{ $laporan['status'] }}">{{ strtoupper($laporan['status']) }}</span>
          </div>
        @empty
          <div class="item"><span class="ikon teal">✓</span><span>Setiap URL yang dikirimkan sudah dilakukan pengecekan</span></div>
          <div class="item"><span class="ikon kuning">↺</span><span>Historinya masuk ke sini</span></div>
        @endforelse
      </section>
    </div>
  </div>
</section>
@endsection