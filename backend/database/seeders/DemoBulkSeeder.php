<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DemoBulkSeeder extends Seeder
{
    /**
     * Seed 90 demo anggota accounts and 90 peminjaman transactions with different dates.
     *
     * Run explicitly:
     * php artisan db:seed --class=Database\Seeders\DemoBulkSeeder
     */
    public function run(): void
    {
        if (! Schema::hasTable('anggota') || ! Schema::hasTable('peminjaman') || ! Schema::hasTable('detail_peminjaman')) {
            $this->command?->error('Required tables are missing. Run migrations first.');

            return;
        }

        $petugasId = Schema::hasTable('petugas') ? DB::table('petugas')->orderBy('id_petugas')->value('id_petugas') : null;
        $bookIds = Schema::hasTable('buku') ? DB::table('buku')->orderBy('id_buku')->pluck('id_buku')->all() : [];

        if (empty($bookIds)) {
            $this->command?->error('No books found. Seed/import book data before running DemoBulkSeeder.');

            return;
        }

        $password = Hash::make('anggota12345');
        $total = 90;

        $anggotaRows = [];
        $peminjamanRows = [];
        $detailRows = [];

        for ($i = 1; $i <= $total; $i++) {
            $seq = str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $memberId = 'AGT9' . $seq; // AGT9001..AGT9090
            $nim = '990000' . str_pad((string) $i, 4, '0', STR_PAD_LEFT);

            $anggotaRows[] = [
                'id_anggota' => $memberId,
                'nim_nidn' => $nim,
                'nama_lengkap' => 'Anggota Demo ' . $seq,
                'password_hash' => $password,
                'jenis_anggota' => $i % 3 === 0 ? 'Dosen' : ($i % 5 === 0 ? 'Tendik' : 'Mahasiswa'),
                'program_studi' => $i % 2 === 0 ? 'Sistem Informasi' : 'Teknik Informatika',
                'fakultas' => 'Fakultas Teknik',
                'email' => 'anggota.demo' . $seq . '@sipustaka.test',
                'no_telepon' => '0813900' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'status_aktif' => 1,
            ];

            $loanDate = Carbon::create(2026, 1, 1)->addDays($i - 1); // 90 different dates (2026-01-01..2026-03-31)
            $dueDate = (clone $loanDate)->addDays(7);
            $status = $loanDate->isAfter(Carbon::create(2026, 3, 15)) ? 'Dipinjam' : 'Selesai';
            $loanId = 'PJM9' . str_pad((string) $i, 6, '0', STR_PAD_LEFT); // PJM9000001..PJM9000090
            $detailId = 'DPM9' . str_pad((string) $i, 6, '0', STR_PAD_LEFT);
            $bookId = $bookIds[($i - 1) % count($bookIds)];

            $peminjamanRows[] = [
                'id_peminjaman' => $loanId,
                'id_anggota' => $memberId,
                'id_petugas' => $petugasId,
                'tanggal_pinjam' => $loanDate->toDateString(),
                'tanggal_jatuh_tempo' => $dueDate->toDateString(),
                'jumlah_perpanjangan' => 0,
                'durasi_hari' => 7,
                'status_peminjaman' => $status,
            ];

            $detailRows[] = [
                'id_detail_peminjaman' => $detailId,
                'id_peminjaman' => $loanId,
                'id_buku' => $bookId,
                'jumlah' => 1,
            ];
        }

        DB::transaction(function () use ($anggotaRows, $peminjamanRows, $detailRows) {
            foreach (array_chunk($anggotaRows, 50) as $chunk) {
                DB::table('anggota')->upsert(
                    $chunk,
                    ['id_anggota'],
                    ['nim_nidn', 'nama_lengkap', 'password_hash', 'jenis_anggota', 'program_studi', 'fakultas', 'email', 'no_telepon', 'status_aktif']
                );
            }

            foreach (array_chunk($peminjamanRows, 50) as $chunk) {
                DB::table('peminjaman')->upsert(
                    $chunk,
                    ['id_peminjaman'],
                    ['id_anggota', 'id_petugas', 'tanggal_pinjam', 'tanggal_jatuh_tempo', 'jumlah_perpanjangan', 'durasi_hari', 'status_peminjaman']
                );
            }

            foreach (array_chunk($detailRows, 50) as $chunk) {
                DB::table('detail_peminjaman')->upsert(
                    $chunk,
                    ['id_detail_peminjaman'],
                    ['id_peminjaman', 'id_buku', 'jumlah']
                );
            }
        });

        $this->command?->info('DemoBulkSeeder: created/updated 90 anggota and 90 peminjaman (dates 2026-01-01 to 2026-03-31).');
        $this->command?->info('Default password for demo anggota accounts: anggota12345');
    }
}