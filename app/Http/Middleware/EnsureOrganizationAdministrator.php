<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganizationAdministrator
{
    public function handle(Request $request, Closure $next): Response
    {
        $organization = $request->route('organization');
        abort_unless($organization instanceof Organization && $organization->is_active, 404);

        abort_unless($request->user('identity')?->isOrganizationAdministrator($organization), 403);

        return $next($request);
    }
}
