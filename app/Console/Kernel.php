<?php

namespace App\Console;

use App\Jobs\ProcessTodayFollowupsJob;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // $schedule->job(new ProcessTodayFollowupsJob())->everyMinute();
        // প্রতি মিনিটে ফলো-আপ রিমাইন্ডার চেক করো
        $schedule->command('followups:send-reminders')->everyMinute();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
