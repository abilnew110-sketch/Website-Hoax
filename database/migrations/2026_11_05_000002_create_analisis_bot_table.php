<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analisis_bot', function (Blueprint $table) {
            $table->id('id_analisis');
            $table->foreignId('id_laporan')->unique()
                ->constrained('laporan', 'id_laporan')->cascadeOnDelete();
            $table->unsignedTinyInteger('skor');          // 0-100
            $table->string('kategori', 20);               // berbahaya|mencurigakan|periksa|kemungkinan_asli
            $table->json('alasan');                       // daftar alasan
            $table->string('domain')->nullable()->index(); // untuk mengelompokkan & riwayat
            $table->timestamp('waktu_analisis')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analisis_bot');
    }
};
