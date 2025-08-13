<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\SendEmailRequest;
use App\Models\User;
use App\Services\EmailService;
use Illuminate\Http\Request;

class EmailController extends Controller
{

    protected EmailService $emailService;

    public function __construct(EmailService $emailService)
    {
        $this->emailService = $emailService;
    }

    /**
     * Send an email to another user
     */
    public function sendEmail(SendEmailRequest $request)
    {

        $sender = User::where('is_super_admin', true)->first();
        $data = $request->validated();

        return $this->emailService->sendEmail(
            $sender,
            $data['recipient_id'],
            $data['subject'],
            $data['body']
        );
    }
}
