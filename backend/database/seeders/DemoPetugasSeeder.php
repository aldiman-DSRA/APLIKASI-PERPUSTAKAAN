<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoPetugasSeeder extends Seeder
{
    /**
     * Create local demonstration accounts. Never seed these credentials in production.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('Demo petugas accounts are limited to local and testing environments.');

            return;
        }

        $accounts = [
            ['id_petugas' => 'STF-001', 'username' => 'admin', 'password' => 'admin12345', 'nama_petugas' => 'Admin SiPustaka', 'peran' => 'Admin', 'no_telepon' => '081200000001'],
            ['id_petugas' => 'STF-002', 'username' => 'petugas', 'password' => 'petugas12345', 'nama_petugas' => 'Petugas Sirkulasi', 'peran' => 'Petugas', 'no_telepon' => '081200000002'],
            ['id_petugas' => 'STF-003', 'username' => 'kepala', 'password' => 'kepala12345', 'nama_petugas' => 'Kepala Perpustakaan', 'peran' => 'Kepala', 'no_telepon' => '081200000003'],
        ];

        foreach ($accounts as $account) {
            DB::table('petugas')->insertOrIgnore([
                'id_petugas' => $account['id_petugas'],
                'username' => $account['username'],
                'password_hash' => Hash::make($account['password']),
                'nama_petugas' => $account['nama_petugas'],
                'peran' => $account['peran'],
                'no_telepon' => $account['no_telepon'],
            ]);
        }
    }
}
