<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite (dipakai saat pengujian) sudah memakai skema baru dari
        // migration create_peminjaman_table, jadi tidak perlu diubah lagi.
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('ALTER TABLE `peminjaman` MODIFY `id_petugas` VARCHAR(15) NULL');
        DB::statement("ALTER TABLE `peminjaman` MODIFY `status_peminjaman` ENUM('Menunggu','Dipinjam','Sebagian','Selesai','Ditolak') NOT NULL DEFAULT 'Dipinjam'");
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("UPDATE `peminjaman` SET `status_peminjaman` = 'Selesai' WHERE `status_peminjaman` IN ('Menunggu','Ditolak')");
        DB::statement("ALTER TABLE `peminjaman` MODIFY `status_peminjaman` ENUM('Dipinjam','Sebagian','Selesai') NOT NULL DEFAULT 'Dipinjam'");
        DB::statement('DELETE FROM `peminjaman` WHERE `id_petugas` IS NULL');
        DB::statement('ALTER TABLE `peminjaman` MODIFY `id_petugas` VARCHAR(15) NOT NULL');
    }
};
