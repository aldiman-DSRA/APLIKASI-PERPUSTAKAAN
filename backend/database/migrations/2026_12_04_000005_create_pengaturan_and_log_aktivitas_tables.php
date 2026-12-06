<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan', function (Blueprint $table) {
            $table->string('kunci', 64)->primary();
            $table->text('nilai')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('log_aktivitas', function (Blueprint $table) {
            $table->id();
            $table->string('kategori', 30);
            $table->string('judul', 150);
            $table->text('deskripsi')->nullable();
            $table->string('pelaku', 100)->nullable();
            $table->string('objek', 150)->nullable();
            $table->string('status', 30)->default('Berhasil');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_aktivitas');
        Schema::dropIfExists('pengaturan');
    }
};
