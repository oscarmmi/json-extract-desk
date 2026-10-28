<?php

namespace App\Services\Llm;

use Illuminate\Support\Str;

class FakeLlmClient implements LlmClient
{
    public function extract(string $sourceText, string $schemaName): string
    {
        if (str_contains(Str::lower($sourceText), "don't have any more details")) {
            return json_encode([
                'product' => 'Harbor Desk checkout',
            ], JSON_THROW_ON_ERROR);
        }

        if ($schemaName === 'refund_request') {
            preg_match('/(?:I\s+am|I\x27m)\s+([A-Z][a-z]+(?:\s+[A-Z][a-z]+)?)/', $sourceText, $customer);
            preg_match('/order\s+#?([A-Z0-9-]+)/i', $sourceText, $order);
            preg_match('/(?:\$|USD\s*)(\d+(?:\.\d{1,2})?)/i', $sourceText, $amount);
            preg_match('/(?:because|reason:\s*)([^.!?\n]+)/i', $sourceText, $reason);

            return json_encode([
                'customer' => $customer[1] ?? 'Customer mentioned in source',
                'order_id' => $order[1] ?? 'Not provided',
                'amount' => isset($amount[1]) ? (float) $amount[1] : 0,
                'reason' => trim($reason[1] ?? 'Refund requested; no reason was provided.'),
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        }

        preg_match('/(?:critical|high|medium|low)/i', $sourceText, $severity);
        preg_match('/steps to reproduce:\s*(.+?)(?:\s+expected:|$)/i', $sourceText, $steps);
        preg_match('/expected:\s*(.+)$/i', $sourceText, $expected);

        return json_encode([
            'product' => str_contains(Str::lower($sourceText), 'mobile')
                ? 'Harbor Desk mobile app'
                : 'Harbor Desk checkout',
            'severity' => isset($severity[0]) ? Str::lower($severity[0]) : 'medium',
            'steps' => trim($steps[1] ?? 'Reproduce the behavior described in the source message.'),
            'expected' => trim($expected[1] ?? 'The reported workflow should complete successfully.'),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }
}
