<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tabel token terpisah untuk admin dan pengguna, supaya email yang sama
    // di dua peran tidak saling menimpa token.
    public function up(): void
    {
        foreach (['password_reset_tokens_admin', 'password_reset_tokens_pengguna'] as $nama) {
            Schema::create($nama, function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens_admin');
        Schema::dropIfExists('password_reset_tokens_pengguna');
    }
};
