<?php

namespace App\Jobs;

use App\Models\FollowUp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Spatie\GoogleCalendar\Event;

class CreateCalendarEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $followUpId;
    protected $eventData;

    /**
     * Create a new job instance.
     */
    public function __construct($followUpId, $eventData)
    {
        $this->followUpId = $followUpId;
        $this->eventData = $eventData;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            $followUp = FollowUp::find($this->followUpId);
            $event = Event::create([
                'name' => $this->eventData['name'],
                'description' => $this->eventData['description'],
                'startDateTime' => $this->eventData['startDateTime'],
                'endDateTime' => $this->eventData['endDateTime'],
            ]);
            if (!$event) {
                throw new \Exception('Failed to create Google Calendar event');
            }
            $followUp->update([
                'calendar_event_id' => $event->id,
                'status' => 'pending'
            ]);
        } catch (\Throwable $th) {
            //throw $th;
        }
    }
}
