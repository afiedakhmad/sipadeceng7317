<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Pastikan user yang login memiliki salah satu peran yang diizinkan.
     *
     * Contoh pemakaian pada route:
     *   Route::get('/kelola', ...)->middleware('role:admin');
     *   Route::get('/laporan', ...)->middleware('role:admin,pimpinan');
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403, 'Anda harus login terlebih dahulu.');
        }

        if (! in_array($user->peran, $peran, true)) {
            abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
        }

        return $next($request);
    }
}
