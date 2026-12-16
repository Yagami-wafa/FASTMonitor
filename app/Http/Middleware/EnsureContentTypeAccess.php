<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Guards the {type} schedule routes: the role must own that content stream. */
class EnsureContentTypeAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $type = $request->route('type');

        abort_unless($type && $request->user()?->canAccessType($type), 403);

        return $next($request);
    }
}
