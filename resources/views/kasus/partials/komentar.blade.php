<article class="balasan @if ($k->id_admin) dari-admin @endif" id="k{{ $k->id_komentar }}">
  <div class="balasan-kepala">
    <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($k->namaPenulis(), 0, 1)) }}</span>
    <div class="penulis">
      <strong>{{ $k->namaPenulis() }}</strong>
      @if ($k->id_admin)<span class="label-admin">Admin</span>@endif
      <small>{{ $k->waktu_komentar->format('d M Y H:i') }}</small>
    </div>
    @if ($admin || ($pengguna && $k->id_pengguna === $pengguna->getKey() && $terbuka))
      <form method="POST" action="{{ route('komentar.destroy', $k) }}" onsubmit="return confirm('Hapus balasan ini?');">
        @csrf
        @method('DELETE')
        <button class="hapus" type="submit">Hapus</button>
      </form>
    @endif
  </div>

  @if ($k->isi)<p class="balasan-isi">{{ $k->isi }}</p>@endif

  @if ($k->bukti->isNotEmpty())
    <div class="foto-grid">
      @foreach ($k->bukti as $b)
        <a href="{{ route('bukti.tampil', $b) }}" target="_blank" rel="noopener">
          <img src="{{ route('bukti.tampil', $b) }}" alt="Foto bukti dari {{ $k->namaPenulis() }}" loading="lazy">
        </a>
      @endforeach
    </div>
  @endif

  <div class="balasan-aksi">
    @if ($admin || $pengguna)
      @php $sudahDisukai = $admin ? $k->adminYangMenyukai->isNotEmpty() : $k->penggunaYangMenyukai->isNotEmpty(); @endphp
      <form method="POST" action="{{ route('komentar.like', $k) }}" class="form-like">
        @csrf
        <button type="submit" class="tombol-like @if ($sudahDisukai) aktif @endif" aria-pressed="{{ $sudahDisukai ? 'true' : 'false' }}">
          <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M7 10v11H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3Zm0 0 4-8a3 3 0 0 1 2 3v3h5.3a2 2 0 0 1 2 2.4l-1.5 9a2 2 0 0 1-2 1.6H7" />
          </svg>
          <span class="jumlah-like">{{ $k->pengguna_yang_menyukai_count + $k->admin_yang_menyukai_count }}</span>
          <span class="sr-only">{{ $sudahDisukai ? 'Batalkan like' : 'Sukai komentar' }}</span>
        </button>
      </form>
    @else
      <span class="tombol-like statis" aria-label="Jumlah like">
        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <path d="M7 10v11H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3Zm0 0 4-8a3 3 0 0 1 2 3v3h5.3a2 2 0 0 1 2 2.4l-1.5 9a2 2 0 0 1-2 1.6H7" />
        </svg>
        <span class="jumlah-like">{{ $k->pengguna_yang_menyukai_count + $k->admin_yang_menyukai_count }}</span>
      </span>
    @endif

    @if ($terbuka && ($admin || $pengguna))
      <details class="form-balas-komentar" @if ((string) old('id_komentar_induk') === (string) $k->getKey()) open @endif>
        <summary>Balas komentar</summary>
        <form method="POST" action="{{ route('komentar.store', $laporan) }}" enctype="multipart/form-data">
          @csrf
          <input type="hidden" name="id_komentar_induk" value="{{ $k->id_komentar }}">
          <label class="field">Balasan
            <textarea name="isi" rows="2" maxlength="1000" placeholder="Tulis balasan...">{{ (string) old('id_komentar_induk') === (string) $k->getKey() ? old('isi') : '' }}</textarea>
          </label>
          @if ((string) old('id_komentar_induk') === (string) $k->getKey())
            @error('isi')<div class="pesan err">{{ $message }}</div>@enderror
          @endif

          <label class="field">Foto bukti (opsional, maksimal 3)
            <input type="file" name="foto[]" accept="image/jpeg,image/png,image/webp" multiple>
          </label>
          @if ((string) old('id_komentar_induk') === (string) $k->getKey())
            @php $galatFoto = collect($errors->get('foto'))->merge(collect($errors->get('foto.*'))->flatten())->unique(); @endphp
            @foreach ($galatFoto as $m)<div class="pesan err">{{ $m }}</div>@endforeach
          @endif
          <small class="catatan">JPG, PNG, atau WebP, maksimal 3 MB per foto.</small>
          <button class="btn-utama" type="submit">Kirim balasan</button>
        </form>
      </details>
    @endif
  </div>

  @if ($k->balasan->isNotEmpty())
    <div class="balasan-anak">
      @foreach ($k->balasan as $k)
        @include('kasus.partials.komentar', compact('k', 'laporan', 'admin', 'pengguna', 'terbuka'))
      @endforeach
    </div>
  @endif
</article>
