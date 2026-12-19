<?php

return [
    // First super-admin, created by simping:post-deploy when none exists. Remove the password from .env after first login.
    'admin_email' => env('SIMPING_ADMIN_EMAIL'),
    'admin_password' => env('SIMPING_ADMIN_PASSWORD'),

    // Run `artisan optimize` (config/route/view caches) at the end of each deploy.
    'optimize_after_deploy' => env('SIMPING_OPTIMIZE', true),

    // Pull deploy (simping:pull-deploy): a fine-grained GitHub token with read access to Actions on this
    // repository only. Without a token, pull deploy is off.
    'deploy_repo' => env('SIMPING_DEPLOY_REPO', 'BexaDevs/sim'),
    'deploy_token' => env('SIMPING_DEPLOY_TOKEN'),
    'deploy_path' => env('SIMPING_DEPLOY_PATH'), // defaults to the app's own folder
];
