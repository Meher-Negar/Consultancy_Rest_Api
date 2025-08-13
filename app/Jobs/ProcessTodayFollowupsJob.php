<?php

namespace App\Jobs;

use App\Models\FollowUp;
use App\Models\Student;
use App\Models\User;
use App\Services\EmailService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessTodayFollowupsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */

    public $timeout = 300; // 5 minutes
    public $tries = 3;
    protected $emailService;
    protected $sender;

    public function __construct()
    {
        $this->emailService = new EmailService();
        $this->sender = User::role('admin')->first();
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $now = Carbon::now()->startOfMinute();
        $targetTime = $now->copy()->addMinutes(30);

        FollowUp::where('status', 'pending')
            ->where('next_date', $targetTime)
            ->chunkById(100, function ($followups) {
                foreach ($followups as $followup) {
                    $student = Student::find($followup->student_id);
                    $this->emailService->sendEmail(
                        sender: $this->sender,
                        recipientId: $followup->student_id,
                        subject: 'Follow Up Reminder',
                        body: "You have a follow up today with $student->name at $followup->next_date"
                    );
                }
            });
    }

    public function failed(\Throwable $exception)
    {
        Log::error("ProcessTodayFollowupsJob failed: " . $exception->getMessage());
    }
}
