<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Jira\CreatedIssue;
use App\Jira\JiraClient;
use App\Jira\JiraIssuePayloadFactory;
use App\Service\JiraTicketImportService;
use App\Service\MarkdownDocumentFinder;
use App\Service\TicketTemplateRenderer;
use PHPUnit\Framework\TestCase;

class JiraTicketImportServiceTest extends TestCase
{
    /**
     * Verifies the full import flow of Jira tickets from Markdown documents.
     *
     * This test simulates finding Markdown files, rendering them into templates,
     * creating Jira issue payloads, and successfully calling the Jira API to create issues.
     * It asserts that the correct number of issues were processed and created.
     */
    public function testImportFullFlow(): void
    {
        $finder = $this->createStub(MarkdownDocumentFinder::class);
        $finder->method('find')->willReturn(['/path/to/ticket1.md', '/path/to/ticket2.md']);

        $renderer = $this->createStub(TicketTemplateRenderer::class);
        $renderer->method('render')->willReturnMap([
            ['/path/to/ticket1.md', "# Ticket 1\nContent 1"],
            ['/path/to/ticket2.md', "# Ticket 2\nContent 2"],
        ]);

        $payloadFactory = $this->createStub(JiraIssuePayloadFactory::class);
        $payloadFactory->method('create')->willReturn(['fields' => []]);

        $jiraClient = $this->createMock(JiraClient::class);
        $jiraClient->expects($this->exactly(2))
            ->method('createIssue')
            ->willReturnOnConsecutiveCalls(
                new CreatedIssue('1', 'PROJ-1', 'self-1'),
                new CreatedIssue('2', 'PROJ-2', 'self-2')
            );

        $service = new JiraTicketImportService($finder, $renderer, $payloadFactory, $jiraClient);

        $runResult = $service->import('/some/dir');

        $this->assertEquals(2, $runResult->processed);
        $this->assertEquals(2, $runResult->created);
        $this->assertEquals(0, $runResult->failed);
        $this->assertCount(2, $runResult->results);
        $this->assertEquals('PROJ-1', $runResult->results[0]->issueKey);
        $this->assertEquals('PROJ-2', $runResult->results[1]->issueKey);
    }

    /**
     * Verifies that the import process continues even if an individual ticket import fails.
     *
     * This test simulates a scenario where the first ticket creation fails due to an API error,
     * but the second one succeeds. It uses a callback on the Jira client mock to throw an exception
     * on the first call and return a success on the second. It asserts that both tickets were
     * processed, one failed, and one was created.
     */
    public function testImportContinuesOnFailure(): void
    {
        $finder = $this->createStub(MarkdownDocumentFinder::class);
        $finder->method('find')->willReturn(['/path/to/fail.md', '/path/to/success.md']);

        $renderer = $this->createStub(TicketTemplateRenderer::class);
        $renderer->method('render')->willReturnMap([
            ['/path/to/fail.md', "Fail"],
            ['/path/to/success.md', "Success"],
        ]);

        $payloadFactory = $this->createStub(JiraIssuePayloadFactory::class);
        $payloadFactory->method('create')->willReturn(['fields' => []]);

        $jiraClient = $this->createStub(JiraClient::class);
        $jiraClient->method('createIssue')->willReturnCallback(function ($payload) {
            static $call = 0;
            if ($call++ === 0) {
                throw new \RuntimeException('API Error');
            }
            return new CreatedIssue('2', 'PROJ-2', 'self-2');
        });

        $service = new JiraTicketImportService($finder, $renderer, $payloadFactory, $jiraClient);

        $runResult = $service->import('/some/dir');

        $this->assertEquals(2, $runResult->processed);
        $this->assertEquals(1, $runResult->created);
        $this->assertEquals(1, $runResult->failed);
        $this->assertFalse($runResult->results[0]->success);
        $this->assertTrue($runResult->results[1]->success);
    }
}
