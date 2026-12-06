<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE `peminjaman` MODIFY `status_peminjaman` ENUM('Menunggu','Dipinjam','Sebagian','Selesai','Ditolak','Dibatalkan') NOT NULL DEFAULT 'Dipinjam'");
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("UPDATE `peminjaman` SET `status_peminjaman` = 'Ditolak' WHERE `status_peminjaman` = 'Dibatalkan'");
        DB::statement("ALTER TABLE `peminjaman` MODIFY `status_peminjaman` ENUM('Menunggu','Dipinjam','Sebagian','Selesai','Ditolak') NOT NULL DEFAULT 'Dipinjam'");
    }
};
