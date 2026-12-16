<?php

return [
    // First super-admin, created by simping:post-deploy when none exists. Remove the password from .env after first login.
    'admin_email' => env('SIMPING_ADMIN_EMAIL'),
    'admin_password' => env('SIMPING_ADMIN_PASSWORD'),

    // Run `artisan optimize` (config/route/view caches) at the end of each deploy.
    'optimize_after_deploy' => env('SIMPING_OPTIMIZE', true),
];
