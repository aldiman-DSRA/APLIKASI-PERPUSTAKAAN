<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_pengembalian', function (Blueprint $table) {
            $table->string('id_detail_pengembalian', 20)->primary();
            $table->string('id_pengembalian', 20);
            $table->string('id_detail_peminjaman', 20)->unique();
            $table->enum('kondisi_buku', ['Baik', 'Rusak', 'Hilang'])->default('Baik');

            $table->foreign('id_pengembalian')->references('id_pengembalian')->on('pengembalian')->cascadeOnDelete();
            $table->foreign('id_detail_peminjaman')->references('id_detail_peminjaman')->on('detail_peminjaman')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_pengembalian');
    }
};
