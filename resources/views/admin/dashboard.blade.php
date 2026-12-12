@extends('layouts.app')
@section('title', 'Dashboard Admin - Melawan Hoax')

@section('content')
<section class="auth">
  <div class="kartu super-lebar">
    <div class="dots"><span></span><span></span><span></span></div>
    <h2>Link yang masuk</h2>
    <p class="sub">Halo, <strong>{{ Auth::guard('admin')->user()->nama }}</strong>. Periksa link yang dikirim masyarakat.</p>

    @if (session('status'))<div class="pesan ok">{{ session('status') }}</div>@endif

    <div class="stat">
      <div><b>{{ $stat['semua'] }}</b><span>Semua</span></div>
      <div class="s-belum"><b>{{ $stat['belum'] }}</b><span>Belum diperiksa</span></div>
      <div class="s-asli"><b>{{ $stat['asli'] }}</b><span>Asli</span></div>
      <div class="s-hoax"><b>{{ $stat['hoax'] }}</b><span>Hoax</span></div>
    </div>

    <div class="tab">
      @foreach (['belum' => 'Belum diperiksa', 'asli' => 'Asli', 'hoax' => 'Hoax', 'semua' => 'Semua'] as $k => $label)
        <a href="{{ route('admin.dashboard', ['status' => $k]) }}" @class(['aktif' => $filter === $k])>{{ $label }}</a>
      @endforeach
    </div>

    <p class="awas">Link terbuka di tab baru. Sebagian link bisa berbahaya, jadi buka dengan hati-hati dan jangan memasukkan data pribadi di sana.</p>

    <div class="urut">Urutkan:
      <a href="{{ route('admin.dashboard', ['status' => $filter]) }}" @class(['aktif' => $urut === 'terbaru'])>Terbaru</a>
      <a href="{{ route('admin.dashboard', ['status' => $filter, 'urut' => 'risiko']) }}" @class(['aktif' => $urut === 'risiko'])>Paling mencurigakan (link)</a>
      <a href="{{ route('admin.dashboard', ['status' => $filter, 'urut' => 'isi']) }}" @class(['aktif' => $urut === 'isi'])>Paling mencurigakan (isi)</a>
    </div>

    <div class="tabel-wrap">
      <table class="tabel">
        <thead>
          <tr><th>Judul</th><th>Link</th><th>Saran bot</th><th>Pelapor</th><th>Waktu</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
          @forelse ($laporan as $l)
            <tr>
              <td class="judul-sel">{{ $l->judul ?? '(tanpa judul)' }}</td>
              <td class="url">
                @if (preg_match('~^https?://~i', $l->url))
                  <a class="link-biru" href="{{ $l->url }}" target="_blank" rel="noopener noreferrer nofollow">{{ $l->url }}</a>
                @else
                  {{ $l->url }}
                @endif
              </td>
              <td class="bot-sel">
                @if ($l->analisis)
                  <span class="bot bot-{{ $l->analisis->kategori }}">{{ $l->analisis->label() }}</span>
                  <small class="skor" title="Skor kepercayaan alamat link (0-100). Makin tinggi makin meyakinkan.">kepercayaan {{ $l->analisis->kepercayaan() }}</small>
                  @if (($jumlah[$l->url] ?? 1) > 1)<small class="ramai">dilaporkan {{ $jumlah[$l->url] }}&times;</small>@endif
                  {{-- Skor kepercayaan isi berita: hanya angka. Alasan lengkap ada di halaman Periksa. --}}
                  @if ($l->analisis->skor_isi !== null)
                    <span class="isi isi-{{ $l->analisis->kelasIsi() }}" title="Skor kepercayaan isi berita (0-100). Makin tinggi makin meyakinkan.">Isi: {{ $l->analisis->kepercayaanIsi() }}</span>
                  @elseif ($l->analisis->status_isi)
                    <span class="isi isi-none" title="{{ $l->analisis->alasan_isi[0] ?? '' }}">Isi: tidak terbaca</span>
                  @endif
                  <details class="alasan"><summary>Alasan</summary>
                    <ul>@foreach ($l->analisis->alasan as $a)<li>{{ $a }}</li>@endforeach</ul>
                  </details>
                @else
                  <span class="bot bot-belum">Belum dianalisis</span>
                @endif
              </td>
              <td>{{ $l->pengguna->nama ?? 'Tamu' }}</td>
              <td class="nowrap">{{ $l->waktu_pelaporan->format('d M Y H:i') }}</td>
              <td>
                @if ($l->status_cek)
                  <span class="badge {{ $l->status_cek }}">{{ strtoupper($l->status_cek) }}</span>
                @else
                  <span class="badge belum">BELUM</span>
                @endif
              </td>
              <td><a class="btn-kecil" href="{{ route('admin.laporan.show', $l) }}">{{ $l->status_cek ? 'Ubah' : 'Periksa' }}</a></td>
            </tr>
          @empty
            <tr><td colspan="7" class="kosong">Tidak ada link pada kategori ini.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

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