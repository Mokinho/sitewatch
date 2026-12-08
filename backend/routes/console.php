<?php

use Illuminate\Support\Facades\Schedule;

// Queue checks for every site whose interval has passed.
Schedule::command('sites:check')->everyMinute()->withoutOverlapping();

// Drop check results older than the retention window (config/sitewatch.php).
Schedule::command('model:prune')->daily();
