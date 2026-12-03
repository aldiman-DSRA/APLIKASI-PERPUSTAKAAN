<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ManagesAnggota;
use App\Http\Controllers\Controller;

class AnggotaController extends Controller
{
    use ManagesAnggota;

    protected string $layout = 'admin.layouts.app';

    protected string $routePrefix = 'admin.anggota';

    protected string $eyebrow = 'Admin Panel';
}
