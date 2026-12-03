<?php

namespace App\Services\Metrics;

final readonly class IngestResult
{
    /**
     * @param  array<int|string, list<string>>  $errors  messages per row label (line number or index)
     */
    public function __construct(
        public int $created,
        public int $updated,
        public array $errors,
        public bool $stored,
    ) {}

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }
}
