<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInternal
{
    /**
     * Modul redaksi internal (pengguna, kategori, laporan, activity log, video admin)
     * tidak boleh diakses akun eksternal walau URL diketik langsung.
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user() && $request->user()->isInternal(), 403, 'Modul ini hanya untuk akun internal.');

        return $next($request);
    }
}
