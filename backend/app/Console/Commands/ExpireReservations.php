<?php

namespace App\Console\Commands;

use App\Services\ReservationService;
use Illuminate\Console\Command;

class ExpireReservations extends Command
{
    protected $signature = 'reservasi:expire';

    protected $description = 'Batalkan reservasi yang melewati batas ambil dan promosikan antrean berikutnya';

    public function handle(ReservationService $service): int
    {
        $expired = $service->expireDue();
        $promoted = $service->syncAll();

        $this->info("Reservasi kedaluwarsa: {$expired}. Reservasi dipromosikan: {$promoted}.");

        return self::SUCCESS;
    }
}
