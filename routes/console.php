<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('warranties:check-expiring')
    ->dailyAt('08:00')
    ->withoutOverlapping()
    ->onOneServer();
