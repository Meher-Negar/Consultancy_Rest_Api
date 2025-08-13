<?php

namespace App\Services;

use App\Events\EmailRequestedEvent;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use App\Helpers\ResponseHelper;
use Spatie\Permission\Models\Role;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class EmailService
{
    /**
     * Send an email to another user
     */
    public function sendEmail($sender, $recipientId, $subject, $body)
    {
        try {
            $recipient = User::findOrFail($recipientId);

            // Dispatch the email event
            event(new EmailRequestedEvent($sender, $recipient, $subject, $body));

            return ResponseHelper::success('Email queued for sending');
        } catch (ModelNotFoundException $e) {
            return ResponseHelper::error('Recipient not found', 404);
        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to queue email: ' . $e->getMessage(), 500);
        }
    }
}
