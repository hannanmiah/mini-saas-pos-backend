<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenantMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api/login') || $request->is('api/register')) {
            return $next($request);
        }

        $tenantId = $request->header('X-Tenant-ID');

        if (! $tenantId) {
            return response()->json(['message' => 'X-Tenant-ID header is required'], Response::HTTP_BAD_REQUEST);
        }

        $tenant = Tenant::find($tenantId);

        if (! $tenant) {
            return response()->json(['message' => 'Tenant not found'], Response::HTTP_NOT_FOUND);
        }

        if (! $tenant->is_active) {
            return response()->json(['message' => 'Tenant is not active'], Response::HTTP_FORBIDDEN);
        }

        $request->merge(['tenant' => $tenant]);
        $request->attributes->set('tenant', $tenant);

        return $next($request);
    }
}
