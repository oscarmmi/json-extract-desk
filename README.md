# JSON Extract Desk

JSON Extract Desk is a small support-operations demo that turns free-form customer tickets into typed, schema-validated JSON. Choose a refund or bug-report schema, paste a message (or load one of five fictional Harbor Desk examples), and inspect the saved extraction plus any validation feedback.

## How the AI path works

```mermaid
flowchart LR
    A[Ticket text] --> C[JsonExtractService]
    B[Selected schema] --> C
    C --> D{LlmClient}
    D -->|No API key| E[FakeLlmClient]
    D -->|GEMINI_API_KEY set| F[GeminiLlmClient]
    E --> G[Raw JSON]
    F --> G
    G --> H[Required-key and type validator]
    H --> I[(ExtractJob + ExtractResult)]
    I --> J[Vue JSON preview and validation feedback]
```

The model is isolated behind `App\Services\Llm\LlmClient`. The extractor owns parsing and schema checks, so a syntactically valid but incomplete response is still marked `needs_review`. Provider errors and malformed JSON are stored as failed validation results rather than bubbling up as an unhandled model exception. Gemini requests have a 12-second timeout.

## Schemas

| Schema           | Required fields                                                                |
| ---------------- | ------------------------------------------------------------------------------ |
| `refund_request` | `customer` (string), `order_id` (string), `amount` (number), `reason` (string) |
| `bug_report`     | `product` (string), `severity` (string), `steps` (string), `expected` (string) |

## Run locally without an API key

Requirements: PHP 8.3+, Composer, Node.js 22+, and npm.

```bash
composer setup
composer dev
```

Open the local URL printed by Laravel (normally `http://127.0.0.1:8000`). `composer setup` installs dependencies, creates `.env` and the application key, runs migrations, seeds the sample tickets, then installs and builds the Vue assets. With no `GEMINI_API_KEY`, Laravel binds `FakeLlmClient`; the demo works offline and deterministically. The final Harbor Desk sample intentionally lacks enough detail and demonstrates a schema-validation failure.

To use Gemini instead, add a key to `.env` and restart the app:

```dotenv
GEMINI_API_KEY=your-key
GEMINI_MODEL=gemini-2.5-flash
```

## Demo data and access

No account is required. `DatabaseSeeder` provides five fictional Harbor Desk messages: two refund requests, two bug reports, and one under-specified report for the review path. The samples contain no real customer or health information. Past extractions are saved to `extract_jobs` and `extract_results` and appear in Recent activity.

## Tests and checks

```bash
composer ci:check
```

The Pest feature tests exercise the actual extraction pipeline with a fake `LlmClient`: they assert a refund result is persisted with its `order_id`, invalid JSON is stored as invalid, missing required fields are reported, the no-key container binding selects `FakeLlmClient`, a guest can extract successfully, and the five seed records are present. The test fake avoids network calls and makes the AI behavior repeatable in CI.

## Stack

- Laravel 13, PHP 8.3-compatible Composer lock, SQLite
- Vue 3, Inertia, Tailwind CSS
- Pest 4 / PHPUnit 12
- Optional Gemini API integration; no Redis, queue worker, login, or external service is needed for the local demo
