<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_guest_submission_is_saved_for_login_redirect(): void
    {
        $response = $this->post('/cek', [
            'judul' => 'Berita contoh',
            'url' => 'contoh.com/berita',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('url_tertunda', 'https://contoh.com/berita');
        $response->assertSessionHas('judul_tertunda', 'Berita contoh');
    }

    public function test_user_can_open_case_discussion(): void
    {
        $pengguna = Pengguna::create([
            'nama' => 'Pengguna Uji',
            'email' => 'pengguna@example.test',
            'password' => 'password123',
        ]);

        $laporan = Laporan::create([
            'id_pengguna' => $pengguna->getKey(),
            'judul' => 'Kasus Uji',
            'waktu_pelaporan' => now(),
            'url' => 'https://contoh.com/berita',
        ]);

        $response = $this->actingAs($pengguna, 'pengguna')
            ->get(route('kasus.show', $laporan));

        $response->assertOk();
        $response->assertSee('Kasus Uji');
        $response->assertSee('form-balas', false);
    }

    public function test_guest_can_read_case_discussion_without_comment_form(): void
    {
        $pengguna = Pengguna::create([
            'nama' => 'Pengguna Uji',
            'email' => 'pengguna@example.test',
            'password' => 'password123',
        ]);

        $laporan = Laporan::create([
            'id_pengguna' => $pengguna->getKey(),
            'judul' => 'Kasus Publik',
            'waktu_pelaporan' => now(),
            'url' => 'https://contoh.com/berita',
        ]);

        $daftarResponse = $this->get(route('kasus.index'));

        $daftarResponse->assertOk();
        $daftarResponse->assertSee('Kasus Publik');

        $berandaResponse = $this->get(route('home'));

        $berandaResponse->assertOk();
        $berandaResponse->assertSee(route('kasus.show', $laporan), false);

        $response = $this->get(route('kasus.show', $laporan));

        $response->assertOk();
        $response->assertSee('Kasus Publik');
        $response->assertDontSee('form-balas', false);
        $response->assertSee('untuk membalas dan melampirkan foto bukti');
    }

    public function test_guest_cannot_submit_a_discussion_comment(): void
    {
        $pengguna = Pengguna::create([
            'nama' => 'Pengguna Uji',
            'email' => 'pengguna@example.test',
            'password' => 'password123',
        ]);

        $laporan = Laporan::create([
            'id_pengguna' => $pengguna->getKey(),
            'judul' => 'Kasus Publik',
            'waktu_pelaporan' => now(),
            'url' => 'https://contoh.com/berita',
        ]);

        $response = $this->post(route('komentar.store', $laporan), [
            'isi' => 'Balasan tanpa login',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseMissing('komentar', [
            'id_laporan' => $laporan->getKey(),
        ]);
    }
}
