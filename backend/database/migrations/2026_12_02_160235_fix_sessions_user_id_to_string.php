<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ubah kolom user_id di tabel sessions dari bigint menjadi varchar(20)
     * agar bisa menampung id_petugas bertipe string seperti 'STF-001'.
     */
    public function up(): void
    {
        // Hapus index lama sebelum mengubah tipe kolom.
        Schema::table('sessions', function (Blueprint $table) {
            $table->dropIndex('sessions_user_id_index');
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            // PostgreSQL butuh klausa USING untuk konversi bigint -> varchar.
            DB::statement('ALTER TABLE sessions ALTER COLUMN user_id TYPE varchar(20) USING user_id::varchar(20)');

            Schema::table('sessions', function (Blueprint $table) {
                $table->index('user_id');
            });

            return;
        }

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

        if (DB::connection()->getDriverName() === 'pgsql') {
            // Nilai string seperti 'STF-001' tidak bisa dikonversi ke bigint,
            // jadi kosongkan session (datanya memang sementara) sebelum rollback.
            DB::table('sessions')->delete();
            DB::statement('ALTER TABLE sessions ALTER COLUMN user_id TYPE bigint USING user_id::bigint');

            Schema::table('sessions', function (Blueprint $table) {
                $table->index('user_id');
            });

            return;
        }

        Schema::table('sessions', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->index('user_id');
        });
    }
};
