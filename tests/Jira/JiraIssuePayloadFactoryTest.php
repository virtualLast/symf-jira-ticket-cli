<?php

declare(strict_types=1);

namespace App\Tests\Jira;

use App\Jira\JiraAdfFactory;
use App\Jira\JiraIssuePayloadFactory;
use PHPUnit\Framework\TestCase;

class JiraIssuePayloadFactoryTest extends TestCase
{
    /**
     * Verifies that the payload factory correctly constructs the Jira issue payload.
     *
     * This test checks if the factory properly assembles the project key, issue type,
     * summary, and converts the markdown content into the Atlassian Document Format (ADF)
     * structure expected by the Jira API.
     */
    public function testCreatePayload(): void
    {
        $adfFactory = new JiraAdfFactory();
        $factory = new JiraIssuePayloadFactory($adfFactory, 'PROJ', 'Task');

        $payload = $factory->create('Test Summary', 'Test Content');

        $expected = [
            'fields' => [
                'project' => ['key' => 'PROJ'],
                'issuetype' => ['name' => 'Task'],
                'summary' => 'Test Summary',
                'description' => [
                    'type' => 'doc',
                    'version' => 1,
                    'content' => [
                        [
                            'type' => 'paragraph',
                            'content' => [
                                ['type' => 'text', 'text' => 'Test Content'],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this->assertEquals($expected, $payload);
    }
}
