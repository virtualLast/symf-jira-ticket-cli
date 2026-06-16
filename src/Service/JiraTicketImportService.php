<?php

declare(strict_types=1);

namespace App\Service;

use App\Jira\JiraClient;
use App\Jira\JiraIssuePayloadFactory;
use Exception;

class JiraTicketImportService
{
    public function __construct(
        private readonly MarkdownDocumentFinder $finder,
        private readonly TicketTemplateRenderer $renderer,
        private readonly JiraIssuePayloadFactory $payloadFactory,
        private readonly JiraClient $jiraClient,
    ) {
    }

    public function import(string $directory): ImportRunResult
    {
        $files = $this->finder->find($directory);

        $results = [];
        $created = 0;
        $failed = 0;

        foreach ($files as $file) {
            $filename = basename($file);
            try {
                $rendered = $this->renderer->render($file);
                $summary = $this->extractSummary($file, $rendered);
                $payload = $this->payloadFactory->create($summary, $rendered);

                $issue = $this->jiraClient->createIssue($payload);

                $results[] = ImportResult::success($filename, $issue->key);
                $created++;
            } catch (Exception $e) {
                $results[] = ImportResult::failure($filename, $e->getMessage());
                $failed++;
            }
        }

        return new ImportRunResult(
            $results,
            count($files),
            $created,
            $failed
        );
    }

    private function extractSummary(string $filePath, string $renderedContent): string
    {
        // Try to find first H1 heading in rendered content
        if (preg_match('/^#\s+(.+)$/m', $renderedContent, $matches)) {
            return trim($matches[1]);
        }

        // Fallback to filename without extension
        return pathinfo($filePath, PATHINFO_FILENAME);
    }
}
