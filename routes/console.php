<?php
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

// Envoi des e-mails en attente
Schedule::command('queue:work --stop-when-empty --tries=3 --backoff=60 --max-time=50')->everyMinute()->withoutOverlapping(5);

// L'audience est conservée 90 jours
Schedule::call(fn () => DB::table('visits')->where('last_seen', '<', now()->subDays(90))->delete())->dailyAt('04:00');
