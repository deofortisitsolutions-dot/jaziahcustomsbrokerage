<?php

return [
    'initial_admin_password' => env('INITIAL_ADMIN_PASSWORD'),
    'currency' => 'PHP',
    'timezone' => 'Asia/Manila',
    'shipment_statuses' => ['ON PROCESS', 'PENDING', 'RELEASED', 'CLOSED'],
    'entry_statuses' => ['ON PROCESS', 'PENDING', 'HOLD', 'RELEASED', 'CLOSED'],
    'selectivity' => ['GREEN', 'YELLOW', 'ORANGE', 'RED'],
    'container_sizes' => ['20', '40', '40 FR', '45', 'LCL'],
    'entry_stages' => ['FILED', 'REGISTERED', 'X-RAY', 'SELECTED', 'ASSESSED', 'REQUIREMENTS', 'PAID', 'CARGO CONTROL', 'RELEASED', 'PULLED OUT', 'DELIVERED', 'CLOSED'],
    'entry_stage_transitions' => [
        'FILED' => ['REGISTERED'],
        'REGISTERED' => ['X-RAY', 'SELECTED'],
        'X-RAY' => ['SELECTED'],
        'SELECTED' => ['ASSESSED'],
        'ASSESSED' => ['REQUIREMENTS', 'PAID'],
        'REQUIREMENTS' => ['PAID'],
        'PAID' => ['CARGO CONTROL'],
        'CARGO CONTROL' => ['RELEASED'],
        'RELEASED' => ['PULLED OUT'],
        'PULLED OUT' => ['DELIVERED'],
        'DELIVERED' => ['CLOSED'],
        'CLOSED' => [],
    ],
    'shipping_line_aliases' => ['EVEGREEN' => 'EVERGREEN', 'EVERGREEN LOGISTICS' => 'EVERGREEN', 'EVER GREEN' => 'EVERGREEN'],
];
