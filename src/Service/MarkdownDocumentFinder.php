<?php

declare(strict_types=1);

namespace App\Service;

use RuntimeException;
use Symfony\Component\Finder\Finder;

class MarkdownDocumentFinder
{
    /**
     * @return list<string>
     */
    public function find(string $directory): array
    {
        if (!is_dir($directory)) {
            throw new RuntimeException(sprintf('The directory "%s" does not exist.', $directory));
        }

        if (!is_readable($directory)) {
            throw new RuntimeException(sprintf('The directory "%s" is not readable.', $directory));
        }

        $finder = new Finder();
        $finder->files()
            ->in($directory)
            ->depth('== 0')
            ->name('*.md');

        $files = [];
        foreach ($finder as $file) {
            $files[] = $file->getRealPath();
        }

        if (count($files) === 0) {
            throw new RuntimeException(sprintf('No top-level Markdown files found in "%s".', $directory));
        }

        sort($files);

        return $files;
    }
}
