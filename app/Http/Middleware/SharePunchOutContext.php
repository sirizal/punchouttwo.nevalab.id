<?php

namespace App\Http\Middleware;

use App\Support\Coupa\PunchOutContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

final class SharePunchOutContext
{
    /**
     * Share the active PunchOut session with every Blade view.
     */
    public function handle(Request $request, Closure $next): Response
    {
        View::share('punchoutSession', app(PunchOutContext::class)->current());

        return $next($request);
    }
}
