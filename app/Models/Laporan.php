<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Laporan extends Model
{
    protected $table = 'laporan';

    protected $primaryKey = 'id_laporan';

    public $timestamps = false;

    protected $fillable = ['id_pengguna', 'id_admin', 'judul', 'waktu_pelaporan', 'status_cek', 'url'];

    protected function casts(): array
    {
        return ['waktu_pelaporan' => 'datetime'];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }

    public function analisis(): HasOne
    {
        return $this->hasOne(AnalisisBot::class, 'id_laporan', 'id_laporan');
    }

    public function hasil(): HasOne
    {
        return $this->hasOne(HasilCek::class, 'id_laporan', 'id_laporan');
    }

    public function komentar(): HasMany
    {
        return $this->hasMany(Komentar::class, 'id_laporan', 'id_laporan');
    }

    /** Kasus masih terbuka selama admin belum memutuskan asli/hoax. */
    public function terbuka(): bool
    {
        return $this->status_cek === null;
    }

    /** Domain + path saja (tanpa query/fragment yang bisa memuat token pribadi). */
    public function ringkasUrl(): string
    {
        $p = parse_url($this->url);

        return ($p['host'] ?? $this->url).($p['path'] ?? '');
    }
}
