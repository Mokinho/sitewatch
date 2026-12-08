<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SiteRequest;
use App\Http\Resources\SiteResource;
use App\Jobs\CheckSite;
use App\Models\Site;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class SiteController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $sites = $this->withStats($request->user()->sites()->getQuery())
            ->orderBy('name')
            ->get();

        return SiteResource::collection($sites);
    }

    public function store(SiteRequest $request): JsonResponse
    {
        $site = $request->user()->sites()->create($request->validated());

        // Run the first check straight away so the dashboard has data.
        CheckSite::dispatch($site);

        return (new SiteResource($site->refresh()))->response()->setStatusCode(201);
    }

    public function show(Site $site): SiteResource
    {
        Gate::authorize('view', $site);

        return new SiteResource($this->withStats(Site::whereKey($site->id))->firstOrFail());
    }

    public function update(SiteRequest $request, Site $site): SiteResource
    {
        Gate::authorize('update', $site);

        $site->update($request->validated());

        return new SiteResource($this->withStats(Site::whereKey($site->id))->firstOrFail());
    }

    public function destroy(Site $site): JsonResponse
    {
        Gate::authorize('delete', $site);

        $site->delete();

        return response()->json(null, 204);
    }

    /**
     * Run a check right now instead of waiting for the schedule.
     */
    public function checkNow(Site $site): SiteResource
    {
        Gate::authorize('update', $site);

        CheckSite::dispatchSync($site);

        return new SiteResource($this->withStats(Site::whereKey($site->id))->firstOrFail());
    }

    /**
     * Add 24-hour uptime and average response time to the query.
     */
    private function withStats(Builder $query): Builder
    {
        $since = now()->subDay();

        return $query
            ->withCount([
                'checks as checks_24h_count' => fn ($q) => $q->where('checked_at', '>=', $since),
                'checks as checks_24h_up_count' => fn ($q) => $q->where('checked_at', '>=', $since)->where('status', Site::STATUS_UP),
            ])
            ->withAvg(['checks as avg_response_ms_24h' => fn ($q) => $q->where('checked_at', '>=', $since)], 'response_ms');
    }
}
