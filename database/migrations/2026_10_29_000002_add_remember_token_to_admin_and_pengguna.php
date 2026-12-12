<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Dibutuhkan oleh kotak "Ingat saya" saat login.
    public function up(): void
    {
        foreach (['admin', 'pengguna'] as $nama) {
            Schema::table($nama, function (Blueprint $table) {
                $table->rememberToken();
            });
        }
    }

    public function down(): void
    {
        foreach (['admin', 'pengguna'] as $nama) {
            Schema::table($nama, function (Blueprint $table) {
                $table->dropRememberToken();
            });
        }
    }
};
