<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('denda', function (Blueprint $table) {
            $table->string('id_denda', 20)->primary();
            $table->string('id_pengembalian', 20);
            $table->enum('jenis_denda', ['Keterlambatan', 'Kerusakan', 'Kehilangan']);
            $table->integer('hari_terlambat')->default(0);
            $table->decimal('tarif_per_hari', 10, 2)->default(0);
            $table->decimal('total_denda', 10, 2)->default(0);
            $table->enum('status_pembayaran', ['Belum Lunas', 'Lunas'])->default('Belum Lunas');
            $table->enum('metode_pembayaran', ['Tunai', 'QRIS'])->nullable();
            $table->date('tanggal_pembayaran')->nullable();

            $table->foreign('id_pengembalian')->references('id_pengembalian')->on('pengembalian')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('denda');
    }
};
