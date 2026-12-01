<?php
/**
 * PetSmart configuration.
 *
 * Edit the values below to match your environment. This file is blocked from
 * web access by .htaccess (Apache) and router.php (PHP built-in server).
 */
return [
    'app' => [
        'name'     => 'PetSmart',
        // Leave empty to auto-detect (works for http://localhost/<any-folder>/).
        // Set explicitly if auto-detection fails, e.g. 'http://localhost/PetSmart'.
        'url'      => '',
        // Show detailed errors and dev-only helpers (e.g. password-reset links
        // shown on screen when mail is not configured). Turn OFF in production.
        'debug'    => true,
        'currency' => 'Tk',
        'timezone' => 'Asia/Dhaka',
        // Flat delivery charge and the order value above which delivery is free.
        'delivery_fee'       => 60,
        'free_delivery_over' => 1500,
    ],

    'db' => [
        // 'mysql' (XAMPP / WAMP / production) or 'sqlite' (zero-setup local dev).
        'driver'   => 'mysql',
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'database' => 'pet_smart',
        'username' => 'root',
        'password' => '',
        // Used only when driver = sqlite.
        'sqlite_path' => __DIR__ . '/storage/petsmart.sqlite',
    ],

    'mail' => [
        // 'mail' uses PHP's mail() function; 'log' writes messages to
        // storage/logs/mail.log (useful on XAMPP where mail() isn't set up).
        'driver' => 'log',
        'from'   => 'no-reply@petsmart.local',
    ],
];
