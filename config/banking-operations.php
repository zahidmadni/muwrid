<?php

return [
    'branches' => [
        'image' => 'images/banking/branches.webp',
        'icon' => 'building',
        'label' => 'Branch supplies',
        'title' => 'Make branch restocking repeatable',
        'description' => 'Group everyday supplies by location. Keep printer models, pack sizes, and delivery details with each request.',
        'supplies' => ['Copy paper', 'Document envelopes', 'Printer toner', 'Tissue boxes'],
        'steps' => ['Group items by branch', 'Confirm sizes and quantities', 'Add delivery details'],
    ],
    'approvals' => [
        'image' => 'images/banking/approvals.webp',
        'icon' => 'shield',
        'label' => 'Purchase approvals',
        'title' => 'Give approvers the details they need',
        'description' => 'Route a purchase request to the team member who can review it. Include the branch and the reason for the purchase so they can make a decision.',
        'supplies' => ['Receipt rolls', 'Mailing labels', 'Archive boxes'],
        'steps' => ['Buyer prepares the cart', 'Approver reviews the request', 'Team tracks the decision'],
    ],
    'contracts' => [
        'image' => 'images/banking/contracts.webp',
        'icon' => 'file',
        'label' => 'Supply contracts',
        'title' => 'Keep recurring orders aligned with your agreements',
        'description' => 'Before submitting a recurring order, check the supplier, agreed items, and delivery terms. Keep the agreement reference with the request so the reviewer can check it.',
        'supplies' => ['Hand soap', 'Paper towels', 'Cleaning supplies'],
        'steps' => ['Check agreed products', 'Confirm pricing and delivery terms', 'Reference the agreement in the request'],
    ],
];
