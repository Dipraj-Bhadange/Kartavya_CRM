<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('kartavya:send-due-reminders')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('kartavya:check-memberships --days=7')->dailyAt('09:00')->withoutOverlapping();
