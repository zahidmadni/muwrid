<?php

return [
    'button' => 'Edit order',
    'title' => 'Edit order :number',
    'intro' => 'You can change this order until it is shipped. Every change is saved in the activity log.',
    'submit' => 'Save changes',
    'submitting' => 'Saving…',
    'fix_errors' => 'Fix the highlighted fields to save the order.',
    'saved' => 'Order :number updated.',
    'unchanged' => 'Nothing was changed on order :number.',
    'discount' => 'Discount −:amount',
    'items_locked_hint' => 'Picking or vendor handover has started, so products and quantities are fixed. Prices and all other details can still be changed.',
    'items_locked' => 'Products and quantities can no longer be changed because picking or vendor handover has started.',
    'closed' => 'This order can no longer be edited because it has shipped or is closed.',
    'outdated' => 'This order was changed since you opened it. Refresh the page and try again.',
    'total_limit' => 'The order exceeds the supported total.',
    'log' => [
        'title' => 'Order edited',
        'money' => 'SAR :amount',
        'added' => 'Added :name × :count',
        'removed' => 'Removed :name × :count',
        'quantity' => ':name quantity: :from → :to',
        'price' => ':name price: :from → :to',
        'field' => ':field: :from → :to',
        'fields' => [
            'reference' => 'Reference', 'warehouse_id' => 'Warehouse', 'receiver_name' => 'Receiver name', 'receiver_mobile' => 'Receiver mobile',
            'delivery_address' => 'Delivery address', 'required_delivery_date' => 'Expected delivery', 'payment_type' => 'Payment type',
            'payment_method' => 'Payment method', 'payment_within_days' => 'Payment within (days)', 'delivery_charges' => 'Delivery charges',
            'cod_amount' => 'COD amount', 'notes' => 'Notes', 'total' => 'Order total',
        ],
    ],
];
