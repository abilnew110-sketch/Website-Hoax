<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Komentar extends Model
{
    protected $table = 'komentar';

    protected $primaryKey = 'id_komentar';

    public $timestamps = false;

    protected $fillable = ['id_laporan', 'id_pengguna', 'id_admin', 'id_komentar_induk', 'isi', 'waktu_komentar'];

    protected function casts(): array
    {
        return ['waktu_komentar' => 'datetime'];
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class, 'id_laporan', 'id_laporan');
    }

    public function komentarInduk(): BelongsTo
    {
        return $this->belongsTo(self::class, 'id_komentar_induk', 'id_komentar');
    }

    public function balasan(): HasMany
    {
        return $this->hasMany(self::class, 'id_komentar_induk', 'id_komentar');
    }

    public function penggunaYangMenyukai(): BelongsToMany
    {
        return $this->belongsToMany(Pengguna::class, 'suka_komentar', 'id_komentar', 'id_pengguna');
    }

    public function adminYangMenyukai(): BelongsToMany
    {
        return $this->belongsToMany(Admin::class, 'suka_komentar', 'id_komentar', 'id_admin');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }

    public function bukti(): HasMany
    {
        return $this->hasMany(BuktiFoto::class, 'id_komentar', 'id_komentar');
    }

    public function namaPenulis(): string
    {
        return $this->admin?->nama ?? $this->pengguna?->nama ?? 'Akun yang sudah dihapus';
    }
}
