<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('komentar', function (Blueprint $table) {
            $table->id('id_komentar');
            $table->foreignId('id_laporan')->constrained('laporan', 'id_laporan')->cascadeOnDelete();
            // Satu di antara dua ini terisi. Jika akunnya dihapus, balasan tetap ada (ditampilkan "akun dihapus").
            $table->foreignId('id_pengguna')->nullable()->constrained('pengguna', 'id_pengguna')->nullOnDelete();
            $table->foreignId('id_admin')->nullable()->constrained('admin', 'id_admin')->nullOnDelete();
            $table->text('isi')->nullable();              // boleh kosong bila hanya mengirim foto
            $table->timestamp('waktu_komentar')->useCurrent();
            $table->index(['id_laporan', 'waktu_komentar']);
        });

        Schema::create('bukti_foto', function (Blueprint $table) {
            $table->id('id_bukti');
            $table->foreignId('id_komentar')->constrained('komentar', 'id_komentar')->cascadeOnDelete();
            $table->string('berkas', 80); // nama berkas acak di storage (bukan nama dari pengguna)
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bukti_foto');
        Schema::dropIfExists('komentar');
    }
};
