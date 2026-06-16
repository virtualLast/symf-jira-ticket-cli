<?php

declare(strict_types=1);

namespace App\Jira;

final readonly class CreatedIssue
{
    public function __construct(
        public string $id,
        public string $key,
        public string $self,
    ) {
    }
}
