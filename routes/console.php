<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Console\Commands\OrderExpireNotificationCommand;
use App\Console\Commands\DeleteExpiredDraftOrdersCommand;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Schedule::command(DeleteExpiredDraftOrdersCommand::class)->everySecond();
Schedule::command(OrderExpireNotificationCommand::class)->everyMinute();
