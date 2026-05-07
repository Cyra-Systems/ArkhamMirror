<?php

declare(strict_types=1);

namespace App\Frame\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Spatie\Multitenancy\Models\Tenant;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the current tenant from the request when SHATTERED_TENANT_MODE=multi.
 * In single-tenant mode this is a no-op.
 *
 * Tenant resolution order:
 *   1. X-Tenant header (used by API)
 *   2. tenant subdomain (used by web)
 *   3. session('tenant_id') (used by web fallback)
 */
final class TenantContext
{
    public function handle(Request $request, Closure $next): Response
    {
        if ((string) config('shattered.tenant_mode') !== 'multi') {
            return $next($request);
        }

        $tenantId = $request->header('X-Tenant')
            ?: $this->subdomain($request)
            ?? (string) $request->session()->get('tenant_id', '');

        if ($tenantId !== '') {
            $tenant = Tenant::query()->find($tenantId);
            if ($tenant) {
                $tenant->makeCurrent();
            }
        }

        return $next($request);
    }

    private function subdomain(Request $request): ?string
    {
        $host = $request->getHost();
        $parts = explode('.', $host);

        return count($parts) >= 3 ? $parts[0] : null;
    }
}
