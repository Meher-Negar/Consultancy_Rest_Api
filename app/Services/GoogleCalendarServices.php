<?php

namespace App\Services;

use App\Models\GoogleCalendarCredential;
use Google\Service\Calendar;
use Google\Client as Google_Client;
use Google\Service\Calendar\Event;
use Google\Service\Calendar\AclRule;
use Google\Service\Calendar\AclRuleScope;
use Google\Service\Calendar\EventDateTime;
use Google\Service\Calendar\EventReminder;
use Google\Service\Calendar\EventReminders;
use Google\Service\Calendar\EventAttendee;
use Exception;

class GoogleCalendarServices
{
    protected Calendar $calendarService;
    protected $credential;
    protected $calendarId;

    public function __construct()
    {
        $this->credential = $this->getCredential();
        if (!$this->credential) {
            throw new Exception('No active Google Calendar credentials found in the database.');
        }
        $this->calendarService = $this->buildCalendarService();
        if (!$this->calendarService) {
            throw new Exception('Failed to initialize Google Calendar service.');
        }
    }

    protected function getCredential(): ?array
    {
        $cred = GoogleCalendarCredential::where('is_active', true)->first();

        if (!$cred) {
            return null;
        }

        $googleCredentials = [
            "type" => $cred->type,
            "project_id" => $cred->project_id,
            "private_key_id" => $cred->private_key_id,
            "private_key" => str_replace('\n', "\n", $cred->private_key),
            "client_email" => $cred->client_email,
            "client_id" => $cred->client_id,
            "auth_uri" => $cred->auth_uri,
            "token_uri" => $cred->token_uri,
            "auth_provider_x509_cert_url" => $cred->auth_provider_x509_cert_url,
            "client_x509_cert_url" => $cred->client_x509_cert_url,
        ];
        $this->calendarId = $cred->calendar_id;

        return $googleCredentials;
    }

    protected function buildCalendarService(): Calendar
    {
        $client = new Google_Client();
        $client->setApplicationName("Study Abroad Calendar");
        $client->setAuthConfig($this->credential);
        $client->setScopes([Calendar::CALENDAR]);
        return new Calendar($client);
    }

    /**
     * Share the calendar with a user
     * @param string $userEmail
     * @return AclRule
     * @throws Exception
     */
    public function shareCalendarWithUser(string $userEmail): AclRule
    {
        $rule = new AclRule();
        $scope = new AclRuleScope();
        $scope->setType("user");
        $scope->setValue($userEmail);
        $rule->setScope($scope);
        $rule->setRole("writer");

        try {
            return $this->calendarService->acl->insert($this->calendarId, $rule);
        } catch (Exception $e) {
            throw new Exception("Failed to share calendar with user: " . $e->getMessage());
        }
    }

    /**
     * Get list of shared users
     * @return array
     * @throws Exception
     */
    public function getSharedUserList(): array
    {
        try {
            $acl = $this->calendarService->acl->listAcl($this->calendarId);
            $sharedUsers = [];
            foreach ($acl->getItems() as $rule) {
                if ($rule->getScope()->getType() === 'user' && $rule->getRole() !== 'owner') {
                    $sharedUsers[] = $rule;
                }
            }
            return $sharedUsers;
        } catch (Exception $e) {
            throw new Exception("Failed to retrieve shared user list: " . $e->getMessage());
        }
    }

    /**
     * Create a new event
     * @param string $message
     * @param string $summary
     * @param string $startTime
     * @param string $endTime
     * @param array|null $guestEmails
     * @return Event
     * @throws Exception
     */
    public function createEvent(
        string $message,
        string $summary,
        string $startTime,
        string $endTime,
        ?array $guestEmails = null
    ): Event {
        $timeZone = "Asia/Dhaka";
        $location = "Virtual Platform";

        $event = new Event();
        $event->setSummary($summary);
        $event->setDescription($message);
        $event->setLocation($location);

        // Set the start time
        try {
            $start = new EventDateTime();
            $start->setDateTime((new \DateTime($startTime))->format(\DateTime::RFC3339));
            $start->setTimeZone($timeZone);
            $event->setStart($start);

            // Set the end time
            $end = new EventDateTime();
            $end->setDateTime((new \DateTime($endTime))->format(\DateTime::RFC3339));
            $end->setTimeZone($timeZone);
            $event->setEnd($end);
        } catch (Exception $e) {
            throw new Exception("Invalid date/time format: " . $e->getMessage());
        }


        // Add Reminders
        $reminders = new EventReminders();
        $reminders->setUseDefault(false);

        $emailReminder = new EventReminder();
        $emailReminder->setMethod('email');
        $emailReminder->setMinutes(10);

        $popupReminder = new EventReminder();
        $popupReminder->setMethod('popup');
        $popupReminder->setMinutes(10);

        $reminders->setOverrides([$emailReminder, $popupReminder]);
        $event->setReminders($reminders);

        try {
            return $this->calendarService->events->insert($this->calendarId, $event);
        } catch (Exception $e) {
            throw new Exception("Failed to create event: " . $e->getMessage());
        }
    }

    /**
     * Update an existing event
     * @param string $eventId
     * @param string $message
     * @param string $summary
     * @param string $startTime
     * @param string $endTime
     * @param array|null $guestEmails
     * @return Event
     * @throws Exception
     */
    public function updateEvent(
        string $eventId,
        string $message,
        string $summary,
        string $startTime,
        string $endTime,
        ?array $guestEmails = null
    ): Event {
        $timeZone = "Asia/Dhaka";
        $location = "Virtual Platform";

        // First, get the existing event
        try {
            $event = $this->calendarService->events->get($this->calendarId, $eventId);
        } catch (Exception $e) {
            throw new Exception("Event not found: " . $e->getMessage());
        }

        // Update event properties
        $event->setSummary($summary);
        $event->setDescription($message);
        $event->setLocation($location);

        // Update the start time
        try {
            $start = new EventDateTime();
            $start->setDateTime((new \DateTime($startTime))->format(\DateTime::RFC3339));
            $start->setTimeZone($timeZone);
            $event->setStart($start);

            // Update the end time
            $end = new EventDateTime();
            $end->setDateTime((new \DateTime($endTime))->format(\DateTime::RFC3339));
            $end->setTimeZone($timeZone);
            $event->setEnd($end);
        } catch (Exception $e) {
            throw new Exception("Invalid date/time format: " . $e->getMessage());
        }

        // Add Reminders
        $reminders = new EventReminders();
        $reminders->setUseDefault(false);

        $emailReminder = new EventReminder();
        $emailReminder->setMethod('email');
        $emailReminder->setMinutes(10);

        $popupReminder = new EventReminder();
        $popupReminder->setMethod('popup');
        $popupReminder->setMinutes(10);

        $reminders->setOverrides([$emailReminder, $popupReminder]);
        $event->setReminders($reminders);

        try {
            return $this->calendarService->events->update($this->calendarId, $eventId, $event);
        } catch (Exception $e) {
            throw new Exception("Failed to update event: " . $e->getMessage());
        }
    }

    /**
     * Delete an event
     * @param string $eventId
     * @return bool
     * @throws Exception
     */
    public function deleteEvent(string $eventId): bool
    {
        try {
            $this->calendarService->events->delete($this->calendarId, $eventId);
            return true;
        } catch (Exception $e) {
            throw new Exception("Failed to delete event: " . $e->getMessage());
        }
    }
}
