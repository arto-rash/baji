<?php

// Plans, delivery prices and all site text live in the database and are edited in /admin.
return [
    'demo_password' => env('DEMO_PASSWORD', 'password'),


    // One-click demo logins. Off unless DEMO_LOGINS=true, and only ever for these seeded accounts.
    'demo_logins' => env('DEMO_LOGINS', false),
    'demo_members' => ['aysu' => 'free', 'nermin' => 'plus', 'leman' => 'pro'],
];
