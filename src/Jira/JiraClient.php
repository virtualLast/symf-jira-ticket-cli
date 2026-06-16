<?php

declare(strict_types=1);

namespace App\Jira;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;

class JiraClient
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $baseUrl,
        private readonly string $email,
        private readonly string $apiToken,
    ) {
    }

    public function createIssue(array $payload): CreatedIssue
    {
        try {
            $response = $this->httpClient->request('POST', sprintf('%s/rest/api/3/issue', rtrim($this->baseUrl, '/')), [
                'auth_basic' => [$this->email, $this->apiToken],
                'json' => $payload,
            ]);

            $statusCode = $response->getStatusCode();
            if ($statusCode === 401) {
                throw new JiraApiException('Jira authentication failed. Please check JIRA_EMAIL and JIRA_API_TOKEN.');
            }
            if ($statusCode === 403) {
                throw new JiraApiException('Jira authorization failed. Please check permissions for the project.');
            }

            $data = $response->toArray();

            return new CreatedIssue(
                (string) $data['id'],
                (string) $data['key'],
                (string) $data['self']
            );
        } catch (ExceptionInterface $e) {
            throw new JiraApiException(sprintf('Jira API error: %s', $e->getMessage()), 0, $e);
        } catch (\Exception $e) {
            throw new JiraApiException(sprintf('An unexpected error occurred: %s', $e->getMessage()), 0, $e);
        }
    }
}
