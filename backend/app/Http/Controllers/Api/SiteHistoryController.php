<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CheckResource;
use App\Http\Resources\IncidentResource;
use App\Models\Site;
use App\Services\Contracts\DnsResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

class SiteHistoryController extends Controller
{
    public function checks(Request $request, Site $site): AnonymousResourceCollection
    {
        Gate::authorize('view', $site);

        $hours = min(max((int) $request->query('hours', 24), 1), 24 * 30);

        $checks = $site->checks()
            ->where('checked_at', '>=', now()->subHours($hours))
            ->orderBy('checked_at')
            ->limit(2000)
            ->get();

        return CheckResource::collection($checks);
    }

    public function incidents(Site $site): AnonymousResourceCollection
    {
        Gate::authorize('view', $site);

        return IncidentResource::collection(
            $site->incidents()->latest('started_at')->limit(50)->get()
        );
    }

    public function dns(Site $site, DnsResolver $resolver): JsonResponse
    {
        Gate::authorize('view', $site);

        $records = Cache::remember(
            "dns:{$site->host()}",
            now()->addMinutes(10),
            fn () => $resolver->records($site->host()),
        );

        return response()->json(['host' => $site->host(), 'records' => $records]);
    }
}
