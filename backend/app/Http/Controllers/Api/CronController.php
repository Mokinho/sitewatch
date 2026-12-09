<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

/**
 * Lets an external scheduler (GitHub Actions on the free deployment) run the checks
 * when the host has no cron. It only checks sites that are already due, so calling it
 * more often than needed does nothing extra.
 */
class CronController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $token = config('sitewatch.cron_token');
        if ($token && ! hash_equals($token, (string) $request->query('token'))) {
            abort(403);
        }

        $started = microtime(true);
        Artisan::call('sites:check');
        $output = trim(Artisan::output());

        // Prune old check results at most once a day.
        if (Cache::add('sitewatch:pruned', true, now()->addDay())) {
            Artisan::call('model:prune');
        }

        return response()->json([
            'result' => $output,
            'seconds' => round(microtime(true) - $started, 2),
        ]);
    }
}
