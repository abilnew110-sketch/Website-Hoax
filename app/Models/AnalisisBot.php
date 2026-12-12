<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalisisBot extends Model
{
    protected $table = 'analisis_bot';

    protected $primaryKey = 'id_analisis';

    public $timestamps = false;

    protected $fillable = ['id_laporan', 'skor', 'kategori', 'alasan', 'domain', 'waktu_analisis',
        'skor_isi', 'status_isi', 'alasan_isi', 'judul_halaman', 'waktu_isi'];

    protected function casts(): array
    {
        return ['alasan' => 'array', 'alasan_isi' => 'array', 'waktu_analisis' => 'datetime', 'waktu_isi' => 'datetime'];
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class, 'id_laporan', 'id_laporan');
    }

    /**
     * SKOR KEPERCAYAAN untuk ditampilkan: 0-100, makin BESAR makin meyakinkan (kemungkinan asli).
     * Di database yang tersimpan adalah skor RISIKO (makin besar makin mencurigakan),
     * jadi tampilan = 100 - risiko. Jangan membalik data di database.
     *
     * Ada batas atas agar skor tidak menyesatkan: bot hanya membaca alamat/gaya tulisan dan tidak
     * memeriksa fakta, jadi tidak ada yang bisa mendapat 100.
     *  - link: maks 95 bila domain tepercaya / pernah diputuskan asli; selain itu maks 70
     *    (domain belum dikenal tanpa ciri aneh bukan berarti terbukti baik).
     *  - isi berita: maks 95.
     */
    public function kepercayaan(): int
    {
        $batas = $this->kategori === 'kemungkinan_asli' ? 95 : 70;

        return min($batas, 100 - (int) $this->skor);
    }

    public function kepercayaanIsi(): ?int
    {
        return $this->skor_isi === null ? null : min(95, 100 - (int) $this->skor_isi);
    }

    /** Kelas warna untuk skor isi (berdasarkan risiko): tinggi >= 60, sedang >= 35, rendah selainnya; 'none' jika tidak ada skor. */
    public function kelasIsi(): string
    {
        return match (true) {
            $this->skor_isi === null => 'none',
            $this->skor_isi >= 60 => 'tinggi',
            $this->skor_isi >= 35 => 'sedang',
            default => 'rendah',
        };
    }

    public function label(): string
    {
        return match ($this->kategori) {
            'berbahaya' => 'Sangat mencurigakan',
            'mencurigakan' => 'Mencurigakan',
            'kemungkinan_asli' => 'Kemungkinan asli',
            default => 'Perlu dicek manual',
        };
    }
}
