<?php

return [
    // Number of ATVs available in each time slot (one ATV per rider).
    'units_per_slot' => (int) env('ATV_UNITS_PER_SLOT', 10),

    // Daily departure times.
    'time_slots' => ['09:00', '10:30', '12:00', '14:00', '15:30', '17:00'],

    // How far ahead customers can book.
    'max_days_ahead' => 60,

    // Unpaid bookings stop holding ATVs after this many minutes.
    'hold_minutes' => 30,

    'currency' => 'RM',

    // Admin account created by the seeder (read via config so it works after config:cache).
    'admin' => [
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // Public read-only demo admin, so portfolio visitors can look around the admin panel.
    // Its login is shown on the staff login page and in the README; it can't change anything
    // and sees customer details masked. Set DEMO_ADMIN_ENABLED=false to remove it.
    'demo_admin' => [
        'enabled' => (bool) env('DEMO_ADMIN_ENABLED', true),
        'email' => env('DEMO_ADMIN_EMAIL', 'demo@atvbooking.test'),
        'password' => env('DEMO_ADMIN_PASSWORD', 'demo-viewer'),
    ],

    'payment_methods' => [
        'fpx' => 'FPX Online Banking',
        'card' => 'Credit / Debit Card',
        'ewallet' => 'E-Wallet (Touch \'n Go, GrabPay)',
    ],

    'park' => [
        'name' => env('APP_NAME', 'ATV Booking System'),
        'location' => 'Rinching, Semenyih, Selangor',
        'phone' => '+60 12-345 6789',
        'email' => 'hello@atvbooking.test',
    ],
];
