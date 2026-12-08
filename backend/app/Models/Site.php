<?php

namespace App\Models;

use Database\Factories\SiteFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Site extends Model
{
    /** @use HasFactory<SiteFactory> */
    use HasFactory;

    public const STATUS_UP = 'up';

    public const STATUS_DOWN = 'down';

    public const STATUS_UNKNOWN = 'unknown';

    protected $fillable = ['name', 'url', 'check_interval_minutes', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'check_interval_minutes' => 'integer',
            'last_http_status' => 'integer',
            'last_response_ms' => 'integer',
            'last_checked_at' => 'datetime',
            'ssl_expires_at' => 'datetime',
            'ssl_checked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function checks(): HasMany
    {
        return $this->hasMany(SiteCheck::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    public function openIncident(): ?Incident
    {
        return $this->incidents()->whereNull('resolved_at')->latest('started_at')->first();
    }

    /**
     * Active sites whose next check is due.
     */
    public function scopeDue(Builder $query): Builder
    {
        return $query->where('is_active', true)->where(function (Builder $q) {
            $q->whereNull('last_checked_at')
                ->orWhereRaw($this->dueExpression(), [now()]);
        });
    }

    /**
     * Driver-aware "last_checked_at + interval <= now" expression.
     */
    protected function dueExpression(): string
    {
        return match ($this->getConnection()->getDriverName()) {
            'sqlite' => "datetime(last_checked_at, '+' || check_interval_minutes || ' minutes') <= ?",
            'pgsql' => "last_checked_at + (check_interval_minutes || ' minutes')::interval <= ?",
            default => 'DATE_ADD(last_checked_at, INTERVAL check_interval_minutes MINUTE) <= ?',
        };
    }

    public function host(): string
    {
        return (string) parse_url($this->url, PHP_URL_HOST);
    }

    public function usesHttps(): bool
    {
        return parse_url($this->url, PHP_URL_SCHEME) === 'https';
    }

    public function sslDaysLeft(): ?int
    {
        return $this->ssl_expires_at
            ? (int) floor(now()->diffInDays($this->ssl_expires_at, false))
            : null;
    }

    public function needsSslRefresh(): bool
    {
        return $this->usesHttps() && (
            $this->ssl_checked_at === null
            || $this->ssl_checked_at->lt(now()->subHours(config('sitewatch.ssl_refresh_hours')))
        );
    }
}
