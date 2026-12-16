<?php

namespace App\Http\Middleware;

use App\Services\MarketData\MarketSnapshotService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refreshes the stored market snapshot on request (no scheduler): page loads and Livewire updates, such as the
 * notification bell poll, call ensureFresh(), which returns at once while the snapshot is younger than its TTL.
 */
class RefreshMarketData
{
    public function __construct(private readonly MarketSnapshotService $snapshot) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (config('stockdata.live_refresh') && ($request->isMethod('GET') || $request->hasHeader('X-Livewire'))) {
            $this->snapshot->ensureFresh();
        }

        return $next($request);
    }
}
