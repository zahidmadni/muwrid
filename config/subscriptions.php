<?php

return [
    'secret' => env('STRIPE_SECRET'), 'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    // Plan prices are for one year and include VAT. They come from the pricing_plans table; the plans below serve Stripe only.
    'vat_percent' => 15,
    // Riyals a buyer can add to the company wallet in one payment.
    'recharge' => ['min' => 10, 'max' => 10000],
    'plans' => [
        'starter' => ['name' => 'Starter', 'price' => 149, 'stripe_price' => env('STRIPE_STARTER_PRICE'), 'description' => 'For teams getting organized.', 'features' => ['Shared product marketplace', 'Orders and approval workflow', 'Team roles and permissions', 'Spend overview']],
        'growth' => ['name' => 'Growth', 'price' => 349, 'stripe_price' => env('STRIPE_GROWTH_PRICE'), 'description' => 'More clarity for growing businesses.', 'features' => ['Everything in Starter', 'Custom permission roles', 'Category spend breakdown', 'Monthly purchasing trends']],
    ],
];
