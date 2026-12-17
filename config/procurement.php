<?php

return [
    'timezone' => env('DEFAULT_TIMEZONE', env('PROCUREMENT_TIMEZONE', 'Asia/Riyadh')),
    'whatsapp' => [
        'enabled' => env('PROCUREMENT_WHATSAPP_ENABLED', false),
        'version' => env('WHATSAPP_GRAPH_VERSION'),
        'phone_id' => env('WHATSAPP_PHONE_ID'),
        'token' => env('WHATSAPP_TOKEN'),
        'new' => env('WHATSAPP_NEW_TEMPLATE'),
        'reminder' => env('WHATSAPP_REMINDER_TEMPLATE'),
        'language' => env('WHATSAPP_TEMPLATE_LANGUAGE', 'ar'),
        // Body parameters sent to both templates, in order ({{1}}, {{2}}, ...). Comma-separated, from:
        // order_number, procurement_number, products (first product, SKU and quantity, "+N more"),
        // total_quantity, ready_by (expected preparation date), link (vendor's order page, in the template language).
        // Customer name, phone and address are never available. The approved template must have the same number of parameters.
        'parameters' => env('WHATSAPP_TEMPLATE_PARAMETERS', 'procurement_number,products,total_quantity,ready_by,link'),
        'secret' => env('WHATSAPP_APP_SECRET'),
        'verify' => env('WHATSAPP_VERIFY_TOKEN'),
    ],
];
