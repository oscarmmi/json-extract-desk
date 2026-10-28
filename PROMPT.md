Build JSON Extract Desk in THIS folder: C:\xampp\htdocs\json-extract-desk

A recruiter-ready unstructured-to-JSON extractor: paste a support email or ticket, get validated JSON fields.

Laravel 13 + Vue 3 starter kit is already here if present. Reuse it. Do not create a second app inside NewPortfolio.

## Must satisfy

- Models: `ExtractJob` (source_text, schema_name, status), `ExtractResult` (extract_job_id, payload json, valid bool, errors json).
- `App\Services\Extract\JsonExtractService` calls `App\Services\Llm\LlmClient` then validates against a schema (required keys, types). Timeout 12s. Never 500.
- Schemas: `refund_request` (customer, order_id, amount, reason) and `bug_report` (product, severity, steps, expected).
- `FakeLlmClient` in tests and when no `GEMINI_API_KEY`. Fake returns valid JSON matching the chosen schema. Optional Gemini when key is set.
- Seed 5 Harbor Desk source texts (two refunds, two bugs, one that fails validation).
- UI: paste/source list, schema select, Extract, JSON preview, validation errors.
- Pest: refund extract stores valid payload with order_id; invalid JSON marks valid=false; FakeLlm bound; guest POST 200.
- README mermaid: Text + schema → LLM JSON → validator → result. How to run without API key.

## GitHub

- git config user.name "Oscar Munoz" / user.email "oscarxxi@gmail.com"
- Commit: feat: add json extract desk
- Public https://github.com/oscarmmi/json-extract-desk
- gh repo edit --description "Extract validated JSON from unstructured tickets with schema checks (Laravel + Vue)." --add-topic laravel --add-topic vue --add-topic ai --add-topic nlp --add-topic php
- Stop. Print the URL.

No Impeccable. No Redis. No real customer data.
