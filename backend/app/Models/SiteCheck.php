<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteCheck extends Model
{
    use Prunable;

    public $timestamps = false;

    protected $fillable = ['status', 'http_status', 'response_ms', 'error', 'checked_at'];

    protected function casts(): array
    {
        return [
            'http_status' => 'integer',
            'response_ms' => 'integer',
            'checked_at' => 'datetime',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function prunable(): Builder
    {
        return static::where('checked_at', '<', now()->subDays(config('sitewatch.keep_checks_days')));
    }
}
