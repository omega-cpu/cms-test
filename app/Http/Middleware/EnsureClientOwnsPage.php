<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\ClientPage;

class EnsureClientOwnsPage
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user) {
            abort(401);
        }

        if ($user->isAdmin()) {
            return $next($request);
        }

        $page = $request->route('client_page');
        if ($page instanceof ClientPage) {
            if ($page->user_id !== $user->id) {
                abort(403);
            }
        }

        return $next($request);
    }
}
