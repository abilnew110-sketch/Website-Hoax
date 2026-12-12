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

class AdminLaporanControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_publish_evidence_photo_with_verdict(): void
    {
        Storage::fake('local');
        $admin = Admin::create([
            'nama' => 'Admin Uji',
            'email' => 'admin@example.test',
            'password' => 'password123',
        ]);
        $laporan = $this->createLaporan();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.laporan.show', $laporan))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="foto[]"', false);

        $response = $this->actingAs($admin, 'admin')->put(route('admin.laporan.update', $laporan), [
            'status_cek' => 'hoax',
            'kesimpulan' => 'Bukti menunjukkan informasi pada tautan ini tidak benar.',
            'foto' => [UploadedFile::fake()->image('bukti.png', 100, 100)],
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertDatabaseHas('laporan', [
            'id_laporan' => $laporan->getKey(),
            'status_cek' => 'hoax',
            'id_admin' => $admin->getKey(),
        ]);
        $this->assertDatabaseHas('hasil_cek', [
            'id_laporan' => $laporan->getKey(),
            'kesimpulan' => 'Bukti menunjukkan informasi pada tautan ini tidak benar.',
        ]);

        $komentar = Komentar::where('id_laporan', $laporan->getKey())->firstOrFail();
        $this->assertSame($admin->getKey(), $komentar->id_admin);
        $this->assertNull($komentar->isi);
        $bukti = BuktiFoto::where('id_komentar', $komentar->getKey())->firstOrFail();
        Storage::disk('local')->assertExists('bukti/'.$bukti->berkas);

        $this->get(route('kasus.show', $laporan))
            ->assertOk()
            ->assertSee(route('bukti.tampil', $bukti), false);
    }

    public function test_invalid_evidence_photo_does_not_publish_verdict(): void
    {
        Storage::fake('local');
        $admin = Admin::create([
            'nama' => 'Admin Uji',
            'email' => 'admin@example.test',
            'password' => 'password123',
        ]);
        $laporan = $this->createLaporan();

        $response = $this->actingAs($admin, 'admin')->put(route('admin.laporan.update', $laporan), [
            'status_cek' => 'asli',
            'kesimpulan' => 'Kesimpulan uji.',
            'foto' => [UploadedFile::fake()->create('bukti.txt', 10, 'text/plain')],
        ]);

        $response->assertInvalid(['foto.0']);
        $this->assertDatabaseHas('laporan', [
            'id_laporan' => $laporan->getKey(),
            'status_cek' => null,
        ]);
        $this->assertDatabaseMissing('hasil_cek', ['id_laporan' => $laporan->getKey()]);
        $this->assertDatabaseCount('komentar', 0);
        Storage::disk('local')->assertEmpty();
    }

    public function test_regular_user_cannot_submit_admin_evidence(): void
    {
        Storage::fake('local');
        $pengguna = Pengguna::create([
            'nama' => 'Pengguna Uji',
            'email' => 'pengguna@example.test',
            'password' => 'password123',
        ]);
        $laporan = $this->createLaporan();

        $response = $this->actingAs($pengguna, 'pengguna')
            ->put(route('admin.laporan.update', $laporan), [
                'status_cek' => 'asli',
                'kesimpulan' => 'Kesimpulan uji.',
                'foto' => [UploadedFile::fake()->image('bukti.png', 100, 100)],
            ]);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseHas('laporan', [
            'id_laporan' => $laporan->getKey(),
            'status_cek' => null,
        ]);
        Storage::disk('local')->assertEmpty();
    }

    private function createLaporan(): Laporan
    {
        return Laporan::create([
            'judul' => 'Kasus Bukti Uji',
            'waktu_pelaporan' => now(),
            'url' => 'https://contoh.com/berita',
        ]);
    }
}
