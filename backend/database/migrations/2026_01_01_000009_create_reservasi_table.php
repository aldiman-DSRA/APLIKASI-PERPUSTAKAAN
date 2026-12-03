<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservasi', function (Blueprint $table) {
            $table->string('id_reservasi', 20)->primary();
            $table->string('id_anggota', 15);
            $table->string('id_buku', 15);
            $table->dateTime('tanggal_reservasi');
            $table->enum('status_reservasi', ['Menunggu', 'Tersedia', 'Batal', 'Selesai'])->default('Menunggu');

            $table->foreign('id_anggota')->references('id_anggota')->on('anggota')->cascadeOnDelete();
            $table->foreign('id_buku')->references('id_buku')->on('buku')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservasi');
    }
};
