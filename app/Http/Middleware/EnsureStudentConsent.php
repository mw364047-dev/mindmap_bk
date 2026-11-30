<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStudentConsent
{
    /** Minta persetujuan siswa sebelum membuka fitur pada area siswa. */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->role !== 'siswa') {
            abort(403);
        }

        if (! $user->consent_at) {
            return redirect()->route('siswa.consent.show');
        }

        return $next($request);
    }
}
