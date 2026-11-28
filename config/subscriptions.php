<?php

return [
    'secret' => env('STRIPE_SECRET'), 'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    'plans' => [
        'starter' => ['name' => 'Starter', 'price' => 149, 'stripe_price' => env('STRIPE_STARTER_PRICE'), 'description' => 'For teams getting organized.', 'features' => ['Shared product marketplace', 'Orders and approval workflow', 'Team roles and permissions', 'Spend overview']],
        'growth' => ['name' => 'Growth', 'price' => 349, 'stripe_price' => env('STRIPE_GROWTH_PRICE'), 'description' => 'More clarity for growing businesses.', 'features' => ['Everything in Starter', 'Custom permission roles', 'Category spend breakdown', 'Monthly purchasing trends']],
    ],
];
