<?php

namespace App\Http\Controllers;

use App\Models\BuktiFoto;
use Illuminate\Support\Facades\Storage;

class BuktiController extends Controller
{
    /** Foto bukti disimpan di folder privat dan hanya disajikan lewat sini (wajib login). */
    public function tampil(BuktiFoto $bukti)
    {
        $path = 'bukti/'.$bukti->berkas;
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
