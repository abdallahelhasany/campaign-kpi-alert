<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('kpi:evaluate')->dailyAt('07:00')->withoutOverlapping()->onOneServer();
