<?php

namespace App\Services\Extract;

use App\Models\ExtractJob;
use App\Services\Llm\LlmClient;
use Illuminate\Support\Facades\Log;
use JsonException;
use Throwable;

class JsonExtractService
{
    public function __construct(private readonly LlmClient $llm) {}

    public function extract(string $sourceText, string $schemaName): ExtractJob
    {
        $job = ExtractJob::query()->create([
            'source_text' => $sourceText,
            'schema_name' => $schemaName,
            'status' => 'processing',
        ]);

        $payload = null;
        $errors = [];

        try {
            $raw = $this->llm->extract($sourceText, $schemaName);
            $payload = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

            if (! is_array($payload) || array_is_list($payload)) {
                $payload = null;
                $errors[] = 'The response must be a JSON object.';
            } else {
                $errors = $this->validatePayload($payload, $schemaName);
            }
        } catch (JsonException) {
            $errors[] = 'The model returned invalid JSON. Try again or review the source text.';
        } catch (Throwable $exception) {
            Log::warning('JSON extraction provider failed.', [
                'job_id' => $job->id,
                'exception' => $exception::class,
            ]);
            $errors[] = 'Extraction could not reach the language model. Please try again.';
        }

        $valid = $errors === [];
        $job->result()->create([
            'payload' => $payload,
            'valid' => $valid,
            'errors' => $errors,
        ]);
        $job->update(['status' => $valid ? 'completed' : 'needs_review']);

        return $job->load('result');
    }

    /** @param array<string, mixed> $payload
     * @return list<string>
     */
    private function validatePayload(array $payload, string $schemaName): array
    {
        $fields = config("extract.schemas.{$schemaName}.fields", []);
        $errors = [];

        foreach ($fields as $field => $type) {
            if (! array_key_exists($field, $payload)) {
                $errors[] = "Missing required field: {$field}";

                continue;
            }

            $value = $payload[$field];
            $matchesType = match ($type) {
                'string' => is_string($value),
                'number' => is_int($value) || is_float($value),
                default => false,
            };

            if (! $matchesType) {
                $errors[] = "Field {$field} must be a {$type}.";
            }
        }

        return $errors;
    }
}
