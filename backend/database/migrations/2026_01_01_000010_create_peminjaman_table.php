<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peminjaman', function (Blueprint $table) {
            $table->string('id_peminjaman', 20)->primary();
            $table->string('id_anggota', 15);
            $table->string('id_petugas', 15);
            $table->date('tanggal_pinjam');
            $table->date('tanggal_jatuh_tempo');
            $table->integer('jumlah_perpanjangan')->default(0);
            $table->enum('status_peminjaman', ['Dipinjam', 'Sebagian', 'Selesai'])->default('Dipinjam');

            $table->foreign('id_anggota')->references('id_anggota')->on('anggota')->restrictOnDelete();
            $table->foreign('id_petugas')->references('id_petugas')->on('petugas')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peminjaman');
    }
};
