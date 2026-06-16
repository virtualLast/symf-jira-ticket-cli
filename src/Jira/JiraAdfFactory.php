<?php

declare(strict_types=1);

namespace App\Jira;

class JiraAdfFactory
{
    /**
     * @return array{type: string, version: int, content: list<array<string, mixed>>}
     */
    public function createFromPlainText(string $text): array
    {
        return [
            'type' => 'doc',
            'version' => 1,
            'content' => [
                [
                    'type' => 'paragraph',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => $text,
                        ],
                    ],
                ],
            ],
        ];
    }
}
