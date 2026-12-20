<?php

use Illuminate\Support\Facades\Schedule;

// Deploys (see docs/DEPLOY.md): pull-deploy installs a new GitHub build and writes deploy/pending;
// post-deploy then migrates and rebuilds caches. Module tasks are scheduled by each module's schedule() hook.
Schedule::command('simping:pull-deploy')->everyMinute()->withoutOverlapping(30);
Schedule::command('simping:pull-apk')->everyMinute()->withoutOverlapping(10);
Schedule::command('simping:post-deploy')->everyMinute()->withoutOverlapping(15);
Schedule::command('simping:backup')->dailyAt('03:30')->withoutOverlapping(60);
