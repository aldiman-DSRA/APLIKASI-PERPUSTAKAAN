<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservasi', function (Blueprint $table) {
            $table->dateTime('batas_ambil')->nullable()->after('tanggal_reservasi');
            $table->dateTime('tanggal_selesai')->nullable()->after('batas_ambil');
            $table->string('alasan_batal', 50)->nullable()->after('status_reservasi');
            $table->string('id_peminjaman', 20)->nullable()->after('alasan_batal');
            $table->index(['status_reservasi', 'batas_ambil'], 'reservasi_status_batas_index');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            Schema::table('reservasi', function (Blueprint $table) {
                $table->foreign('id_peminjaman')
                    ->references('id_peminjaman')
                    ->on('peminjaman')
                    ->nullOnDelete();
            });
        }

        $now = now();

        DB::table('reservasi')
            ->where('status_reservasi', 'Tersedia')
            ->whereNull('batas_ambil')
            ->orderBy('tanggal_reservasi')
            ->orderBy('id_reservasi')
            ->get()
            ->each(function (object $reservasi) use ($now): void {
                $buku = DB::table('buku')->where('id_buku', $reservasi->id_buku)->first();

                if ($buku === null || (int) $buku->stok_tersedia < 1) {
                    DB::table('reservasi')->where('id_reservasi', $reservasi->id_reservasi)->update([
                        'status_reservasi' => 'Batal',
                        'alasan_batal' => 'Stok tidak tersedia saat migrasi',
                    ]);

                    return;
                }

                DB::table('buku')->where('id_buku', $reservasi->id_buku)->decrement('stok_tersedia');

                DB::table('reservasi')->where('id_reservasi', $reservasi->id_reservasi)->update([
                    'batas_ambil' => $now->copy()->addDay(),
                ]);
            });
    }

    public function down(): void
    {
        DB::table('reservasi')
            ->where('status_reservasi', 'Tersedia')
            ->whereNotNull('batas_ambil')
            ->get()
            ->each(function (object $reservasi): void {
                DB::table('buku')->where('id_buku', $reservasi->id_buku)->increment('stok_tersedia');
            });

        if (DB::connection()->getDriverName() === 'mysql') {
            try {
                Schema::table('reservasi', function (Blueprint $table) {
                    $table->dropForeign(['id_peminjaman']);
                });
            } catch (Throwable) {
                // Foreign key mungkin sudah tidak ada.
            }
        }

        Schema::table('reservasi', function (Blueprint $table) {
            $table->dropIndex('reservasi_status_batas_index');
            $table->dropColumn(['batas_ambil', 'tanggal_selesai', 'alasan_batal', 'id_peminjaman']);
        });
    }
};
