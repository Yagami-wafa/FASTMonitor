<?php

use Illuminate\Support\Facades\Schedule;

// H-1 reminders at 16:00, deadline-day check at 10:00, escalation after the 12:00/18:00 cutoffs.
Schedule::command('monitor:remind --stage=h1')->dailyAt('16:00');
Schedule::command('monitor:remind --stage=today')->dailyAt('10:00');
Schedule::command('monitor:remind --stage=overdue')->dailyAt('18:30');