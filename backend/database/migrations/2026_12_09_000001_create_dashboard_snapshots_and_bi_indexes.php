<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dashboard_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('periode', 7);
            $table->string('kode_kpi', 10);
            $table->decimal('nilai', 16, 4)->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('dihitung_pada');

            $table->unique(['periode', 'kode_kpi'], 'dashboard_snapshots_periode_kode_unique');
        });

        Schema::table('peminjaman', function (Blueprint $table) {
            $table->index(['tanggal_pinjam', 'status_peminjaman'], 'bi_peminjaman_tgl_status_idx');
            $table->index(['status_peminjaman', 'tanggal_jatuh_tempo'], 'bi_peminjaman_status_tempo_idx');
        });

        Schema::table('pengembalian', function (Blueprint $table) {
            $table->index('tanggal_kembali', 'bi_pengembalian_tgl_idx');
        });

        Schema::table('reservasi', function (Blueprint $table) {
            $table->index(['tanggal_reservasi', 'status_reservasi'], 'bi_reservasi_tgl_status_idx');
        });

        Schema::table('denda', function (Blueprint $table) {
            $table->index(['status_pembayaran', 'tanggal_pembayaran'], 'bi_denda_status_tgl_idx');
        });

        Schema::table('detail_peminjaman', function (Blueprint $table) {
            $table->index(['id_buku', 'id_peminjaman'], 'bi_detail_peminjaman_buku_idx');
        });

        Schema::table('anggota', function (Blueprint $table) {
            $table->index(['program_studi', 'status_aktif'], 'bi_anggota_prodi_aktif_idx');
        });

        Schema::table('buku', function (Blueprint $table) {
            $table->index('id_kategori', 'bi_buku_kategori_idx');
        });
    }

    public function down(): void
    {
        Schema::table('buku', function (Blueprint $table) {
            $table->dropIndex('bi_buku_kategori_idx');
        });

        Schema::table('anggota', function (Blueprint $table) {
            $table->dropIndex('bi_anggota_prodi_aktif_idx');
        });

        Schema::table('detail_peminjaman', function (Blueprint $table) {
            $table->dropIndex('bi_detail_peminjaman_buku_idx');
        });

        Schema::table('denda', function (Blueprint $table) {
            $table->dropIndex('bi_denda_status_tgl_idx');
        });

        Schema::table('reservasi', function (Blueprint $table) {
            $table->dropIndex('bi_reservasi_tgl_status_idx');
        });

        Schema::table('pengembalian', function (Blueprint $table) {
            $table->dropIndex('bi_pengembalian_tgl_idx');
        });

        Schema::table('peminjaman', function (Blueprint $table) {
            $table->dropIndex('bi_peminjaman_tgl_status_idx');
            $table->dropIndex('bi_peminjaman_status_tempo_idx');
        });

        Schema::dropIfExists('dashboard_snapshots');
    }
};
