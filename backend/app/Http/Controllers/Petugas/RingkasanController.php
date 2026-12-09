<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Services\ReservationService;
use Illuminate\View\View;

class RingkasanController extends Controller
{
    public function index(ReservationService $reservations, DashboardController $dashboard): View
    {
        $data = $dashboard->buildSummaryData($reservations);
        $data['isRingkasanPage'] = true;

        return view('petugas.ringkasan', $data);
    }
}
