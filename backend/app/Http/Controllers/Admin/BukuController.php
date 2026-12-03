<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ManagesBuku;
use App\Http\Controllers\Controller;

class BukuController extends Controller
{
    use ManagesBuku;

    protected string $layout = 'admin.layouts.app';

    protected string $routePrefix = 'admin.buku';

    protected string $eyebrow = 'Admin Panel';
}
