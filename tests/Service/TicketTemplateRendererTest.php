<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\TicketTemplateRenderer;
use PHPUnit\Framework\TestCase;
use Twig\Environment;

class TicketTemplateRendererTest extends TestCase
{
    /**
     * Verifies that the renderer correctly processes a markdown file through the Twig template.
     *
     * This test mocks the Twig Environment to ensure it is called with the expected
     * template path and context (filename and content). It then asserts that the
     * renderer returns the string produced by Twig.
     */
    public function testRender(): void
    {
        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with('jira/ticket-template.md.twig', $this->callback(function ($context) {
                return $context['filename'] === 'test.md' && str_contains($context['content'], 'Hello Markdown');
            }))
            ->willReturn('Rendered Content');

        $renderer = new TicketTemplateRenderer($twig);

        $tempFile = sys_get_temp_dir() . '/test.md';
        file_put_contents($tempFile, 'Hello Markdown');

        $result = $renderer->render($tempFile);

        $this->assertEquals('Rendered Content', $result);

        unlink($tempFile);
    }
}
