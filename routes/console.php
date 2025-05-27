<?php

use App\Models\WaitList;
use Illuminate\Foundation\Inspiring;
use App\Actions\ReserveWaitListItems;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Console\Commands\OrderExpireNotificationCommand;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Schedule::command(DeleteExpiredDraftOrdersCommand::class)->everySecond();
Schedule::command(OrderExpireNotificationCommand::class)->everyMinute();

Schedule::call(function (ReserveWaitListItems $reserveWaitListItems) {
    WaitList::chunk(10, function ($waitlists) use ($reserveWaitListItems) {
        foreach ($waitlists as $waitlist) {
            \info('Reserving waitlist item', ['waitlist_id' => $waitlist->id]);
            $reserveWaitListItems->execute($waitlist);
            \info('The waitlist item has been reserved', ['waitlist_id' => $waitlist->id]);
        }
    });
})->name(ReserveWaitListItems::class)->everyFiveMinutes()->withoutOverlapping(5);
