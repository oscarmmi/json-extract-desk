<?php

return [
    'schemas' => [
        'refund_request' => [
            'label' => 'Refund request',
            'description' => 'Capture the customer, order, requested amount, and reason.',
            'fields' => [
                'customer' => 'string',
                'order_id' => 'string',
                'amount' => 'number',
                'reason' => 'string',
            ],
        ],
        'bug_report' => [
            'label' => 'Bug report',
            'description' => 'Turn a bug report into a concise, reproducible issue.',
            'fields' => [
                'product' => 'string',
                'severity' => 'string',
                'steps' => 'string',
                'expected' => 'string',
            ],
        ],
    ],
];
