<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HasilCek extends Model
{
    protected $table = 'hasil_cek';

    protected $primaryKey = 'id_hasil';

    public $timestamps = false;

    protected $fillable = ['id_laporan', 'tanggal_publikasi', 'kesimpulan'];

    protected function casts(): array
    {
        return ['tanggal_publikasi' => 'datetime'];
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class, 'id_laporan', 'id_laporan');
    }
}
