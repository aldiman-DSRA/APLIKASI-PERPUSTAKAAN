<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buku', function (Blueprint $table) {
            $table->string('id_buku', 15)->primary();
            $table->string('isbn', 20)->nullable();
            $table->string('judul_buku', 200);
            $table->year('tahun_terbit')->nullable();
            $table->integer('jumlah_total')->default(0);
            $table->integer('stok_tersedia')->default(0);
            $table->string('id_kategori', 10);
            $table->string('id_penerbit', 10);
            $table->string('id_rak', 10);

            $table->foreign('id_kategori')->references('id_kategori')->on('kategori')->restrictOnDelete();
            $table->foreign('id_penerbit')->references('id_penerbit')->on('penerbit')->restrictOnDelete();
            $table->foreign('id_rak')->references('id_rak')->on('lokasi_rak')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buku');
    }
};
