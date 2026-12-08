<?php

namespace App\Services;

use App\Models\Site;

/**
 * The outcome of a single HTTP check.
 */
final readonly class CheckResult
{
    public function __construct(
        public string $status,
        public ?int $httpStatus,
        public ?int $responseMs,
        public ?string $error = null,
    ) {}

    public function isUp(): bool
    {
        return $this->status === Site::STATUS_UP;
    }

    public function reason(): string
    {
        return $this->error ?? "HTTP {$this->httpStatus}";
    }
}
