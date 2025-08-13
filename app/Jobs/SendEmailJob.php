<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Mail\UserEmail;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $sender;
    protected $recipient;
    protected $subject;
    protected $body;

    /**
     * Create a new job instance.
     */
    public function __construct(User $sender, User $recipient, string $subject, string $body)
    {
        $this->sender = $sender;
        $this->recipient = $recipient;
        $this->subject = $subject;
        $this->body = $body;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info('Sending email to ' . $this->recipient->email);
        Mail::to($this->recipient->email)->send(
            new UserEmail($this->sender, $this->recipient, $this->subject, $this->body)
        );
        Log::info('Email sent to ' . $this->recipient->email);
    }
}
