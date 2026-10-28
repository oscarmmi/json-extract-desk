<?php

namespace Database\Seeders;

use App\Models\SourceSample;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $samples = [
            [
                'title' => 'Late delivery refund',
                'category' => 'Refund request',
                'schema_name' => 'refund_request',
                'source_text' => "Hi, I'm Jordan Lee. My order #HD-1048 arrived three days late, and I'd like a refund for $24.50 because the gift arrived after the event. Thanks!",
            ],
            [
                'title' => 'Duplicate charge',
                'category' => 'Refund request',
                'schema_name' => 'refund_request',
                'source_text' => "Hello, I'm Avery Chen. I was charged $68.00 twice for order HD-2217. Please refund the duplicate payment because I only placed one order.",
            ],
            [
                'title' => 'Checkout button freezes',
                'category' => 'Bug report',
                'schema_name' => 'bug_report',
                'source_text' => "The checkout button freezes on mobile and I can't finish my purchase. Severity: high. Steps to reproduce: Open the cart, tap Checkout, then wait. Expected: The payment page should open.",
            ],
            [
                'title' => 'Order history sorting',
                'category' => 'Bug report',
                'schema_name' => 'bug_report',
                'source_text' => 'I see an issue in order history. Severity: low. Steps to reproduce: Open Orders and sort by newest. Expected: The newest order should appear first.',
            ],
            [
                'title' => 'Not enough detail to triage',
                'category' => 'Needs review',
                'schema_name' => 'bug_report',
                'source_text' => "The checkout page is broken. I don't have any more details.",
            ],
        ];

        foreach ($samples as $sample) {
            SourceSample::query()->updateOrCreate(
                ['title' => $sample['title']],
                $sample,
            );
        }
    }
}
