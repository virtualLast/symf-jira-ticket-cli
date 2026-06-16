<?php

declare(strict_types=1);

namespace App\Service;

final readonly class ImportResult
{
    public function __construct(
        public string $filename,
        public bool $success,
        public ?string $issueKey = null,
        public ?string $error = null,
    ) {
    }

    public static function success(string $filename, string $issueKey): self
    {
        return new self($filename, true, $issueKey);
    }

    public static function failure(string $filename, string $error): self
    {
        return new self($filename, false, null, $error);
    }
}
