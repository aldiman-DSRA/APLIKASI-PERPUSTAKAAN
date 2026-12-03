<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ubah kolom user_id di tabel sessions dari bigint menjadi varchar(20)
     * agar bisa menampung id_petugas bertipe string seperti 'STF-001'.
     */
    public function up(): void
    {
        // Hapus index lama sebelum mengubah tipe kolom
        Schema::table('sessions', function (Blueprint $table) {
            $table->dropIndex('sessions_user_id_index');
        });

        Schema::table('sessions', function (Blueprint $table) {
            $table->string('user_id', 20)->nullable()->change();
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('sessions', function (Blueprint $table) {
            $table->dropIndex('sessions_user_id_index');
        });

        Schema::table('sessions', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->index('user_id');
        });
    }
};
