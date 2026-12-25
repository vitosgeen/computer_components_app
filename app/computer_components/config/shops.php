<?php

return [
    // Shops whose prices are shown, see app:import-prices. "categories": kind of part => category of the shop.
    // Listings are asked for one part at a time, see EbayOffers
    'ebay' => [
        'name' => 'eBay',
        'url' => 'https://api.ebay.com',
        'client_id' => env('EBAY_CLIENT_ID'),
        'client_secret' => env('EBAY_CLIENT_SECRET'),
        'campaign' => env('EBAY_CAMPAIGN_ID'), // of the eBay Partner Network, for the commission
        'keep_hours' => 5, // their terms: a listing may not be older than 6 hours
        'requests_a_day' => 4500, // of the 5000 they allow
        'requests_in_lists' => 3000, // the prices in the lists stop here, the rest is for the pages of parts
    ],
    'bestbuy' => [
        'name' => 'Best Buy',
        'url' => 'https://api.bestbuy.com/v1',
        'key' => env('BESTBUY_API_KEY'),
        // their terms: nothing is kept longer than 72 hours, https://developer.bestbuy.com/legal
        'keep_hours' => 72,
        'categories' => [
            'cpu' => 'abcat0507010',
            'board' => 'abcat0507008',
            'gpu' => 'abcat0507002',
        ],
    ],
];
