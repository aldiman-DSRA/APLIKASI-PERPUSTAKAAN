<?php

namespace Database\Seeders;

use App\Support\IdGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Seed aman untuk production.
 *
 * - Katalog hanya diimpor saat tabel kategori masih kosong.
 * - Akun admin dibuat dari config/sipustaka.php, bukan password demo di repo.
 * - Aman dijalankan berulang kali saat container restart.
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedCatalog();
        $this->seedAdmin();
    }

    private function seedCatalog(): void
    {
        if (DB::table('kategori')->exists()) {
            $this->command?->info('Katalog sudah berisi data; seed katalog dilewati.');

            return;
        }

        $path = database_path('seeders/sipustaka_catalog_seed.sql');

        if (! File::exists($path)) {
            $this->command?->warn('File sipustaka_catalog_seed.sql tidak ditemukan.');

            return;
        }

        $sql = preg_replace('/^\s*--.*$/m', '', File::get($path));
        $statements = array_filter(array_map('trim', explode(';', $sql)));

        DB::transaction(function () use ($statements): void {
            foreach ($statements as $statement) {
                DB::unprepared($statement);
            }
        });

        $this->command?->info('Katalog contoh berhasil diimpor.');
    }

    private function seedAdmin(): void
    {
        $password = (string) config('sipustaka.admin.password');

        if ($password === '') {
            $this->command?->warn('SIPUSTAKA_ADMIN_PASSWORD belum diisi; akun admin tidak dibuat.');

            return;
        }

        $username = Str::lower(trim((string) config('sipustaka.admin.username')));
        $username = $username !== '' ? $username : 'admin';

        $exists = DB::table('petugas')
            ->whereRaw('LOWER(username) = ?', [$username])
            ->exists();

        if ($exists) {
            $this->command?->info("Akun petugas '{$username}' sudah ada; seed admin dilewati.");

            return;
        }

        DB::table('petugas')->insert([
            'id_petugas' => IdGenerator::next('petugas', 'id_petugas', 'STF-', 3),
            'username' => $username,
            'password_hash' => Hash::make($password),
            'nama_petugas' => (string) config('sipustaka.admin.name'),
            'peran' => 'Admin',
            'no_telepon' => config('sipustaka.admin.phone'),
        ]);

        $this->command?->info("Akun admin '{$username}' berhasil dibuat.");
    }
}
