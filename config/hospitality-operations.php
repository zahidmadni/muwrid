<?php

return [
    'hotel' => [
        'image' => 'images/hospitality/hotel.webp',
        'icon' => 'building',
        'label' => 'Hotels & housekeeping',
        'title' => 'Restock across properties before the next check-in',
        'supplies' => ['Guest amenities', 'Tissue products', 'Cleaning supplies'],
        'prepare' => 'List the properties, pack sizes, and quantities each housekeeping team needs. Combine recurring orders where the specifications match.',
    ],
    'lounge' => [
        'image' => 'images/hospitality/lounge.webp',
        'icon' => 'bag',
        'label' => 'Lounges & food service',
        'title' => 'Plan for the next service rush',
        'supplies' => ['Coffee and tea supplies', 'Disposable cups', 'Takeaway packaging'],
        'prepare' => 'Note the service locations, cup and container sizes, and expected usage. Flag peak periods or separate delivery windows when you reach out.',
    ],
    'airline' => [
        'image' => 'images/hospitality/airline.webp',
        'icon' => 'box',
        'label' => 'Airline & ground operations',
        'title' => 'Coordinate everyday supplies for each station',
        'supplies' => ['Label rolls', 'Packing materials', 'Safety supplies'],
        'prepare' => 'Group items by airport or station. Include label dimensions, required safety specifications, and the delivery contact for each location.',
    ],
];
