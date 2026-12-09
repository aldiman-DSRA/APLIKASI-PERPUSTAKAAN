<?php

namespace App\Console\Commands;

use App\Services\Analytics\DashboardAnalyticsService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SnapshotDashboardKpi extends Command
{
    protected $signature = 'bi:snapshot {--periode= : Bulan snapshot format YYYY-MM (default bulan berjalan)}';

    protected $description = 'Simpan snapshot KPI bulanan (K1-K12) untuk audit dan riwayat Dashboard BI Pimpinan';

    public function handle(DashboardAnalyticsService $analytics): int
    {
        $periodeInput = trim((string) $this->option('periode'));

        if ($periodeInput !== '') {
            if (! preg_match('/^\d{4}-\d{2}$/', $periodeInput)) {
                $this->error('Format --periode harus YYYY-MM, misalnya 2026-12.');

                return self::FAILURE;
            }

            $month = Carbon::createFromFormat('Y-m', $periodeInput)->startOfMonth();
        } else {
            $month = now()->startOfMonth();
        }

        $saved = $analytics->recordMonthlySnapshot($month);

        $this->info("Snapshot KPI {$month->format('Y-m')} tersimpan ({$saved} indikator).");

        return self::SUCCESS;
    }
}
