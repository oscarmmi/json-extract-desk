<?php

use App\Models\ExtractJob;
use App\Models\SourceSample;
use App\Services\Llm\FakeLlmClient;
use App\Services\Llm\LlmClient;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('extracts and stores a validated refund with its order id', function () {
    $response = $this->postJson('/extract', [
        'source_text' => "Hi, I'm Jordan Lee. Please refund $24.50 on order HD-1048 because the package arrived late.",
        'schema_name' => 'refund_request',
    ]);

    $response->assertOk()
        ->assertJsonPath('result.valid', true)
        ->assertJsonPath('result.payload.order_id', 'HD-1048');

    $job = ExtractJob::query()->with('result')->firstOrFail();
    expect($job->status)->toBe('completed')
        ->and($job->result->payload['order_id'])->toBe('HD-1048')
        ->and($job->result->valid)->toBeTrue()
        ->and($job->result->errors)->toBe([]);
});

it('stores a failed validation result when the model returns invalid json', function () {
    app()->instance(LlmClient::class, new class implements LlmClient
    {
        public function extract(string $sourceText, string $schemaName): string
        {
            return '{not valid json';
        }
    });

    $response = $this->postJson('/extract', [
        'source_text' => 'A customer asks for a refund on an order.',
        'schema_name' => 'refund_request',
    ]);

    $response->assertOk()
        ->assertJsonPath('result.valid', false)
        ->assertJsonPath('result.payload', null)
        ->assertJsonPath('result.errors.0', 'The model returned invalid JSON. Try again or review the source text.');

    expect(ExtractJob::query()->firstOrFail()->status)->toBe('needs_review');
});

it('marks a syntactically valid response with missing fields for review', function () {
    app()->instance(LlmClient::class, new class implements LlmClient
    {
        public function extract(string $sourceText, string $schemaName): string
        {
            return '{"customer":"Jordan Lee"}';
        }
    });

    $response = $this->postJson('/extract', [
        'source_text' => 'Please refund my order because it arrived late.',
        'schema_name' => 'refund_request',
    ]);

    $response->assertOk()
        ->assertJsonPath('result.valid', false)
        ->assertJsonPath('result.errors.0', 'Missing required field: order_id');
});

it('rejects values that do not match the selected field types', function () {
    app()->instance(LlmClient::class, new class implements LlmClient
    {
        public function extract(string $sourceText, string $schemaName): string
        {
            return '{"customer":"Jordan Lee","order_id":"HD-1001","amount":"24.50","reason":"Late delivery"}';
        }
    });

    $this->postJson('/extract', [
        'source_text' => 'Please refund my order because it arrived late.',
        'schema_name' => 'refund_request',
    ])->assertOk()
        ->assertJsonPath('result.valid', false)
        ->assertJsonPath('result.errors.0', 'Field amount must be a number.');
});

it('turns provider timeouts into a review result instead of a server error', function () {
    app()->instance(LlmClient::class, new class implements LlmClient
    {
        public function extract(string $sourceText, string $schemaName): string
        {
            throw new RuntimeException('Provider timeout');
        }
    });

    $this->postJson('/extract', [
        'source_text' => 'My order HD-7341 arrived damaged and I need a refund.',
        'schema_name' => 'refund_request',
    ])->assertOk()
        ->assertJsonPath('result.valid', false)
        ->assertJsonPath('result.errors.0', 'Extraction could not reach the language model. Please try again.');
});

it('extracts bug reports using the bug report schema', function () {
    $this->postJson('/extract', [
        'source_text' => 'The mobile checkout fails. Severity: high. Steps to reproduce: Open cart and tap checkout. Expected: Payment page opens.',
        'schema_name' => 'bug_report',
    ])->assertOk()
        ->assertJsonPath('result.valid', true)
        ->assertJsonPath('result.payload.severity', 'high')
        ->assertJsonPath('result.payload.steps', 'Open cart and tap checkout.')
        ->assertJsonPath('result.payload.expected', 'Payment page opens.');
});

it('uses the fake client when Gemini is not configured', function () {
    config(['services.gemini.key' => null]);
    app()->forgetInstance(LlmClient::class);

    expect(app(LlmClient::class))->toBeInstanceOf(FakeLlmClient::class);
});

it('allows a guest to extract and returns a usable response', function () {
    $this->postJson('/extract', [
        'source_text' => 'My order HD-7341 arrived damaged and I need a refund.',
        'schema_name' => 'refund_request',
    ])->assertOk()
        ->assertJsonStructure([
            'job' => ['id', 'schema_name', 'status', 'created_at'],
            'result' => ['payload', 'valid', 'errors'],
        ]);
});

it('seeds five Harbor Desk support samples', function () {
    $this->seed();

    expect(SourceSample::query()->count())->toBe(5)
        ->and(SourceSample::query()->where('category', 'Refund request')->count())->toBe(2)
        ->and(SourceSample::query()->where('category', 'Bug report')->count())->toBe(2);
});
