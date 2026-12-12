@extends('layouts.app')
@section('title', 'Riwayat Link - Melawan Hoax')

@section('content')
<section class="auth">
  <div class="kartu super-lebar">
    <div class="dots"><span></span><span></span><span></span></div>
    <h2>Halo, {{ $pengguna->nama }}</h2>
    <p class="sub">Berikut riwayat link yang pernah Anda kirim. Ingin cek link baru? Buka <a href="{{ route('home') }}">halaman utama</a>.</p>

    @if (session('status'))<div class="pesan ok">{{ session('status') }}</div>@endif

        @php [$belumSelesai, $selesai] = $laporan->getCollection()->partition(fn ($x) => $x->status_cek === null); @endphp

    @foreach ([['Belum selesai', $belumSelesai, false], ['Sudah selesai (hanya dibaca)', $selesai, true]] as [$judulBagian, $daftar, $tutup])
      @if ($daftar->isNotEmpty())
        <h3 class="judul-bagian">{{ $judulBagian }} ({{ $daftar->count() }})</h3>
        @foreach ($daftar as $l)
          <article class="riwayat">
            <div class="riwayat-atas">
              <div>
                @if ($l->judul)<strong class="riwayat-judul">{{ $l->judul }}</strong><br>@endif
                @if (preg_match('~^https?://~i', $l->url))
                  <a class="link-biru riwayat-url" href="{{ $l->url }}" target="_blank" rel="noopener noreferrer nofollow"
                    @if ($l->status_cek !== 'asli') onclick="return confirm('Link ini {{ $l->status_cek === 'hoax' ? 'sudah dinilai HOAX' : 'belum diverifikasi' }} dan bisa berbahaya. Tetap buka?');" @endif>{{ $l->url }}</a>
                @else
                  <code class="riwayat-url">{{ $l->url }}</code>
                @endif
              </div>
              @if ($l->status_cek)
                <span class="badge {{ $l->status_cek }}">{{ strtoupper($l->status_cek) }}</span>
              @else
                <span class="badge belum">MENUNGGU</span>
              @endif
            </div>
            <div class="riwayat-waktu">Dikirim {{ $l->waktu_pelaporan->format('d M Y H:i') }}</div>

            @if ($l->hasil)
              <div class="kesimpulan">
                <strong>Kesimpulan admin</strong>
                <p>{{ $l->hasil->kesimpulan }}</p>
                <small>Dipublikasikan {{ $l->hasil->tanggal_publikasi->format('d M Y H:i') }}</small>
              </div>
            @endif

            <a class="tautan-diskusi" href="{{ route('kasus.show', $l) }}">{{ $tutup ? 'Lihat diskusi (hanya dibaca)' : 'Buka diskusi & kirim bukti' }} &rarr;</a>
          </article>
        @endforeach
      @endif
    @endforeach

    @if ($laporan->isEmpty())
      <div class="item"><span class="ikon kuning">↺</span><span>Belum ada link yang Anda kirim. Coba kirim dari halaman utama.</span></div>
    @endif

    @if ($laporan->hasPages())
      <div class="halaman">
        @if ($laporan->onFirstPage()) <span>&larr; Sebelumnya</span>
        @else <a href="{{ $laporan->previousPageUrl() }}">&larr; Sebelumnya</a> @endif
        <span>Halaman {{ $laporan->currentPage() }} dari {{ $laporan->lastPage() }}</span>
        @if ($laporan->hasMorePages()) <a href="{{ $laporan->nextPageUrl() }}">Berikutnya &rarr;</a>
        @else <span>Berikutnya &rarr;</span> @endif
      </div>
    @endif
  </div>
</section>
@endsection