<?php

namespace App\Traits;

use App\Models\User;
use App\Models\Setting;
use App\Services\NotificationService;
use App\Services\EmailService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

trait NotificationEmailTrait
{
    /**
     * Send notification and email for student assignment or follow-up
     *
     * @param int $studentId
     * @param string $studentName
     * @param int $counsellorId
     * @param string $counsellorName
     * @param bool $forFollowUp
     * @param string|null $nextDate
     * @param string|null $actionUrl
     * @return void
     */
    protected function sendAssignmentOrFollowUpNotifications(
        int $studentId,
        string $studentName,
        int $counsellorId,
        string $counsellorName,
        bool $forFollowUp = false,
        ?string $nextDate = null,
        ?string $actionUrl = null,
        bool $fromScheduler=false
    ): void {
        $setting = Setting::first();
        $siteName = $setting->site_name ?? 'Study Abroad Portal';

        if ($forFollowUp) {
            // Follow-up notifications
            $notificationTitle = "$siteName: Follow up created";
            $notificationMessage = "Follow up created to Counsellor: $counsellorName successfully with $studentName for date: $nextDate";
            $emailSubject = "$siteName: Follow up Created";
            $emailBody = "Follow up assigned to Counsellor: $counsellorName successfully on date $nextDate. Visit this url: " .
                        env('FRONTEND_URL', 'http://localhost:5173') . "/dashboard/students/$studentId";

            // Notify both admin and counsellor for follow-ups (same as student assignment)
            $adminUsers = User::role('admin')->pluck('id')->toArray();
            $userIds = array_unique(array_merge($adminUsers, [$counsellorId]));
        } else {
            // Student assignment notifications
            $notificationTitle = "$siteName: Student assign";
            $notificationMessage = "Student: $studentName has assigned to Counsellor: $counsellorName successfully.";
            $emailSubject = "$siteName: Student assign";
            $emailBody = "Student: $studentName has assigned to Counsellor: $counsellorName successfully. Visit this url: " .
                        env('FRONTEND_URL', 'http://localhost:5173') . "/dashboard/students/$studentId";

            // Notify both admin and counsellor for student assignments
            $adminUsers = User::role('admin')->pluck('id')->toArray();
            $userIds = array_unique(array_merge($adminUsers, [$counsellorId]));
        }

        $notificationAction = $actionUrl ?? "/students/$studentId";

        // Debug: Check if services are available
        if (!$this->notificationService || !$this->emailService) {
            Log::error('Services not available in trait', [
                'notificationService' => $this->notificationService ? 'available' : 'null',
                'emailService' => $this->emailService ? 'available' : 'null'
            ]);
            throw new \Exception('NotificationService or EmailService not available in trait');
        }

        // Debug: Log the notification attempt
        Log::info('Sending notification and email', [
            'forFollowUp' => $forFollowUp,
            'studentId' => $studentId,
            'counsellorId' => $counsellorId,
            'userIds' => $userIds,
            'notificationTitle' => $notificationTitle,
            'emailSubject' => $emailSubject
        ]);

        // Send notifications
        $notificationResult = $this->notificationService->sendNotificationToMultipleUsers(
            userIds: $userIds,
            type: "info",
            title: $notificationTitle,
            message: $notificationMessage,
            action: $notificationAction
        );

        Log::info('Notification sending result', ['result' => $notificationResult]);

        // Send emails to all users (admin and counsellor)
        foreach ($userIds as $userId) {
            $emailResult = $this->emailService->sendEmail(
                sender: request()->user(),
                recipientId: $userId,
                subject: $emailSubject,
                body: $emailBody
            );

            Log::info('Email sending result', [
                'userId' => $userId,
                'result' => $emailResult
            ]);
        }
    }

    /**
     * Send notification and email for student assignment (legacy method for backward compatibility)
     *
     * @param int $studentId
     * @param string $studentName
     * @param int $counsellorId
     * @param string $counsellorName
     * @param string $actionUrl
     * @return void
     */
    protected function sendStudentAssignmentNotifications(
        int $studentId,
        string $studentName,
        int $counsellorId,
        string $counsellorName,
        string $actionUrl = null
    ): void {
        $this->sendAssignmentOrFollowUpNotifications(
            studentId: $studentId,
            studentName: $studentName,
            counsellorId: $counsellorId,
            counsellorName: $counsellorName,
            forFollowUp: false,
            nextDate: null,
            actionUrl: $actionUrl
        );
    }

    /**
     * Send notification to multiple users with custom content
     *
     * @param array $userIds
     * @param string $type
     * @param string $title
     * @param string $message
     * @param string|null $action
     * @return bool
     */
    protected function sendNotificationToUsers(
        array $userIds,
        string $type,
        string $title,
        string $message,
        ?string $action = null
    ): bool {
        return $this->notificationService->sendNotificationToMultipleUsers(
            userIds: $userIds,
            type: $type,
            title: $title,
            message: $message,
            action: $action
        );
    }

    /**
     * Send email to a user
     *
     * @param int $recipientId
     * @param string $subject
     * @param string $body
     * @return mixed
     */
    protected function sendEmailToUser(
        int $recipientId,
        string $subject,
        string $body
    ) {
        return $this->emailService->sendEmail(
            sender: request()->user(),
            recipientId: $recipientId,
            subject: $subject,
            body: $body
        );
    }

    /**
     * Get all admin user IDs
     *
     * @return array
     */
    protected function getAdminUserIds(): array
    {
        return User::role('admin')->pluck('id')->toArray();
    }

    /**
     * Get site name from settings
     *
     * @return string
     */
    protected function getSiteName(): string
    {
        $setting = Setting::first();
        return $setting->site_name ?? 'Study Abroad Portal';
    }

    /**
     * Send notification and email with transaction support
     *
     * @param callable $notificationCallback
     * @param callable $emailCallback
     * @return bool
     */
    protected function sendNotificationAndEmailWithTransaction(
        callable $notificationCallback,
        callable $emailCallback
    ): bool {
        try {
            DB::beginTransaction();

            // Execute notification callback
            $notificationResult = $notificationCallback();

            // Execute email callback
            $emailResult = $emailCallback();

            DB::commit();

            return $notificationResult && $emailResult;
        } catch (\Exception $e) {
            DB::rollBack();
            return false;
        }
    }
}
