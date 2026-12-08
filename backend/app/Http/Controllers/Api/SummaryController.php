<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\SiteCheck;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SummaryController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $sites = $request->user()->sites()->get();
        $since = now()->subDay();

        $checks = SiteCheck::whereIn('site_id', $sites->pluck('id'))->where('checked_at', '>=', $since);
        $total = (clone $checks)->count();
        $up = (clone $checks)->where('status', Site::STATUS_UP)->count();

        $warningDays = config('sitewatch.ssl_warning_days');

        return response()->json([
            'sites' => $sites->count(),
            'up' => $sites->where('status', Site::STATUS_UP)->count(),
            'down' => $sites->where('status', Site::STATUS_DOWN)->count(),
            'paused' => $sites->where('is_active', false)->count(),
            'uptime_24h' => $total ? round($up / $total * 100, 2) : null,
            'avg_response_ms_24h' => ($avg = (clone $checks)->avg('response_ms')) ? (int) round($avg) : null,
            'ssl_expiring_soon' => $sites->filter(fn (Site $s) => $s->sslDaysLeft() !== null && $s->sslDaysLeft() <= $warningDays)->count(),
        ]);
    }
}
