<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Incident extends Model
{
    public $timestamps = false;

    protected $fillable = ['reason', 'started_at', 'resolved_at'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function durationMinutes(): int
    {
        return (int) $this->started_at->diffInMinutes($this->resolved_at ?? now());
    }
}
