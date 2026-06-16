<?php

declare(strict_types=1);

namespace App\Service;

use RuntimeException;
use Twig\Environment;

class TicketTemplateRenderer
{
    public function __construct(
        private readonly Environment $twig,
    ) {
    }

    public function render(string $filePath): string
    {
        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new RuntimeException(sprintf('Could not read file "%s".', $filePath));
        }

        try {
            return $this->twig->render('jira/ticket-template.md.twig', [
                'content' => $content,
                'filename' => basename($filePath),
            ]);
        } catch (\Exception $e) {
            throw new RuntimeException(
                sprintf('Error rendering template for file "%s": %s', $filePath, $e->getMessage()),
                0,
                $e
            );
        }
    }
}
