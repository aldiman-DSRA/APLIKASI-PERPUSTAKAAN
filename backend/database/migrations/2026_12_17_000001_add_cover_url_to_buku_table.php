<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('buku', 'cover_url')) {
            Schema::table('buku', function (Blueprint $table) {
                $table->string('cover_url', 500)->nullable()->after('isbn');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('buku', 'cover_url')) {
            Schema::table('buku', function (Blueprint $table) {
                $table->dropColumn('cover_url');
            });
        }
    }
};
