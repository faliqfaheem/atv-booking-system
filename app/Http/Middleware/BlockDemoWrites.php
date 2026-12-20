<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The public demo admin (users.is_demo) may look at every admin page but change nothing:
 * any write request is bounced back with a message. Logging out is still allowed.
 */
class BlockDemoWrites
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->is_demo
            && ! $request->isMethodSafe()
            && ! $request->routeIs('admin.logout')) {
            return back()->with('error', "This is a read-only demo account, so changes aren't saved.");
        }

        return $next($request);
    }
}
