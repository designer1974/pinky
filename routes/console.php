<?php
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

// L'audience est conservée 90 jours
Schedule::call(fn () => DB::table('visits')->where('last_seen', '<', now()->subDays(90))->delete())->dailyAt('04:00');
