<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pembatas akses halaman admin (sementara).
 * Setelah middleware RBAC milik PBI 33-B (role:admin) di-merge,
 * ganti pemakaian class ini di routes/admin.php dengan 'role:admin'.
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return Route::has('login')
                ? redirect()->guest(route('login'))
                : abort(401, 'Silakan masuk terlebih dahulu.');
        }

        if (! $user->isAdmin() || ! $user->is_active) {
            abort(403, 'Halaman ini hanya untuk admin.');
        }

        return $next($request);
    }
}
