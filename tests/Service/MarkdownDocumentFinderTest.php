<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\MarkdownDocumentFinder;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Filesystem\Filesystem;

class MarkdownDocumentFinderTest extends TestCase
{
    private string $tempDir;
    private Filesystem $filesystem;
    private MarkdownDocumentFinder $finder;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/jira_import_test_' . uniqid();
        $this->filesystem = new Filesystem();
        $this->filesystem->mkdir($this->tempDir);
        $this->finder = new MarkdownDocumentFinder();
    }

    protected function tearDown(): void
    {
        $this->filesystem->remove($this->tempDir);
    }

    /**
     * Verifies that the finder identifies top-level .md files and ignores others.
     *
     * This test creates a temporary directory with various files (markdown, text, nested)
     * and asserts that the finder only returns the markdown files located at the top level.
     */
    public function testFindsTopLevelMarkdownFiles(): void
    {
        $this->filesystem->touch($this->tempDir . '/file1.md');
        $this->filesystem->touch($this->tempDir . '/file2.md');
        $this->filesystem->touch($this->tempDir . '/not-markdown.txt');
        $this->filesystem->mkdir($this->tempDir . '/subdir');
        $this->filesystem->touch($this->tempDir . '/subdir/nested.md');

        $files = $this->finder->find($this->tempDir);

        $this->assertCount(2, $files);
        $this->assertStringEndsWith('file1.md', $files[0]);
        $this->assertStringEndsWith('file2.md', $files[1]);
    }

    /**
     * Verifies that a RuntimeException is thrown if no markdown files are found.
     *
     * This test ensures the application provides clear feedback when the target
     * directory contains no eligible files for import.
     */
    public function testThrowsExceptionIfNoMarkdownFilesFound(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No top-level Markdown files found');

        $this->finder->find($this->tempDir);
    }

    /**
     * Verifies that a RuntimeException is thrown if the specified directory does not exist.
     */
    public function testThrowsExceptionIfDirectoryDoesNotExist(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('does not exist');

        $this->finder->find($this->tempDir . '/non-existent');
    }
}
