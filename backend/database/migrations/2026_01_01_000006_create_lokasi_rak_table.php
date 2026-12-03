<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lokasi_rak', function (Blueprint $table) {
            $table->string('id_rak', 10)->primary();
            $table->string('kode_rak', 20)->unique();
            $table->string('nama_ruangan', 50)->nullable();
            $table->string('lantai', 20)->nullable();
            $table->string('baris', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lokasi_rak');
    }
};
