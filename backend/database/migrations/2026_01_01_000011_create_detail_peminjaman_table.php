<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_peminjaman', function (Blueprint $table) {
            $table->string('id_detail_peminjaman', 20)->primary();
            $table->string('id_peminjaman', 20);
            $table->string('id_buku', 15);
            $table->integer('jumlah')->default(1);

            $table->unique(['id_peminjaman', 'id_buku']);
            $table->foreign('id_peminjaman')->references('id_peminjaman')->on('peminjaman')->cascadeOnDelete();
            $table->foreign('id_buku')->references('id_buku')->on('buku')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_peminjaman');
    }
};
