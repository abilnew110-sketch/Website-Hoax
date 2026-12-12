<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_is_seeded_from_configured_credentials_without_demo_user(): void
    {
        config([
            'app.seed_admin.name' => 'Admin Uji',
            'app.seed_admin.email' => 'admin-seed@example.test',
            'app.seed_admin.password' => 'test-only-admin-secret',
        ]);

        $this->seed();

        $admin = Admin::where('email', 'admin-seed@example.test')->firstOrFail();

        $this->assertSame('Admin Uji', $admin->nama);
        $this->assertTrue(Hash::check('test-only-admin-secret', $admin->password));
        $this->assertDatabaseMissing('pengguna', ['email' => 'budi@example.com']);
    }

    public function test_seeder_rejects_missing_admin_credentials(): void
    {
        config([
            'app.seed_admin.name' => 'Admin Uji',
            'app.seed_admin.email' => 'admin-seed@example.test',
            'app.seed_admin.password' => null,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'Set SEED_ADMIN_NAME, SEED_ADMIN_EMAIL, and SEED_ADMIN_PASSWORD before running db:seed.'
        );

        $this->seed();
    }

    public function test_seeding_does_not_overwrite_an_existing_admin_password(): void
    {
        $admin = Admin::create([
            'nama' => 'Admin Lama',
            'email' => 'admin-seed@example.test',
            'password' => 'existing-admin-secret',
        ]);
        config([
            'app.seed_admin.name' => 'Admin Baru',
            'app.seed_admin.email' => 'admin-seed@example.test',
            'app.seed_admin.password' => 'new-admin-secret',
        ]);

        $this->seed();
        $admin->refresh();

        $this->assertSame('Admin Lama', $admin->nama);
        $this->assertTrue(Hash::check('existing-admin-secret', $admin->password));

        config([
            'app.seed_admin.name' => null,
            'app.seed_admin.email' => null,
            'app.seed_admin.password' => null,
        ]);

        $this->seed();

        $this->assertDatabaseCount('laporan', 3);
    }
}
