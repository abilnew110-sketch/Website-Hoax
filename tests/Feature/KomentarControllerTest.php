<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\BuktiFoto;
use App\Models\Komentar;
use App\Models\Laporan;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KomentarControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_reply_to_another_users_comment_and_view_the_thread(): void
    {
        $penulis = $this->createPengguna('Penulis', 'penulis@example.test');
        $pembalas = $this->createPengguna('Pembalas', 'pembalas@example.test');
        $laporan = $this->createLaporan();
        $komentarInduk = $this->createKomentar($laporan, $penulis, 'Komentar induk');

        $response = $this->actingAs($pembalas, 'pengguna')
            ->post(route('komentar.store', $laporan), [
                'id_komentar_induk' => $komentarInduk->getKey(),
                'isi' => 'Balasan untuk komentar induk',
            ]);

        $response->assertRedirect(route('kasus.show', $laporan));
        $this->assertDatabaseHas('komentar', [
            'id_laporan' => $laporan->getKey(),
            'id_pengguna' => $pembalas->getKey(),
            'id_komentar_induk' => $komentarInduk->getKey(),
            'isi' => 'Balasan untuk komentar induk',
        ]);

        $komentarBalasan = Komentar::where('id_komentar_induk', $komentarInduk->getKey())->firstOrFail();
        $this->actingAs($penulis, 'pengguna')
            ->post(route('komentar.store', $laporan), [
                'id_komentar_induk' => $komentarBalasan->getKey(),
                'isi' => 'Balasan lanjutan dari penulis',
            ])
            ->assertRedirect(route('kasus.show', $laporan));

        $this->assertDatabaseHas('komentar', [
            'id_laporan' => $laporan->getKey(),
            'id_pengguna' => $penulis->getKey(),
            'id_komentar_induk' => $komentarBalasan->getKey(),
            'isi' => 'Balasan lanjutan dari penulis',
        ]);

        $this->get(route('kasus.show', $laporan))
            ->assertOk()
            ->assertSee('Komentar induk')
            ->assertSee('Balasan untuk komentar induk')
            ->assertSee('Balasan lanjutan dari penulis')
            ->assertSee('balasan-anak', false)
            ->assertSee('Balas komentar');
    }

    public function test_user_cannot_reply_to_a_comment_from_another_case(): void
    {
        $pengguna = $this->createPengguna('Pengguna', 'pengguna@example.test');
        $laporanTujuan = $this->createLaporan();
        $laporanLain = $this->createLaporan('Kasus Lain');
        $komentarLain = $this->createKomentar($laporanLain, $pengguna, 'Komentar kasus lain');

        $response = $this->actingAs($pengguna, 'pengguna')
            ->post(route('komentar.store', $laporanTujuan), [
                'id_komentar_induk' => $komentarLain->getKey(),
                'isi' => 'Balasan lintas kasus',
            ]);

        $response->assertSessionHasErrors([
            'id_komentar_induk' => 'Komentar yang dituju tidak ditemukan pada kasus ini.',
        ]);
        $this->assertDatabaseCount('komentar', 1);
    }

    public function test_replies_remain_visible_when_the_parent_comment_is_deleted(): void
    {
        $penulis = $this->createPengguna('Penulis', 'penulis@example.test');
        $pembalas = $this->createPengguna('Pembalas', 'pembalas@example.test');
        $laporan = $this->createLaporan();
        $komentarInduk = $this->createKomentar($laporan, $penulis, 'Komentar yang dihapus');
        $komentarBalasan = $this->createKomentar(
            $laporan,
            $pembalas,
            'Balasan tetap ada',
            $komentarInduk
        );

        $response = $this->actingAs($penulis, 'pengguna')
            ->delete(route('komentar.destroy', $komentarInduk));

        $response->assertRedirect(route('kasus.show', $laporan));
        $this->assertDatabaseHas('komentar', [
            'id_komentar' => $komentarBalasan->getKey(),
            'id_komentar_induk' => null,
        ]);

        $this->get(route('kasus.show', $laporan))
            ->assertOk()
            ->assertSee('Balasan tetap ada');
    }

    public function test_user_can_toggle_a_like_and_see_the_like_count(): void
    {
        $pengguna = $this->createPengguna('Pengguna', 'pengguna@example.test');
        $laporan = $this->createLaporan();
        $komentar = $this->createKomentar($laporan, $pengguna, 'Komentar yang disukai');

        $this->actingAs($pengguna, 'pengguna')
            ->from(route('kasus.show', $laporan))
            ->post(route('komentar.like', $komentar))
            ->assertRedirect(route('kasus.show', $laporan));

        $this->assertDatabaseHas('suka_komentar', [
            'id_komentar' => $komentar->getKey(),
            'id_pengguna' => $pengguna->getKey(),
            'id_admin' => null,
        ]);

        $this->get(route('kasus.show', $laporan))
            ->assertOk()
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('class="jumlah-like">1</span>', false);

        $this->from(route('kasus.show', $laporan))
            ->post(route('komentar.like', $komentar))
            ->assertRedirect(route('kasus.show', $laporan));

        $this->assertDatabaseMissing('suka_komentar', [
            'id_komentar' => $komentar->getKey(),
            'id_pengguna' => $pengguna->getKey(),
        ]);
        $this->get(route('kasus.show', $laporan))
            ->assertOk()
            ->assertSee('aria-pressed="false"', false)
            ->assertSee('class="jumlah-like">0</span>', false);
    }

    public function test_admin_can_like_a_comment(): void
    {
        $admin = Admin::create([
            'nama' => 'Admin Uji',
            'email' => 'admin@example.test',
            'password' => 'password123',
        ]);
        $pengguna = $this->createPengguna('Pengguna', 'pengguna@example.test');
        $laporan = $this->createLaporan();
        $komentar = $this->createKomentar($laporan, $pengguna, 'Komentar untuk admin');

        $this->actingAs($admin, 'admin')
            ->from(route('kasus.show', $laporan))
            ->post(route('komentar.like', $komentar))
            ->assertRedirect(route('kasus.show', $laporan));

        $this->assertDatabaseHas('suka_komentar', [
            'id_komentar' => $komentar->getKey(),
            'id_pengguna' => null,
            'id_admin' => $admin->getKey(),
        ]);
    }

    public function test_guest_cannot_like_a_comment(): void
    {
        $pengguna = $this->createPengguna('Pengguna', 'pengguna@example.test');
        $laporan = $this->createLaporan();
        $komentar = $this->createKomentar($laporan, $pengguna, 'Komentar publik');

        $this->post(route('komentar.like', $komentar))
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('suka_komentar', 0);
    }

    public function test_user_can_add_a_photo_to_a_reply(): void
    {
        Storage::fake('local');
        $pengguna = $this->createPengguna('Pengguna', 'pengguna@example.test');
        $laporan = $this->createLaporan();
        $komentarInduk = $this->createKomentar($laporan, $pengguna, 'Komentar induk');

        $this->actingAs($pengguna, 'pengguna')
            ->get(route('kasus.show', $laporan))
            ->assertOk()
            ->assertSee('form-balas-komentar', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="foto[]"', false);

        $this->from(route('kasus.show', $laporan))
            ->post(route('komentar.store', $laporan), [
                'id_komentar_induk' => $komentarInduk->getKey(),
                'isi' => 'Balasan dengan foto',
                'foto' => [UploadedFile::fake()->image('bukti.png', 100, 100)],
            ])
            ->assertRedirect(route('kasus.show', $laporan));

        $komentarBalasan = Komentar::where('id_komentar_induk', $komentarInduk->getKey())->firstOrFail();
        $bukti = BuktiFoto::where('id_komentar', $komentarBalasan->getKey())->firstOrFail();
        Storage::disk('local')->assertExists('bukti/'.$bukti->berkas);
    }

    private function createPengguna(string $nama, string $email): Pengguna
    {
        return Pengguna::create([
            'nama' => $nama,
            'email' => $email,
            'password' => 'password123',
        ]);
    }

    private function createLaporan(string $judul = 'Kasus Uji'): Laporan
    {
        return Laporan::create([
            'judul' => $judul,
            'waktu_pelaporan' => now(),
            'url' => 'https://contoh.com/berita',
        ]);
    }

    private function createKomentar(
        Laporan $laporan,
        Pengguna $pengguna,
        string $isi,
        ?Komentar $komentarInduk = null
    ): Komentar {
        return $laporan->komentar()->create([
            'id_pengguna' => $pengguna->getKey(),
            'id_komentar_induk' => $komentarInduk?->getKey(),
            'isi' => $isi,
            'waktu_komentar' => now(),
        ]);
    }
}
