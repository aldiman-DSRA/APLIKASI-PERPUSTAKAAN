<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePetugasIsKepala
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user('petugas')?->isKepala(), 403);

        return $next($request);
    }
}
