<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * السماح فقط للمشرفين (admin و superAdmin)
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array(Auth::user()?->type, ['admin', 'superAdmin'], true)) {
            return $next($request);
        }

        return response()->view('pages.errors.404', [], 403);
    }
}
