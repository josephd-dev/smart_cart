<?php

use App\Console\Commands\DeleteExpiredDraftOrdersCommand;
use App\Console\Commands\OrderExpireNotificationCommand;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Schedule::command(DeleteExpiredDraftOrdersCommand::class)->everySecond();
Schedule::command(OrderExpireNotificationCommand::class)->everyFiveSeconds();
