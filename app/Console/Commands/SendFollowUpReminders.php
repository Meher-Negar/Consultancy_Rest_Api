<?php

namespace App\Console\Commands;

use App\Models\FollowUp;
use App\Traits\NotificationEmailTrait;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class SendFollowUpReminders extends Command
{
    use NotificationEmailTrait;

    protected $signature = 'followups:send-reminders';
    protected $description = 'কাউন্সেলরদের ফলো-আপের ৩০ মিনিট এবং ৫ মিনিট আগে নোটিফিকেশন এবং ইমেইল পাঠায়';

    protected $notificationService;
    protected $emailService;

    public function __construct()
    {
        parent::__construct();
        $this->notificationService = app(\App\Services\NotificationService::class);
        $this->emailService = app(\App\Services\EmailService::class);
    }

    public function handle()
    {
        $now = Carbon::now('Asia/Dhaka');

        // একক ফলো-আপ (follow_ups টেবিল)
        $followUps = FollowUp::where('status', 'pending')
                             ->whereDate('next_date', $now->toDateString())
                             ->with(['student:id,name,email', 'counsellor:id,name,email'])
                             ->get();

        foreach ($followUps as $followUp) {
            $startTime = Carbon::parse($followUp->next_date, 'Asia/Dhaka');
            $diff = $now->diffInMinutes($startTime);

            if ($diff == 30 || $diff == 5) {
                // নোটিফিকেশন এবং ইমেইল পাঠানো (শুধু কাউন্সেলরকে)
                $this->sendAssignmentOrFollowUpNotifications(
                    studentId: $followUp->student_id,
                    studentName: $followUp->student->name,
                    counsellorId: $followUp->counsellor_id,
                    counsellorName: $followUp->counsellor->name,
                    forFollowUp: true,
                    nextDate: $followUp->next_date,
                    actionUrl: "/dashboard/students/{$followUp->student_id}",
                    fromScheduler:true,
                );

                Log::info("{$diff} মিনিটের ফলো-আপ রিমাইন্ডার পাঠানো হলো", [
                    'follow_up_id' => $followUp->id,
                    'counsellor_id' => $followUp->counsellor_id,
                    'student_id' => $followUp->student_id,
                ]);
            }
        }

        $this->info('সব ফলো-আপ রিমাইন্ডার চেক করা হয়েছে!');
    }
}
