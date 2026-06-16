---
sessionId: session-260616-142517-ifl5
---

# Requirements

### Overview & Goals
Implement the provided PRD as a focused Symfony Console Markdown-to-Jira importer without retry workflows, persistence, wrapper scripts, Makefiles, duplicate detection, or other excluded features.

The existing generated command `src/Command/CreateJiraTicketCommand.php` will become:

```bash
php bin/console app:create-jira-ticket <markdown-directory>
```

It will discover Markdown files, render each file through a shared Twig template, create one Jira Cloud REST API v3 issue per file, continue after per-document failures, and report a final success/failure summary.

### Scope
#### In Scope
- Replace the placeholder command in `src/Command/CreateJiraTicketCommand.php` with the required `markdown-directory` argument and progress output.
- Add the service pipeline requested in the PRD:
  - `MarkdownDocumentFinder`
  - `TicketTemplateRenderer`
  - `JiraTicketImportService`
  - `JiraIssuePayloadFactory`
  - `JiraClient`
- Add Jira value/error types:
  - `CreatedIssue`
  - `JiraApiException`
- Add the shared template at `config/jira/ticket-template.md.twig`.
- Read all Jira configuration from environment variables:
  - `JIRA_BASE_URL`
  - `JIRA_EMAIL`
  - `JIRA_API_TOKEN`
  - `JIRA_PROJECT_KEY`
  - `JIRA_DEFAULT_ISSUE_TYPE`, defaulting to `Task`.
- Add focused quality tooling and Composer scripts:
  - `composer test`
  - `composer phpstan`
  - `composer phpcs`
  - `composer phpcbf`
- Add PHPUnit tests for the command, services, Jira client, and payload generation using mocked HTTP responses.

#### Out of Scope
- Retry workflows.
- Duplicate detection.
- Metadata persistence.
- Jira updates/search.
- Batch recovery.
- Database storage.
- Web UI.
- Wrapper scripts.
- Makefiles.
- Structured logging frameworks.
- Custom Jira field management.
- Jira project administration.

### Functional Requirements
- The command accepts a required directory path argument.
- The command validates the directory exists and is readable.
- The importer discovers only `.md` files directly inside the provided directory and ignores subdirectories entirely.
- The importer does not perform recursive directory scanning.
- The command fails with a meaningful error if no top-level Markdown files are found.
- Each Markdown file is read, rendered through `config/jira/ticket-template.md.twig`, converted into a Jira issue payload, and sent to Jira Cloud REST API v3.
- Individual document failures, including invalid Markdown content or Jira validation errors for a single document, do not stop the batch.
- Authentication failures from Jira credentials are surfaced as meaningful errors in command output.
- Per-file output follows the requested style:

```text
✓ ticket-a.md -> PROJ-123
✗ ticket-b.md -> Validation error
```

- The final summary follows the requested style:

```text
Processed: 10 Created: 8 Failed: 2
```

- The command returns `Command::FAILURE` if any document fails, and `Command::SUCCESS` only when all discovered documents are created successfully.

### Acceptance Criteria
- AC1: Given a directory containing three valid Markdown files, when the command is executed, then three Jira issues are created and the summary reports `Processed: 3 Created: 3 Failed: 0`.
- AC2: Given a directory containing one invalid Markdown file plus other valid files, when the command is executed, then the invalid file is reported as failed and remaining files continue processing.
- AC3: Given a directory containing no top-level Markdown files, when the command is executed, then the command exits with failure and displays a meaningful no-Markdown-files error.
- AC4: Given invalid Jira credentials, when the command is executed, then the command exits with failure and displays a meaningful authentication error from the Jira client.
- AC5: Given Markdown files only inside nested subdirectories, when the command is executed against the parent directory, then those nested files are ignored and the command behaves as though no Markdown files were found.

# Technical Design

### Current Implementation
- The project is a minimal Symfony `8.1` app running on PHP `>=8.4`.
- `composer.json` currently contains Symfony Console, Dotenv, FrameworkBundle, Runtime, YAML, and MakerBundle, but no PHPUnit, PHPStan, PHPCS, Twig, or Symfony HttpClient dependencies.
- `config/services.yaml` already enables Symfony autowiring/autoconfiguration for all `App\` classes under `src/`.
- `src/Command/CreateJiraTicketCommand.php` currently contains MakerBundle placeholder behavior:
  - command name is already `app:create-jira-ticket`;
  - argument is placeholder `arg1`;
  - option is placeholder `option1`;
  - no Jira or Markdown import logic exists.
- There are no existing production services under `src/Service` or `src/Jira` and no existing `tests/` directory, although `composer.json` already has `App\Tests\` autoload-dev configured.
- Existing `.junie/plans/*` files contain broader earlier plans with retry, persistence, duplicate avoidance, wrappers, Makefile, and docs; this implementation will intentionally ignore those over-engineered parts and follow the PRD supplied in this task.

### Key Decisions
- Keep `CreateJiraTicketCommand` thin: it will handle Symfony Console input/output and delegate workflow orchestration to `JiraTicketImportService`.
- Use Symfony HttpClient for Jira REST API calls because it fits the Symfony app and supports mock responses in tests.
- Use Twig for the repository-owned ticket template at `config/jira/ticket-template.md.twig`.
- Do not implement custom Markdown parsing or Markdown-to-Jira formatting rules.
- Treat the rendered Twig template output as plain text and wrap it in the minimum valid Jira Cloud REST v3 Atlassian Document Format (`ADF`) document required by the API.
- Derive the Jira issue summary from the Markdown filename or first heading using simple text extraction only; do not parse Markdown structure beyond that summary fallback.
- Return typed DTOs from `JiraTicketImportService` so the command can format output without containing business logic, while keeping tests and static analysis precise.

### Proposed Components
- `src/Command/CreateJiraTicketCommand.php`
  - Defines required argument `markdown-directory`.
  - Calls `JiraTicketImportService`.
  - Prints per-document success/failure lines and final summary.
  - Returns non-zero when validation or any per-document failure occurs.

- `src/Service/MarkdownDocumentFinder.php`
  - Validates the input directory exists and is readable.
  - Finds readable `.md` files only at the first level of the provided directory.
  - Does not recurse into nested directories.
  - Returns a deterministic list of document paths.
  - Throws meaningful domain exceptions for invalid directories or no Markdown files.

- `src/Service/TicketTemplateRenderer.php`
  - Loads `config/jira/ticket-template.md.twig` through Twig.
  - Injects original Markdown content and file metadata into the template.
  - Fails an individual document with a clear message when content cannot be read or rendered.

- `src/Service/JiraTicketImportService.php`
  - Orchestrates discovery, reading files, template rendering, payload creation, Jira submission, error capture, and summary aggregation.
  - Continues processing after per-file failures.
  - Returns `ImportRunResult` containing a typed collection of `ImportResult` DTOs plus processed/created/failed totals.

- `src/Jira/JiraIssuePayloadFactory.php`
  - Builds Jira Cloud REST API v3 `POST /rest/api/3/issue` JSON payloads from rendered ticket content and configuration.
  - Converts the rendered template content as plain text into the minimum valid ADF `description` document, without custom Markdown parsing.
  - Uses env-derived project key and default issue type.

- `src/Jira/JiraClient.php`
  - Sends authenticated requests to `JIRA_BASE_URL/rest/api/3/issue`.
  - Uses Basic auth with `JIRA_EMAIL` and `JIRA_API_TOKEN`.
  - Parses successful responses into `CreatedIssue`.
  - Converts validation, authentication, authorization, and transport failures into `JiraApiException`.
  - Maps HTTP `401` and `403` responses to meaningful authentication/authorization messages for AC4.

- `src/Jira/CreatedIssue.php`
  - Immutable value object for Jira `id`, `key`, and `self` values returned by Jira.

- `src/Jira/JiraApiException.php`
  - Exception carrying meaningful Jira/API/transport error messages for command output and tests.

- `src/Service/ImportResult.php`
  - Immutable DTO for one Markdown document outcome: `filename`, `success`, `issueKey`, and `error`.
  - Avoids untyped arrays so PHPUnit assertions and PHPStan can reason about result shape.

- `src/Service/ImportRunResult.php`
  - Immutable DTO for the whole command run: per-file `ImportResult` entries and aggregate counts.

### File Structure
```text
src/Command/CreateJiraTicketCommand.php
src/Service/MarkdownDocumentFinder.php
src/Service/TicketTemplateRenderer.php
src/Service/JiraTicketImportService.php
src/Service/ImportResult.php
src/Service/ImportRunResult.php
src/Jira/JiraClient.php
src/Jira/JiraIssuePayloadFactory.php
src/Jira/JiraAdfFactory.php
src/Jira/JiraApiException.php
src/Jira/CreatedIssue.php
config/jira/ticket-template.md.twig
phpunit.xml.dist
phpstan.neon
phpcs.xml.dist
tests/Command/CreateJiraTicketCommandTest.php
tests/Service/MarkdownDocumentFinderTest.php
tests/Service/TicketTemplateRendererTest.php
tests/Service/JiraTicketImportServiceTest.php
tests/Jira/JiraIssuePayloadFactoryTest.php
tests/Jira/JiraClientTest.php
```

### Architecture Diagram
```mermaid
graph TD
    Command[CreateJiraTicketCommand] --> ImportService[JiraTicketImportService]
    ImportService --> Finder[MarkdownDocumentFinder]
    ImportService --> Renderer[TicketTemplateRenderer]
    ImportService --> PayloadFactory[JiraIssuePayloadFactory]
    ImportService --> Client[JiraClient]
    Renderer --> Template[config/jira/ticket-template.md.twig]
    Client --> Jira[Jira REST API v3]
```

### Data Contracts
The Jira description payload will use the minimum valid Jira Cloud REST v3 ADF shape and place the full rendered template output into a plain text node:

```php
final readonly class JiraAdfFactory
{
    /** @return array{type: string, version: int, content: list<array<string, mixed>>} */
    public function createFromPlainText(string $text): array;
}
```

Example output shape:

```json
{
  "type": "doc",
  "version": 1,
  "content": [
    {
      "type": "paragraph",
      "content": [
        { "type": "text", "text": "rendered template content" }
      ]
    }
  ]
}
```

Importer result DTOs will remain typed:

```php
final readonly class ImportResult
{
    public function __construct(
        public string $filename,
        public bool $success,
        public ?string $issueKey,
        public ?string $error,
    ) {}
}

final readonly class ImportRunResult
{
    /** @param list<ImportResult> $results */
    public function __construct(
        public array $results,
        public int $processed,
        public int $created,
        public int $failed,
    ) {}
}
```

### Configuration
- Add safe placeholders to `.env` if appropriate, without hardcoding real credentials.
- Bind env-derived scalar constructor arguments through `config/services.yaml` where Symfony autowiring cannot infer them.
- Default `JIRA_DEFAULT_ISSUE_TYPE` to `Task` using Symfony env/default parameter handling or constructor fallback.

# Testing

### Validation Approach
Add a focused automated test suite that validates the workflow without requiring a real Jira instance. Jira HTTP behavior will be tested with Symfony mock HTTP responses or test doubles for `HttpClientInterface`.

### Key Scenarios
- AC1: Command/import service processes three valid `.md` files, sends three Jira create requests, prints three success lines, and reports `Processed: 3 Created: 3 Failed: 0`.
- AC2: Import service continues after one invalid document/read/render/API validation failure, records that file as failed, and still creates Jira issues for the remaining valid files.
- AC3: Command returns failure when no top-level `.md` files are found and displays a meaningful no-Markdown-files error.
- AC4: Jira client surfaces invalid credentials (`401`/`403`) as a meaningful authentication or authorization exception, and the command displays that message.
- AC5: Markdown discovery ignores `.md` files in nested subdirectories and does not recurse.
- Command rejects a missing, non-existent, or unreadable directory.
- Markdown discovery returns only top-level `.md` files and ignores non-Markdown files and directories.
- Template renderer injects original Markdown content into the shared Twig template.
- Payload factory produces the expected Jira REST API v3 payload using project key and issue type from configuration.
- Jira client parses successful Jira responses into `CreatedIssue`.
- Jira client surfaces validation failures and transport failures as meaningful exceptions.
- Command prints per-file progress and final summary, and returns non-zero if any document fails.

### Tooling Validation
- `composer test` runs PHPUnit.
- `composer phpstan` runs PHPStan.
- `composer phpcs` runs PHPCS.
- `composer phpcbf` runs PHPCBF.

# Delivery Steps

###   Step 1: Implement the thin console command and importer service flow
`app:create-jira-ticket <markdown-directory>` delegates import work and reports progress/summary correctly.

- Replace placeholder argument/option handling in `src/Command/CreateJiraTicketCommand.php` with the required `markdown-directory` argument.
- Add `src/Service/JiraTicketImportService.php` as the workflow coordinator.
- Define immutable DTOs for per-file success/failure and aggregate summary counts; arrays will not be used as result shapes.
- Ensure `ImportRunResult` supports AC1 success totals and AC2 partial-failure totals.
- Keep business logic out of the command; use the command only for input validation delegation, output formatting, and exit-code selection.

###   Step 2: Add Markdown discovery and template rendering
Markdown files are discovered, validated, read, and rendered through the shared Jira template.

- Add `src/Service/MarkdownDocumentFinder.php` to validate the directory and return deterministic top-level `.md` files only.
- Ensure `MarkdownDocumentFinder` uses non-recursive directory iteration so nested Markdown files are ignored.
- Add `src/Service/TicketTemplateRenderer.php` to render Markdown content through Twig.
- Add `config/jira/ticket-template.md.twig` with the standard Jira ticket structure and injected original Markdown content.
- Ensure unreadable or invalid individual Markdown documents are represented as per-file failures without stopping the batch.
- Wire these services into `JiraTicketImportService` through Symfony dependency injection.

###   Step 3: Add Jira payload generation and API client
Rendered ticket content is converted into Jira REST API v3 payloads and submitted with env-based configuration.

- Add `src/Jira/JiraIssuePayloadFactory.php` to build the `fields.project`, `fields.issuetype`, `fields.summary`, and `fields.description` payload.
- Add `src/Jira/JiraAdfFactory.php` to wrap rendered template text in the minimum valid ADF document, without custom Markdown parsing.
- Add `src/Jira/JiraClient.php` using Symfony HttpClient and Basic auth from `JIRA_EMAIL` / `JIRA_API_TOKEN`.
- Add `src/Jira/CreatedIssue.php` for successful Jira responses.
- Add `src/Jira/JiraApiException.php` for validation, authentication, authorization, API, and transport failures.
- Map invalid credential responses to concise authentication/authorization messages for command output.
- Configure required env-derived service arguments in `config/services.yaml` and safe placeholders/defaults in environment configuration where needed.

###   Step 4: Add quality tooling and automated tests
The project has the requested Composer scripts and a test suite covering the importer without a real Jira instance.

- Add PHPUnit, PHPStan, PHPCS, Symfony HttpClient, and Twig dependencies as needed in `composer.json`.
- Add Composer scripts `test`, `phpstan`, `phpcs`, and `phpcbf`.
- Add `phpunit.xml.dist`, `phpstan.neon`, and `phpcs.xml.dist`.
- Add tests under `tests/Command`, `tests/Service`, and `tests/Jira` for command validation, non-recursive discovery, rendering, orchestration, typed result DTOs, plain-text ADF generation, payload generation, successful creation, validation failures, authentication failures, and transport failures.
- Cover the explicit AC1–AC5 scenarios with mocked Jira responses and temporary Markdown directories.
- Ensure HTTP-facing tests use mocked responses or test doubles rather than a real Jira instance.