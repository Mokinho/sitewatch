<?php

namespace App\Http\Resources;

use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Site
 */
class SiteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $total = $this->checks_24h_count ?? null;
        $up = $this->checks_24h_up_count ?? null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'url' => $this->url,
            'check_interval_minutes' => $this->check_interval_minutes,
            'is_active' => $this->is_active,
            'status' => $this->status,
            'last_http_status' => $this->last_http_status,
            'last_response_ms' => $this->last_response_ms,
            'last_checked_at' => $this->last_checked_at?->toIso8601String(),
            'uptime_24h' => $total ? round($up / $total * 100, 2) : null,
            'avg_response_ms_24h' => $this->whenHas('avg_response_ms_24h', fn () => $this->avg_response_ms_24h === null ? null : (int) round($this->avg_response_ms_24h)),
            'ssl' => [
                'expires_at' => $this->ssl_expires_at?->toIso8601String(),
                'days_left' => $this->sslDaysLeft(),
                'expiring_soon' => $this->sslDaysLeft() !== null && $this->sslDaysLeft() <= config('sitewatch.ssl_warning_days'),
            ],
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
