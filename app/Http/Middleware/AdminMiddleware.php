<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminMiddleware
{
    // cek role admin
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()->role != 'admin') {
            abort(403);
        }

        return $next($request);
    }
}
