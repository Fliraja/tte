<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Rute /v dan /v/{kode} menjadi 404 selama flag TTE_RME_VERIFIKASI_ENABLED mati. */
class EnsureRmeVerifikasiEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('tte.rme_verifikasi_enabled'), 404);

        return $next($request);
    }
}
