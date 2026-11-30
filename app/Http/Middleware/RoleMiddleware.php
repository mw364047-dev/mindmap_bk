<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /** Batasi route untuk peran yang disebutkan pada middleware role:<peran>. */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        // Akun yang dinonaktifkan setelah login tidak boleh mempertahankan akses.
        if (! $user || ! $user->aktif || $user->role !== $role) {
            return response()->view('errors.403', [], 403);
        }

        return $next($request);
    }
}
