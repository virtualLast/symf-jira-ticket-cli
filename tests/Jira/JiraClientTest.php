<?php

declare(strict_types=1);

namespace App\Tests\Jira;

use App\Jira\JiraApiException;
use App\Jira\JiraClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class JiraClientTest extends TestCase
{
    /**
     * Verifies that a Jira issue is successfully created when the API returns a 201 response.
     *
     * This test uses MockHttpClient to simulate a successful Jira API response.
     * It asserts that the JiraClient correctly parses the JSON response and
     * returns a CreatedIssue object with the expected ID and Key.
     */
    public function testCreateIssueSuccess(): void
    {
        $mockResponse = new MockResponse(json_encode([
            'id' => '10001',
            'key' => 'PROJ-123',
            'self' => 'https://example.atlassian.net/rest/api/3/issue/10001'
        ]), ['http_code' => 201]);

        $httpClient = new MockHttpClient($mockResponse);
        $client = new JiraClient($httpClient, 'https://example.atlassian.net', 'email@example.com', 'token');

        $issue = $client->createIssue(['fields' => []]);

        $this->assertEquals('10001', $issue->id);
        $this->assertEquals('PROJ-123', $issue->key);
    }

    /**
     * Verifies that the JiraClient throws a JiraApiException on authentication failure.
     *
     * This test simulates a 401 Unauthorized response from the Jira API.
     * It asserts that the client throws the appropriate exception with a
     * message indicating authentication failure.
     */
    public function testCreateIssueAuthFailure(): void
    {
        $mockResponse = new MockResponse('', ['http_code' => 401]);
        $httpClient = new MockHttpClient($mockResponse);
        $client = new JiraClient($httpClient, 'https://example.atlassian.net', 'email@example.com', 'token');

        $this->expectException(JiraApiException::class);
        $this->expectExceptionMessageIsOrContains('authentication failed');

        $client->createIssue(['fields' => []]);
    }
}
