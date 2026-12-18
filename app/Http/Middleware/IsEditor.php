<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class IsEditor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check() || ! Auth::user()->canManageArticles()) {
            abort(403, 'Akses Ditolak. Ganti role menjadi Editor untuk mengelola artikel.');
        }

        return $next($request);
    }
}
