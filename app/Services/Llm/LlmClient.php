<?php

namespace App\Services\Llm;

interface LlmClient
{
    /** Return the model's raw JSON response for the requested schema. */
    public function extract(string $sourceText, string $schemaName): string;
}
