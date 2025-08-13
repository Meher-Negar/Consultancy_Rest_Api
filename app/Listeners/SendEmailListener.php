<?php

namespace App\Listeners;

use App\Events\EmailRequestedEvent;
use App\Jobs\SendEmailJob;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendEmailListener
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(EmailRequestedEvent $event): void
    {
       // Dispatch the email job to the queue
       SendEmailJob::dispatch($event->sender, $event->recipient, $event->subject, $event->body);
    }
}
