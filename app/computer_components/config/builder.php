<?php

return [
    // manufacturers whose compatibility lists are not complete yet; their boards are not offered in the builder
    'hidden_manufacturers' => ['ASROCK'],

    // builds on the home page: parts by the keys they are imported with;
    // the processor, memory and drive are on the board manufacturer's lists, and the other parts fit;
    // each has its photos in images/home/build-<name>-{light,dark}.webp
    'examples' => [
        'gaming' => [
            'title' => 'Everyday Gaming PC',
            'text' => 'Six cores and a GeForce RTX 5060 for games in Full HD.',
            'cpu' => 'AMD|5600',
            'board' => 'https://www.asus.com/motherboards-components/motherboards/tuf-gaming/tuf-gaming-b550m-plus/',
            'memory' => 'CORSAIR|CMK16GX4M2B3200C16(VER4.24)|2X8GB',
            'storage' => 'WD|SN550-1TB-M.2 SSD',
            'cooler' => 'https://www.msi.com/Air-Cooling/PRO-COREFROZR-AR15',
            'gpu' => 'https://www.asus.com/motherboards-components/graphics-cards/dual/dual-rtx5060-8g-evo/',
            'psu' => 'https://www.asus.com/motherboards-components/power-supply-units/tuf-gaming/tuf-gaming-650b-evo/',
            'case' => 'https://www.msi.com/PC-Case/MAG-FORGE-321R-AIRFLOW',
        ],
        'streaming' => [
            'title' => 'Streaming & Gaming Rig',
            'text' => 'Ryzen 7 and a GeForce RTX 5070 Ti to play and stream at once.',
            'cpu' => 'AMD|9700X',
            'board' => 'https://www.asus.com/motherboards-components/motherboards/tuf-gaming/tuf-gaming-b850-plus-wifi/',
            'memory' => 'G.SKILL|F5-6000J3636F16GX2-FX5|2X16GB',
            'storage' => 'WD|SN7100 WDS200T4X0E 2TB',
            'cooler' => 'https://www.asus.com/motherboards-components/cooling/tuf-gaming/tuf-gaming-lc-iii-360-argb/',
            'gpu' => 'https://www.asus.com/motherboards-components/graphics-cards/prime/prime-rtx5070ti-o16g/',
            'psu' => 'https://www.msi.com/Power-Supply/MAG-A850GL-PCIE5-II',
            'case' => 'https://www.asus.com/motherboards-components/cases/tuf-gaming/tuf-gaming-gt502-horizon/',
        ],
        'creator' => [
            'title' => 'Creator Powerhouse',
            'text' => '16 cores, 64 GB of memory and a GeForce RTX 5080 for editing and rendering.',
            'cpu' => 'AMD|9950X',
            'board' => 'https://www.asus.com/motherboards-components/motherboards/proart/proart-x870e-creator-wifi/',
            'memory' => 'CORSAIR|CMH64GX5M2B6000Z28(VER 5.43.01)|2X32GB',
            'storage' => 'SAMSUNG|MZ-V9P2T0 2TB (990 PRO)',
            'cooler' => 'https://www.asus.com/motherboards-components/cooling/proart/proart-lc-420/',
            'gpu' => 'https://www.asus.com/motherboards-components/graphics-cards/proart/proart-rtx5080-16g/',
            'psu' => 'https://www.asus.com/motherboards-components/power-supply-units/tuf-gaming/tuf-gaming-1000g-evo/',
            'case' => 'https://www.asus.com/motherboards-components/cases/proart/proart-pa602/',
        ],
    ],
];
