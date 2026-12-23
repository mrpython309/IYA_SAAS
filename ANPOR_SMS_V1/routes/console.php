<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('signage:prune-heartbeats')->daily();

Schedule::command('signage:archive-closed-days')->dailyAt('00:10');
