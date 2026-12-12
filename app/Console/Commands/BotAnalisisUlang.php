<?php

namespace App\Console\Commands;

use App\Models\Laporan;
use App\Services\BotAnalyzer;
use Illuminate\Console\Command;

class BotAnalisisUlang extends Command
{
    protected $signature = 'bot:analisis-ulang {--semua : Analisis ulang SEMUA laporan, bukan hanya yang belum dianalisis}';

    protected $description = 'Jalankan bot penyaring pada laporan yang belum (atau semua) dianalisis';

    public function handle(BotAnalyzer $bot): int
    {
        $query = $this->option('semua') ? Laporan::query() : Laporan::doesntHave('analisis');
        $total = (clone $query)->count();

        if ($total === 0) {
            $this->info('Tidak ada laporan yang perlu dianalisis.');

            return self::SUCCESS;
        }

        $this->info("Menganalisis $total laporan...");
        $query->orderBy('id_laporan')->each(function (Laporan $l) use ($bot) {
            $a = $bot->analisis($l);
            $this->line(sprintf('#%d  skor %3d  %-17s  %s', $l->id_laporan, $a->skor, $a->kategori, $l->url));
        });

        return self::SUCCESS;
    }
}
