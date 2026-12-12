<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hasil_cek', function (Blueprint $table) {
            $table->id('id_hasil');
            $table->foreignId('id_laporan')
                ->constrained('laporan', 'id_laporan')->cascadeOnDelete();
            $table->timestamp('tanggal_publikasi')->useCurrent();
            $table->text('kesimpulan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hasil_cek');
    }
};
