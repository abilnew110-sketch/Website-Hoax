@extends('layouts.app')
@section('title', 'Kasus - Melawan Hoax')

@section('content')
<link rel="stylesheet" href="{{ asset('css/diskusi.css') }}">
<section class="auth">
  <div class="kartu super-lebar">
    <div class="dots"><span></span><span></span><span></span></div>
    <h2>Kasus</h2>
    <p class="sub">Diskusi kasus dapat dibaca siapa saja. Akun terdaftar dapat membalas dan melampirkan foto bukti selama kasus masih terbuka.</p>

    @if (session('status'))<div class="pesan ok">{{ session('status') }}</div>@endif

    <div class="tab">
      <a href="{{ route('kasus.index') }}" @class(['aktif' => $tampil === 'terbuka'])>Terbuka</a>
      <a href="{{ route('kasus.index', ['status' => 'ditutup']) }}" @class(['aktif' => $tampil === 'ditutup'])>Ditutup</a>
    </div>

    @forelse ($kasus as $k)
      <article class="riwayat">
        <div class="riwayat-atas">
          <div>
            <strong class="riwayat-judul">{{ $k->judul ?? '(tanpa judul)' }}</strong><br>
            <code class="riwayat-url">{{ $k->ringkasUrl() }}</code>
          </div>
          @if ($k->status_cek)
            <span class="badge {{ $k->status_cek }}">{{ strtoupper($k->status_cek) }}</span>
          @else
            <span class="badge belum">TERBUKA</span>
          @endif
        </div>
        <div class="riwayat-waktu">Dikirim {{ $k->waktu_pelaporan->format('d M Y H:i') }} &middot; {{ $k->komentar_count }} balasan</div>
        <a class="btn-kecil tombol-buka" href="{{ route('kasus.show', $k) }}">Buka diskusi</a>
      </article>
    @empty
      <div class="item"><span class="ikon kuning">&#8634;</span><span>Tidak ada kasus {{ $tampil === 'terbuka' ? 'terbuka' : 'yang ditutup' }} saat ini.</span></div>
    @endforelse

    @if ($kasus->hasPages())
      <div class="halaman">
        @if ($kasus->onFirstPage()) <span>&larr; Sebelumnya</span>
        @else <a href="{{ $kasus->previousPageUrl() }}">&larr; Sebelumnya</a> @endif
        <span>Halaman {{ $kasus->currentPage() }} dari {{ $kasus->lastPage() }}</span>
        @if ($kasus->hasMorePages()) <a href="{{ $kasus->nextPageUrl() }}">Berikutnya &rarr;</a>
        @else <span>Berikutnya &rarr;</span> @endif
      </div>
    @endif
  </div>
</section>
@endsection
