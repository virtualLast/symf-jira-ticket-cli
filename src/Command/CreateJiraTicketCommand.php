<?php

namespace App\Command;

use App\Service\JiraTicketImportService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:create-jira-ticket',
    description: 'Import Markdown files as Jira tickets',
)]
class CreateJiraTicketCommand extends Command
{
    public function __construct(
        private readonly JiraTicketImportService $importService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('markdown-directory', InputArgument::REQUIRED, 'The directory containing Markdown files')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $directory = $input->getArgument('markdown-directory');

        try {
            $runResult = $this->importService->import($directory);

            foreach ($runResult->results as $result) {
                if ($result->success) {
                    $io->writeln(sprintf('<info>✓</info> %s -> %s', $result->filename, $result->issueKey));
                } else {
                    $io->writeln(sprintf('<error>✗</error> %s -> %s', $result->filename, $result->error));
                }
            }

            $io->newLine();
            $io->text(sprintf(
                'Processed: %d Created: %d Failed: %d',
                $runResult->processed,
                $runResult->created,
                $runResult->failed
            ));

            return $runResult->failed > 0 ? Command::FAILURE : Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }
    }
}
