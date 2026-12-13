<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_releases', function (Blueprint $table) {
            $table->id();
            $table->string('version', 20);
            $table->unsignedInteger('build_number')->unique();
            $table->string('apk_path');
            $table->unsignedBigInteger('apk_size')->default(0);
            $table->text('notes')->nullable();
            $table->boolean('is_mandatory')->default(false);
            $table->timestamp('published_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_releases');
    }
};
