<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('suka_komentar', function (Blueprint $table) {
            $table->id('id_suka');
            $table->foreignId('id_komentar')
                ->constrained('komentar', 'id_komentar')
                ->cascadeOnDelete();
            $table->foreignId('id_pengguna')
                ->nullable()
                ->constrained('pengguna', 'id_pengguna')
                ->cascadeOnDelete();
            $table->foreignId('id_admin')
                ->nullable()
                ->constrained('admin', 'id_admin')
                ->cascadeOnDelete();
            $table->unique(['id_komentar', 'id_pengguna']);
            $table->unique(['id_komentar', 'id_admin']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('suka_komentar');
    }
};
