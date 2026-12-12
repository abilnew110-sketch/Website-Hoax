@extends('layouts.app')
@section('title', 'Diskusi Kasus - Melawan Hoax')

@section('content')
<link rel="stylesheet" href="{{ asset('css/diskusi.css') }}">
@php
  $admin = Auth::guard('admin')->user();
  $pengguna = Auth::guard('pengguna')->user();
@endphp
<section class="auth">
  <div class="kartu super-lebar">
    <div class="dots"><span></span><span></span><span></span></div>
    <a class="kembali" href="{{ route('kasus.index', ['status' => $terbuka ? 'terbuka' : 'ditutup']) }}">&larr; Kembali ke daftar kasus</a>

    <h2>{{ $laporan->judul ?? '(tanpa judul)' }}</h2>
        {{-- Link dibuka di tab baru; yang belum asli diberi konfirmasi karena bisa berbahaya. --}}
    <p class="meta-kasus">
      @if (preg_match('~^https?://~i', $laporan->url))
        <a class="link-biru" href="{{ $laporan->url }}" target="_blank" rel="noopener noreferrer nofollow"
          @if ($laporan->status_cek !== 'asli') onclick="return confirm('Link ini {{ $laporan->status_cek === 'hoax' ? 'sudah dinilai HOAX' : 'belum diverifikasi' }} dan bisa berbahaya. Tetap buka?');" @endif>{{ $laporan->url }}</a>
      @else
        <code>{{ $laporan->url }}</code>
      @endif
    </p>

    @if (session('status'))<div class="pesan ok">{{ session('status') }}</div>@endif

    @if ($terbuka)
      <div class="banner buka">
        Kasus ini <b>masih terbuka</b>.
        @if ($admin || $pengguna)
          Anda bisa membalas dan melampirkan foto bukti sampai admin menutup kasus.
        @else
          Anda dapat melihat diskusi ini. <a href="{{ route('login') }}">Masuk</a> atau <a href="{{ route('daftar') }}">daftar</a> untuk membalas dan melampirkan foto bukti.
        @endif
      </div>
    @else
      <div class="banner tutup">
        Kasus <b>sudah ditutup</b> dengan hasil <span class="badge {{ $laporan->status_cek }}">{{ strtoupper($laporan->status_cek) }}</span>. Balasan baru tidak bisa ditambahkan.
        @if ($laporan->hasil)<p class="kesimpulan-kasus">{{ $laporan->hasil->kesimpulan }}</p>@endif
      </div>
    @endif

    @if ($admin)
      <a class="btn-kecil" href="{{ route('admin.laporan.show', $laporan) }}">Periksa sebagai admin</a>
    @endif

    <h3 class="judul-bagian judul-utas">Balasan ({{ $jumlahKomentar }})</h3>

    <div class="utas">
      @forelse ($komentarUtama as $k)
        @include('kasus.partials.komentar', compact('k', 'laporan', 'admin', 'pengguna', 'terbuka'))
      @empty
        <div class="item"><span class="ikon kuning">&#9993;</span><span>Belum ada balasan. {{ $terbuka ? 'Jadilah yang pertama membalas.' : '' }}</span></div>
      @endforelse
    </div>

    @if ($terbuka && ($admin || $pengguna))
      <form method="POST" action="{{ route('komentar.store', $laporan) }}" enctype="multipart/form-data" class="form form-balas">
        @csrf
        <label class="field">Balasan
          <textarea name="isi" rows="3" maxlength="1000" placeholder="Tulis balasan atau informasi tambahan untuk kasus ini...">{{ old('id_komentar_induk') ? '' : old('isi') }}</textarea>
        </label>
        @error('isi')<div class="pesan err">{{ $message }}</div>@enderror
        @error('id_komentar_induk')<div class="pesan err">{{ $message }}</div>@enderror

        <label class="field">Foto bukti (opsional, maksimal 3)
          <input type="file" name="foto[]" accept="image/jpeg,image/png,image/webp" multiple>
        </label>
        @php $galatFoto = collect($errors->get('foto'))->merge(collect($errors->get('foto.*'))->flatten())->unique(); @endphp
        @foreach ($galatFoto as $m)<div class="pesan err">{{ $m }}</div>@endforeach
        <small class="catatan">Format JPG, PNG, atau WebP, maksimal 3 MB per foto. Foto diproses ulang dan data lokasi (EXIF) dihapus. Jangan mengunggah data pribadi orang lain.</small>

        <button class="btn-utama" type="submit">Kirim balasan</button>
      </form>
    @endif
  </div>
</section>
@endsection
