<?php

return [

    'default' => env('PAYMENTS_TYPE', 'cash-on-delivery'),

    'types' => [
        'cash-on-delivery' => [
            'driver' => 'offline',
            'authorized' => 'cash-on-delivery',
        ],
    ],

];
