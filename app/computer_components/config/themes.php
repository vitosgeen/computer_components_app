<?php

/**
 * PHP Version 8.1
 *
 * Configuration file for theme settings in the application.
 *
 * This file returns an array containing the theme configurations for
 * different parts of the application, such as the frontend and admin panel.
 *
 * Keys:
 * - 'frontend': Specifies the theme used for the frontend of the application.
 *   The value is retrieved from the environment variable 'FRONTEND_THEME',
 *   with a default value of 'sport_events' if the variable is not set.
 *
 * - 'admin': Specifies the theme used for the admin panel of the application.
 *   The value is retrieved from the environment variable 'ADMIN_THEME',
 *   with a default value of 'admin_lte' if the variable is not set.
 *
 * Usage:
 * This configuration allows dynamic theme selection based on environment
 * variables, making it easy to switch themes without modifying the codebase.
 *
 * @category Configuration
 *
 * @author  Vitalii Koshin <vitalij.koshin@gmail.com>
 * @license MIT License
 *
 * @link https://github.com/vitosgeen
 */

return [
    'frontend' => env('FRONTEND_THEME', 'computer_components'),
    'admin' => env('ADMIN_THEME', 'default'),
];
