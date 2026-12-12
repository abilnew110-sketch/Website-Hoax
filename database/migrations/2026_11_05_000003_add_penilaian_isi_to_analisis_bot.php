<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('analisis_bot', function (Blueprint $table) {
            $table->unsignedTinyInteger('skor_isi')->nullable();   // 0-100, NULL = belum/tidak bisa dinilai
            $table->string('status_isi', 20)->nullable();          // ok|terlalu_pendek|gagal|diblokir|media_sosial|bukan_teks
            $table->json('alasan_isi')->nullable();
            $table->string('judul_halaman', 300)->nullable();
            $table->timestamp('waktu_isi')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('analisis_bot', function (Blueprint $table) {
            $table->dropColumn(['skor_isi', 'status_isi', 'alasan_isi', 'judul_halaman', 'waktu_isi']);
        });
    }
};
