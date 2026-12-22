<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

Schedule::command('subscriptions:sync')->dailyAt('00:10');
Schedule::command('lms:daily-notifications')->dailyAt('09:00');
Schedule::command('enrollments:expire')->hourly();
