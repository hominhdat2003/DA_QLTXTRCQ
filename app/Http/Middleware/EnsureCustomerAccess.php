<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomerAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return redirect()->guest(route('customer.login'));
        }

        abort_unless($request->user()->role === 'customer' && $request->user()->is_active, 403);

        return $next($request);
    }
}
