<?php

namespace App\Http\Controllers;

use App\Services\Extract\JsonExtractService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExtractController extends Controller
{
    public function __invoke(Request $request, JsonExtractService $extractor): JsonResponse
    {
        $validated = $request->validate([
            'source_text' => ['required', 'string', 'min:12', 'max:12000'],
            'schema_name' => ['required', 'string', 'in:refund_request,bug_report'],
        ]);

        $job = $extractor->extract($validated['source_text'], $validated['schema_name']);

        return response()->json([
            'job' => [
                'id' => $job->id,
                'schema_name' => $job->schema_name,
                'status' => $job->status,
                'created_at' => $job->created_at?->toIso8601String(),
            ],
            'result' => [
                'payload' => $job->result?->payload,
                'valid' => $job->result->valid,
                'errors' => $job->result->errors,
            ],
        ]);
    }
}
