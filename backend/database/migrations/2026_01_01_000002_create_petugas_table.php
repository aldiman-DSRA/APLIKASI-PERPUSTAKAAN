<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('petugas', function (Blueprint $table) {
            $table->string('id_petugas', 15)->primary();
            $table->string('username', 30)->unique();
            $table->string('password_hash', 255);
            $table->string('nama_petugas', 100);
            $table->enum('peran', ['Petugas', 'Admin', 'Kepala']);
            $table->string('no_telepon', 15)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('petugas');
    }
};
