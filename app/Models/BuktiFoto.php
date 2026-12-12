<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuktiFoto extends Model
{
    protected $table = 'bukti_foto';

    protected $primaryKey = 'id_bukti';

    public $timestamps = false;

    protected $fillable = ['id_komentar', 'berkas'];

    public function komentar(): BelongsTo
    {
        return $this->belongsTo(Komentar::class, 'id_komentar', 'id_komentar');
    }
}
