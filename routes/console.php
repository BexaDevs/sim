<?php

use Illuminate\Support\Facades\Schedule;

// Finishes FTP deploys (see docs/DEPLOY.md). Module tasks are scheduled by each module's schedule() hook.
Schedule::command('simping:post-deploy')->everyMinute()->withoutOverlapping(15);
