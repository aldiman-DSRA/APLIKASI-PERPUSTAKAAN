<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buku_penulis', function (Blueprint $table) {
            $table->string('id_buku', 15);
            $table->string('id_penulis', 10);

            $table->primary(['id_buku', 'id_penulis']);
            $table->foreign('id_buku')->references('id_buku')->on('buku')->cascadeOnDelete();
            $table->foreign('id_penulis')->references('id_penulis')->on('penulis')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buku_penulis');
    }
};
