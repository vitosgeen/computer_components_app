<?php

return [
    // manufacturers whose compatibility lists are not complete yet; their boards are not offered in the builder
    'hidden_manufacturers' => ['ASROCK'],

    // builds on the home page: parts by the keys they are imported with, all from the board manufacturer's lists;
    // each has its photos in images/home/build-<name>-{light,dark}.webp
    'examples' => [
        'budget' => [
            'title' => 'Budget Gaming PC',
            'text' => 'Great for 1080p gaming under $700.',
            'cpu' => 'AMD|5600',
            'board' => 'https://www.asus.com/motherboards-components/motherboards/tuf-gaming/tuf-gaming-b550m-plus/',
            'memory' => 'CORSAIR|CMK16GX4M2B3200C16(VER4.24)|2X8GB',
            'storage' => 'WD|SN550-1TB-M.2 SSD',
        ],
        'streaming' => [
            'title' => 'Streaming & Gaming Rig',
            'text' => 'Balanced system around $1200.',
            'cpu' => 'AMD|9700X',
            'board' => 'https://www.asus.com/motherboards-components/motherboards/tuf-gaming/tuf-gaming-b850-plus-wifi/',
            'memory' => 'G.SKILL|F5-6000J3636F16GX2-FX5|2X16GB',
            'storage' => 'WD|SN7100 WDS200T4X0E 2TB',
        ],
        'creator' => [
            'title' => 'Creator Powerhouse',
            'text' => 'For editing, rendering and multitasking.',
            'cpu' => 'AMD|9950X',
            'board' => 'https://www.asus.com/motherboards-components/motherboards/proart/proart-x870e-creator-wifi/',
            'memory' => 'CORSAIR|CMH64GX5M2B6000Z28(VER 5.43.01)|2X32GB',
            'storage' => 'SAMSUNG|MZ-V9P2T0 2TB (990 PRO)',
        ],
    ],
];
