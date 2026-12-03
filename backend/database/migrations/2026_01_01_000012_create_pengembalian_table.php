<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengembalian', function (Blueprint $table) {
            $table->string('id_pengembalian', 20)->primary();
            $table->string('id_peminjaman', 20);
            $table->string('id_petugas', 15);
            $table->date('tanggal_kembali');

            $table->foreign('id_peminjaman')->references('id_peminjaman')->on('peminjaman')->cascadeOnDelete();
            $table->foreign('id_petugas')->references('id_petugas')->on('petugas')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengembalian');
    }
};
