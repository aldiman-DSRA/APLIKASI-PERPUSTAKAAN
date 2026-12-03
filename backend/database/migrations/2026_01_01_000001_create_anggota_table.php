<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anggota', function (Blueprint $table) {
            $table->string('id_anggota', 15)->primary();
            $table->string('nim_nidn', 20)->unique();
            $table->string('nama_lengkap', 100);
            $table->string('password_hash', 255);
            $table->enum('jenis_anggota', ['Mahasiswa', 'Dosen', 'Tendik']);
            $table->string('program_studi', 50)->nullable();
            $table->string('fakultas', 50)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('no_telepon', 15)->nullable();
            $table->boolean('status_aktif')->default(true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anggota');
    }
};
