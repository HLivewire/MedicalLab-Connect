<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('licenses:check-expiry')->dailyAt('06:00');
Schedule::command('vacancies:close-expired')->dailyAt('00:15');
