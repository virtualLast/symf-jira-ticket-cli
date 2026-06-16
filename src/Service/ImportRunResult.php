<?php

declare(strict_types=1);

namespace App\Service;

final readonly class ImportRunResult
{
    /**
     * @param list<ImportResult> $results
     */
    public function __construct(
        public array $results,
        public int $processed,
        public int $created,
        public int $failed,
    ) {
    }
}
