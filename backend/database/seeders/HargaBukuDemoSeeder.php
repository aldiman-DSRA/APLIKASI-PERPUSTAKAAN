<?php

namespace Database\Seeders;

use App\Models\Buku;
use Illuminate\Database\Seeder;

/**
 * Mengisi harga satuan untuk enam buku demo bawaan SiPustaka.
 *
 * Aman dijalankan berulang kali: hanya mengisi baris yang harganya masih kosong
 * dan hanya untuk ID buku demo, sehingga tidak menimpa data pengguna.
 */
class HargaBukuDemoSeeder extends Seeder
{
    public function run(): void
    {
        $harga = [
            'BK-000001' => 85000,
            'BK-000002' => 120000,
            'BK-000003' => 95000,
            'BK-000004' => 110000,
            'BK-000005' => 135000,
            'BK-000006' => 90000,
        ];

        foreach ($harga as $idBuku => $nilai) {
            Buku::query()
                ->where('id_buku', $idBuku)
                ->whereNull('harga_satuan')
                ->update(['harga_satuan' => $nilai]);
        }
    }
}
