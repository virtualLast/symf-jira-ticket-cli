<?php

declare(strict_types=1);

namespace App\Jira;

class JiraIssuePayloadFactory
{
    public function __construct(
        private readonly JiraAdfFactory $adfFactory,
        private readonly string $projectKey,
        private readonly string $defaultIssueType,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function create(string $summary, string $renderedContent): array
    {
        return [
            'fields' => [
                'project' => [
                    'key' => $this->projectKey,
                ],
                'issuetype' => [
                    'name' => $this->defaultIssueType,
                ],
                'summary' => $summary,
                'description' => $this->adfFactory->createFromPlainText($renderedContent),
            ],
        ];
    }
}
