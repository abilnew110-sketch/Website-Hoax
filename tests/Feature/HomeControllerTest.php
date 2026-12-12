<?php

namespace Tests\Feature;

use App\Models\Laporan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_only_two_latest_reports_per_status(): void
    {
        foreach ([
            ['judul' => 'Menunggu terbaru', 'status_cek' => null, 'hari' => 1],
            ['judul' => 'Menunggu kedua', 'status_cek' => null, 'hari' => 2],
            ['judul' => 'Menunggu lama', 'status_cek' => null, 'hari' => 3],
            ['judul' => 'Selesai terbaru', 'status_cek' => 'asli', 'hari' => 1],
            ['judul' => 'Selesai kedua', 'status_cek' => 'hoax', 'hari' => 2],
            ['judul' => 'Selesai lama', 'status_cek' => 'asli', 'hari' => 3],
        ] as $data) {
            Laporan::create([
                'judul' => $data['judul'],
                'status_cek' => $data['status_cek'],
                'waktu_pelaporan' => now()->subDays($data['hari']),
                'url' => 'https://example.test/'.$data['hari'].'/'.$data['judul'],
            ]);
        }

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSeeTextInOrder([
                'Menunggu terbaru',
                'Menunggu kedua',
                'Selesai terbaru',
                'Selesai kedua',
            ])
            ->assertDontSeeText('Menunggu lama')
            ->assertDontSeeText('Selesai lama');
    }
}
