<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('supervision:reminders')->dailyAt('08:00')->timezone('Asia/Kuala_Lumpur');
Schedule::command('supervision:weekly-summary')->weeklyOn(1, '08:05')->timezone('Asia/Kuala_Lumpur');
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping(10)->runInBackground();
