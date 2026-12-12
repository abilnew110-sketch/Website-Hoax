<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Laporan;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! Admin::query()->exists()) {
            $namaAdmin = config('app.seed_admin.name');
            $emailAdmin = config('app.seed_admin.email');
            $passwordAdmin = config('app.seed_admin.password');

            if (! filled($namaAdmin) || ! filled($emailAdmin) || ! filled($passwordAdmin)) {
                throw new RuntimeException(
                    'Set SEED_ADMIN_NAME, SEED_ADMIN_EMAIL, and SEED_ADMIN_PASSWORD before running db:seed.'
                );
            }

            Admin::firstOrCreate(
                ['email' => $emailAdmin],
                ['nama' => $namaAdmin, 'password' => $passwordAdmin]
            );
        }

        foreach ([
            'Hadiah gratis dari undian' => 'https://promo-hadiah-gratis.example/klaim',
            'Vaksin bikin mandul' => 'https://berita-contoh.example/vaksin-bikin-mandul',
            'Prakiraan cuaca hari ini' => 'https://example.com/artikel/cuaca-hari-ini',
        ] as $judul => $url) {
            Laporan::firstOrCreate(
                ['url' => $url],
                ['id_pengguna' => null, 'judul' => $judul, 'waktu_pelaporan' => now()]
            );
        }
    }
}
