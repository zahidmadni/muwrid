<?php

return [
    'permissions' => [
        'homepage' => ['manage' => 'Manage homepage content'],
        'inquiries' => ['manage' => 'Manage website inquiries'],
        'admin' => ['products' => 'Manage products'],
    ],
    'activity' => [
        'platform_role' => [
            'created' => 'Role created',
            'updated' => 'Role updated',
            'assigned' => 'Role assigned',
            'revoked' => 'Role revoked',
        ],
        'admin' => ['granted' => 'Protected administrator access granted'],
    ],
];
