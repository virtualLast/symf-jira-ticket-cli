<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Command\CreateJiraTicketCommand;
use App\Service\ImportResult;
use App\Service\ImportRunResult;
use App\Service\JiraTicketImportService;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Bundle\FrameworkBundle\Console\Application;

class CreateJiraTicketCommandTest extends KernelTestCase
{
    /**
     * Verifies that the command executes successfully and outputs the expected results.
     *
     * This test mocks the JiraTicketImportService to return a successful import result.
     * It then manually instantiates the CreateJiraTicketCommand with the mocked service,
     * executes it using CommandTester, and asserts that the command was successful
     * and the output contains the expected success messages.
     */
    public function testExecuteSuccess(): void
    {
        $kernel = self::bootKernel();
        $application = new Application($kernel);

        $importService = $this->createStub(JiraTicketImportService::class);
        $importService->method('import')->willReturn(new ImportRunResult(
            [ImportResult::success('test.md', 'PROJ-123')],
            1,
            1,
            0
        ));

        // Use container to inject mock service if needed, but for simplicity we can use CommandTester
        $command = $application->find('app:create-jira-ticket');
        // We need to inject the mock into the command.
        // In a real Symfony app we might use a test container, but here we can manually instantiate.

        $tester = new CommandTester($command);

        // This won't use the mock unless we've wired it.
        // Let's manually create the command for the test to be sure.
        $command = new CreateJiraTicketCommand($importService);
        $tester = new CommandTester($command);

        $tester->execute(['markdown-directory' => '/tmp']);

        $tester->assertCommandIsSuccessful();
        $output = $tester->getDisplay();
        $this->assertStringContainsString('✓ test.md -> PROJ-123', $output);
        $this->assertStringContainsString('Processed: 1 Created: 1 Failed: 0', $output);
    }

    /**
     * Verifies that the command handles import failures correctly.
     *
     * This test mocks the JiraTicketImportService to return a failure import result.
     * It executes the command and asserts that the exit code indicates failure (1)
     * and the output contains the error message and failure statistics.
     */
    public function testExecuteFailure(): void
    {
        $importService = $this->createStub(JiraTicketImportService::class);
        $importService->method('import')->willReturn(new ImportRunResult(
            [ImportResult::failure('test.md', 'Some Error')],
            1,
            0,
            1
        ));

        $command = new CreateJiraTicketCommand($importService);
        $tester = new CommandTester($command);

        $tester->execute(['markdown-directory' => '/tmp']);

        $this->assertEquals(1, $tester->getStatusCode());
        $output = $tester->getDisplay();
        $this->assertStringContainsString('✗ test.md -> Some Error', $output);
        $this->assertStringContainsString('Processed: 1 Created: 0 Failed: 1', $output);
    }
}
