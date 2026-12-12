<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan', function (Blueprint $table) {
            $table->id('id_laporan');
            // Nullable: tamu (belum login) tetap boleh mengirim link.
            $table->foreignId('id_pengguna')->nullable()
                ->constrained('pengguna', 'id_pengguna')->nullOnDelete();
            // Terisi saat admin memeriksa.
            $table->foreignId('id_admin')->nullable()
                ->constrained('admin', 'id_admin')->nullOnDelete();
            $table->timestamp('waktu_pelaporan')->useCurrent();
            // NULL = belum diperiksa. Setelah diperiksa: 'asli' atau 'hoax'.
            $table->enum('status_cek', ['asli', 'hoax'])->nullable();
            $table->string('url', 2048);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan');
    }
};
