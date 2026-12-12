@extends('layouts.app')
@section('title', 'Periksa Link - Melawan Hoax')

@section('content')
<section class="auth">
  <div class="kartu lebar">
    <div class="dots"><span></span><span></span><span></span></div>
    <h2>Periksa link</h2>

    <div class="rincian">
      <div><span>Judul yang dilaporkan</span><strong>{{ $laporan->judul ?? '(tanpa judul)' }}</strong></div>
      <div><span>Link (buka dengan hati-hati)</span>
        @if (preg_match('~^https?://~i', $laporan->url))
          <a class="link-biru" href="{{ $laporan->url }}" target="_blank" rel="noopener noreferrer nofollow">{{ $laporan->url }}</a>
        @else
          <code>{{ $laporan->url }}</code>
        @endif
      </div>
      <div><span>Pelapor</span>{{ $laporan->pengguna->nama ?? 'Tamu' }}</div>
      <div><span>Waktu pelaporan</span>{{ $laporan->waktu_pelaporan->format('d M Y H:i') }}</div>
      @if ($laporan->admin)
        <div><span>Terakhir diperiksa oleh</span>{{ $laporan->admin->nama }}</div>
      @endif
    </div>

    @if ($laporan->analisis)
      <div class="kotak-bot bot-{{ $laporan->analisis->kategori }}">
        <div class="kotak-bot-atas">
          <strong>Saran bot: {{ $laporan->analisis->label() }}</strong>
          <span>kepercayaan {{ $laporan->analisis->kepercayaan() }}/100</span>
        </div>
        <ul>@foreach ($laporan->analisis->alasan as $a)<li>{{ $a }}</li>@endforeach</ul>
        <small>Ini hanya saran otomatis dari alamat link. Bot tidak membuka isi link. Keputusan akhir ada di tangan Anda.</small>
      </div>
    @endif

    @if (session('status'))<div class="pesan ok">{{ session('status') }}</div>@endif

    <div class="kotak-isi isi-{{ $laporan->analisis?->kelasIsi() ?? 'none' }}">
      <div class="kotak-bot-atas">
        <strong>Kepercayaan isi berita</strong>
        @if ($laporan->analisis?->skor_isi !== null)
          <span class="skor-besar">{{ $laporan->analisis->kepercayaanIsi() }}<small>/100</small></span>
        @endif
      </div>

      @if ($laporan->analisis?->status_isi)
        @if ($laporan->analisis->judul_halaman)
          <p class="judul-halaman">Judul di halaman: <em>{{ $laporan->analisis->judul_halaman }}</em></p>
        @endif
        <details @if ($laporan->analisis->skor_isi === null) open @endif>
          <summary>Rincian penilaian</summary>
          <ul>@foreach (($laporan->analisis->alasan_isi ?? []) as $a)<li>{{ $a }}</li>@endforeach</ul>
        </details>
        <small>Dinilai {{ $laporan->analisis->waktu_isi?->format('d M Y H:i') }}.</small>
      @else
        <p class="sub">Belum dinilai. Bot akan membaca halaman berita lalu menilai gaya penulisannya.</p>
      @endif

      <form method="POST" action="{{ route('admin.laporan.isi', $laporan) }}">
        @csrf
        <button type="submit" class="btn-kecil">{{ $laporan->analisis?->status_isi ? 'Nilai ulang isi' : 'Nilai isi berita' }}</button>
      </form>
      <small class="catatan-isi">Makin tinggi skor, makin meyakinkan gaya penulisannya. Skor ini menilai <b>gaya penulisan</b> (sensasional, ajakan menyebar, sumber kabur, dll), bukan memeriksa fakta, jadi skor tinggi bukan jaminan asli. Gunakan hanya sebagai petunjuk.</small>
    </div>

    <form method="POST" action="{{ route('admin.laporan.update', $laporan) }}" class="form" enctype="multipart/form-data">
      @csrf
      @method('PUT')
      @php $status = old('status_cek', $laporan->status_cek); @endphp

      <div class="peran" role="radiogroup" aria-label="Hasil pemeriksaan">
        <label><input type="radio" name="status_cek" value="asli" @checked($status === 'asli') required><span>Asli</span></label>
        <label><input type="radio" name="status_cek" value="hoax" @checked($status === 'hoax')><span>Hoax</span></label>
      </div>
      @error('status_cek')<div class="pesan err">{{ $message }}</div>@enderror

      <label class="field">Kesimpulan (akan dipublikasikan)
        <textarea name="kesimpulan" rows="5" required maxlength="2000"
          placeholder="Jelaskan mengapa link ini asli atau hoax, dan fakta yang benar.">{{ old('kesimpulan', $laporan->hasil->kesimpulan ?? '') }}</textarea>
      </label>
      @error('kesimpulan')<div class="pesan err">{{ $message }}</div>@enderror

      <label class="field">Foto bukti (opsional, maksimal 3)
        <input type="file" name="foto[]" accept="image/jpeg,image/png,image/webp" multiple>
      </label>
      @php $galatFoto = collect($errors->get('foto'))->merge(collect($errors->get('foto.*'))->flatten())->unique(); @endphp
      @foreach ($galatFoto as $m)<div class="pesan err">{{ $m }}</div>@endforeach
      <small>JPG, PNG, atau WebP, maksimal 3 MB per foto. Foto akan tampil di diskusi kasus.</small>

      <button class="btn-utama" type="submit">Simpan hasil</button>
    </form>

    <p class="alt"><a href="{{ route('admin.dashboard') }}">&larr; Kembali ke daftar</a></p>
  </div>
</section>
@endsection
