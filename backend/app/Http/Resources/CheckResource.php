<?php

namespace App\Http\Resources;

use App\Models\SiteCheck;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SiteCheck
 */
class CheckResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'status' => $this->status,
            'http_status' => $this->http_status,
            'response_ms' => $this->response_ms,
            'error' => $this->error,
            'checked_at' => $this->checked_at->toIso8601String(),
        ];
    }
}
