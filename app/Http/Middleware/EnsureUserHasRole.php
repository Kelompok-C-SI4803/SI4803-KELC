<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * PBI 33-B — RBAC.
 *
 * Pemakaian di route: ->middleware('role:admin'), ->middleware('role:customer'),
 * atau beberapa peran sekaligus: ->middleware('role:admin,therapist').
 *
 * Aturan: tamu diarahkan ke login (401 bila rute login belum ada), akun nonaktif
 * ditolak (403), dan peran yang tidak terdaftar ditolak (403). Tanpa daftar
 * peran, semua akses ditolak (deny by default).
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            if ($request->expectsJson() || ! Route::has('login')) {
                abort(401, 'Silakan masuk terlebih dahulu.');
            }

            return redirect()->guest(route('login'));
        }

        if (! $user->is_active) {
            abort(403, 'Akun Anda dinonaktifkan. Hubungi admin platform.');
        }

        if (! in_array($user->role, $roles, true)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}
