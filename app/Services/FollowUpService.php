<?php

namespace App\Services;

use App\Models\Student; // Assuming Student model is used elsewhere in the service
use App\Models\FollowUp; // Assuming you will create a FollowUp model for database records
use App\Helpers\ResponseHelper;
use App\Http\Resources\FollowUpResource;
use App\Http\Resources\StudentResource; // Assuming StudentResource is used elsewhere
use App\Jobs\CreateCalendarEvent;
use App\Models\User;
use App\Traits\NotificationEmailTrait;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth; // Assuming Auth is used elsewhere
use Illuminate\Support\Facades\Log; // Import Log for error logging
use Illuminate\Validation\ValidationException; // Assuming ValidationException is used elsewhere
use Spatie\GoogleCalendar\Event;
use Exception; // Import general Exception class
use Illuminate\Support\Facades\DB;

class FollowUpService
{
    use NotificationEmailTrait;

    // Services will be injected by the controller that uses this service
    protected $notificationService;
    protected $emailService;
    protected $calendarService;

    public function setServices(NotificationService $notificationService, EmailService $emailService, GoogleCalendarServices $calendarService)
    {
        $this->notificationService = $notificationService;
        $this->emailService = $emailService;
        $this->calendarService = $calendarService;

        // Debug: Log that services are set
        Log::info('FollowUpService services set', [
            'notificationService' => $notificationService ? 'set' : 'null',
            'emailService' => $emailService ? 'set' : 'null',
            'calendarService' => $calendarService ? 'set' : 'null'
        ]);

        return $this;
    }

    /**
     * Creates a Google Calendar event for a follow-up and saves a record in the database.
     *
     * @param object $student The student object with at least a 'name' property (and 'id' for database).
     * @param object $counsellor The counsellor object with at least a 'name' property (and 'id' for database).
     * @param string $scheduled_at The scheduled date and time string (e.g., 'YYYY-MM-DD HH:MM:SS').
     * @param string $message The description for the follow-up event.
     * @param int $duration The duration of the follow-up in minutes.
     * @return \Illuminate\Http\JsonResponse
     */
    public function create_follow_v1($student, $counsellor, $scheduled_at, $message, $duration)
    {
        try {
            // Parse the scheduled_at time with the specified timezone
            $startDateTime = Carbon::parse($scheduled_at, 'Asia/Dhaka');
            // Create a copy of the startDateTime to add duration, preventing modification of original
            $endDateTime = $startDateTime->copy()->addMinutes($duration);

            // ** Create Google Calendar Event
            $event = new Event();
            $event->name = "Follow Up with {$student->name} by {$counsellor->name}";
            $event->description = $message;
            $event->startDateTime = $startDateTime;
            $event->endDateTime = $endDateTime;
            $newEvent = $event->save();
            if (!$newEvent) {
                return ResponseHelper::error(message: 'Failed to create Google Calendar event.', status: 500);
            }
            return ResponseHelper::success(
                message: 'Follow up created successfully',
                status: 201,
                data: [
                    'follow_up_id' => $newEvent->id,
                    'student_name' => $student->name,
                    'counsellor_name' => $counsellor->name,
                    'creation_status' => 'Calendar event and notification are being processed in background',
                ]
            );
        } catch (Exception $e) {
            return ResponseHelper::error(message: 'An error occurred while creating the follow- up: ' . $e->getMessage(), status: 500);
        }
    }

    public function create_follow_up($data)
    {
        try {
            DB::beginTransaction();
            // ** Create Follow Up **
            $followUp = FollowUp::create([
                'student_id' => $data['student_id'],
                'counsellor_id' => $data['counsellor_id'],
                'next_date' => $data['next_date'],
                'message' => $data['message'],
                'priority' => $data['priority'],
                'status' => $data['status'] ?? 'pending',
                'calendar_event_id' => null,
            ]);

            $student = Student::find($data['student_id']);
            $counsellor = User::find($data['counsellor_id']);
            $message = $data['message'];
            // ** Create Followup event on Calendar
            $startDateTime = Carbon::parse($followUp->next_date, 'Asia/Dhaka');
            $endDateTime = $startDateTime->copy()->addMinutes(10);

            $summary = 'Student ' . $student->name . '- Counsellor ' . $counsellor->name;
            $event = $this->calendarService->createEvent(
                message: $message,
                summary: $summary,
                startTime: $startDateTime,
                endTime: $endDateTime,
                guestEmails: [$counsellor->email]
            );
            $followUp->calendar_event_id = $event->id;
            $followUp->calendar_event_link = $event->htmlLink;
            $followUp->save();

            // ** Send Notification and Email using trait **
            $student = Student::find($data['student_id']);
            $counsellor = User::find($data['counsellor_id']);

            try {
                Log::info('About to send follow-up notifications', [
                    'student_id' => $student->id,
                    'counsellor_id' => $counsellor->id,
                    'next_date' => $followUp->next_date
                ]);

                // Use the trait method for follow-up notifications
                $this->sendAssignmentOrFollowUpNotifications(
                    studentId: $student->id,
                    studentName: $student->name,
                    counsellorId: $counsellor->id,
                    counsellorName: $counsellor->name,
                    forFollowUp: true,
                    nextDate: $followUp->next_date,
                    actionUrl: "/students/$student->id"
                );

                Log::info('Follow-up notifications sent successfully');
            } catch (\Exception $e) {
                Log::error('Failed to send follow-up notifications', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                    'student_id' => $student->id,
                    'counsellor_id' => $counsellor->id
                ]);
                // Don't throw the exception, just log it so the follow-up creation doesn't fail
            }
            DB::commit();
            return $followUp;
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('Failed to create follow-up', [
                'data' => $data,
                'error' => $th->getMessage(),
                'trace' => $th->getTraceAsString()
            ]);
            throw $th;
        }
    }

    /**
     * Validate and authorize follow-up creation
     */
    public function validateCreateFollowUp($request)
    {
        try {
            $student = Student::find($request->student_id);
            if (!$student) {
                Log::warning('Student not found for follow-up creation', ['student_id' => $request->student_id]);
                return ResponseHelper::error('Student not found', 404);
            }

            $counsellor = User::find($request->counsellor_id);
            if (!$counsellor) {
                Log::warning('Counsellor not found for follow-up creation', ['counsellor_id' => $request->counsellor_id]);
                return ResponseHelper::error('Counsellor not found', 404);
            }

            $user = auth()->user();

            // Validate counsellor role
            if (!$counsellor->hasRole('counsellor')) {
                Log::warning('Invalid counsellor role for follow-up creation', [
                    'counsellor_id' => $counsellor->id,
                    'user_id' => $user->id
                ]);
                return ResponseHelper::error('Follow-ups can only be assigned to counsellors', 422);
            }

            // Check if the requested user is the counsellor of the student or an admin
            if ($counsellor->id !== $user->id && !$user->hasRole('admin')) {
                Log::warning('Unauthorized follow-up creation attempt', [
                    'user_id' => $user->id,
                    'counsellor_id' => $counsellor->id,
                    'student_id' => $student->id
                ]);
                return ResponseHelper::error('You are not authorized to create a follow up for this student', 403);
            }

            // Additional check: Counsellors can only create follow-ups for their assigned students
            if ($user->hasRole('counsellor') && $student->counsellor_id !== $user->id) {
                Log::warning('Counsellor trying to create follow-up for unassigned student', [
                    'counsellor_id' => $user->id,
                    'student_id' => $student->id,
                    'student_counsellor_id' => $student->counsellor_id
                ]);
                return ResponseHelper::error('You can only create follow-ups for your assigned students', 403);
            }

            return null; // No error
        } catch (\Throwable $th) {
            Log::error('Error in validateCreateFollowUp', [
                'error' => $th->getMessage(),
                'trace' => $th->getTraceAsString()
            ]);
            return ResponseHelper::error('An error occurred during validation', 500);
        }
    }

    /**
     * Get filtered and paginated follow-ups
     */
    public function getFollowUps($filters)
    {
        try {
            $user = auth()->user();
            $query = FollowUp::query()->with(['student:id,name,email,phone', 'counsellor:id,name,email']);

                        // Apply filters first
            $this->applyFilters($query, $filters);

            // Role-based filtering (applied after filters to ensure proper restrictions)
            if ($user->hasRole('counsellor')) {
                // Counsellors can only see follow-ups that they created AND for their assigned students
                $query->where(function ($q) use ($user) {
                    $q->where('counsellor_id', $user->id) // Follow-ups created by this counsellor
                      ->whereHas('student', function ($subQ) use ($user) {
                          $subQ->where('counsellor_id', $user->id); // Students assigned to this counsellor
                      });
                });

                Log::info('Counsellor follow-up filter applied', [
                    'counsellor_id' => $user->id,
                    'counsellor_name' => $user->name
                ]);
            } elseif ($user->hasRole('admin')) {
                // Admins can see all follow-ups, but can filter by counsellor
                if (!empty($filters['counsellor_id'])) {
                    $query->where('counsellor_id', $filters['counsellor_id']);
                }
            } else {
                Log::warning('Unauthorized user trying to access follow-ups', ['user_id' => $user->id]);
                throw new \Exception('Unauthorized access');
            }

            // Apply sorting
            $sortBy = $filters['sort_by'] ?? 'next_date';
            $sortOrder = $filters['sort_order'] ?? 'asc';
            $query->orderBy($sortBy, $sortOrder);

            // Debug: Log the SQL query
            Log::info('Follow-up query SQL', [
                'sql' => $query->toSql(),
                'bindings' => $query->getBindings(),
                'user_id' => $user->id,
                'user_role' => $user->roles->pluck('name')->toArray()
            ]);

            // Pagination
            $perPage = $filters['per_page'] ?? 10;
            $followUps = $query->paginate($perPage);

            // Debug: Log the results
            Log::info('Follow-up query results', [
                'total_count' => $followUps->total(),
                'current_page' => $followUps->currentPage(),
                'per_page' => $followUps->perPage(),
                'user_id' => $user->id,
                'user_role' => $user->roles->pluck('name')->toArray(),
                'sample_follow_ups' => $followUps->items() ? array_map(function($followUp) {
                    return [
                        'id' => $followUp->id,
                        'student_id' => $followUp->student_id,
                        'counsellor_id' => $followUp->counsellor_id,
                        'student_counsellor_id' => $followUp->student->counsellor_id ?? null
                    ];
                }, array_slice($followUps->items(), 0, 3)) : []
            ]);

            return $followUps;
        } catch (\Throwable $th) {
            Log::error('Error fetching follow-ups', [
                'user_id' => auth()->id(),
                'error' => $th->getMessage(),
                'trace' => $th->getTraceAsString()
            ]);
            throw $th;
        }
    }

    /**
     * Get student follow-up history
     */
    public function getStudentFollowUpHistory($filters, $student_id)
    {
        try {
            $student = Student::find($student_id);
            if (!$student) {
                Log::warning('Student not found for follow-up history', ['student_id' => $student_id]);
                throw new \Exception('Student not found');
            }

            $user = auth()->user();

            // Check authorization - counsellors can only see their own students' follow-ups
            if ($user->hasRole('counsellor') && $student->counsellor_id !== $user->id) {
                Log::warning('Counsellor trying to access unauthorized student follow-ups', [
                    'counsellor_id' => $user->id,
                    'student_id' => $student_id,
                    'student_counsellor_id' => $student->counsellor_id
                ]);
                throw new \Exception('You are not authorized to view this student\'s follow-ups');
            }

            $query = FollowUp::query()
                ->where('student_id', $student_id)
                ->with(['counsellor:id,name,email']);

            // Apply filters
            $this->applyFilters($query, $filters);

            // Sorting
            $sortBy = $filters['sort_by'] ?? 'created_at';
            $sortOrder = $filters['sort_order'] ?? 'desc';
            $query->orderBy($sortBy, $sortOrder);

            // Pagination
            $perPage = $filters['per_page'] ?? 10;
            $followUps = $query->paginate($perPage);

            return $followUps;
        } catch (\Throwable $th) {
            Log::error('Error fetching student follow-up history', [
                'student_id' => $student_id,
                'user_id' => auth()->id(),
                'error' => $th->getMessage(),
                'trace' => $th->getTraceAsString()
            ]);
            throw $th;
        }
    }

    /**
     * Update follow-up
     */
    public function updateFollowUp($request, $id)
    {
        try {
            $followUp = FollowUp::findOrFail($id);
            $user = auth()->user();

            // Check authorization - counsellors can only edit follow-ups for their assigned students
            if ($user->hasRole('counsellor')) {
                if ($followUp->counsellor_id !== $user->id || $followUp->student->counsellor_id !== $user->id) {
                    Log::warning('Counsellor trying to edit unauthorized follow-up', [
                        'counsellor_id' => $user->id,
                        'follow_up_id' => $id,
                        'follow_up_counsellor_id' => $followUp->counsellor_id,
                        'student_counsellor_id' => $followUp->student->counsellor_id
                    ]);
                    return ResponseHelper::error('You are not authorized to edit this follow-up', 403);
                }
            } elseif (!$user->hasRole('admin')) {
                Log::warning('Unauthorized user trying to edit follow-up', [
                    'user_id' => $user->id,
                    'follow_up_id' => $id
                ]);
                return ResponseHelper::error('You are not authorized to edit this follow-up', 403);
            }

            // Validate counsellor role if counsellor_id is being updated
            if ($request->filled('counsellor_id')) {
                $counsellor = \App\Models\User::find($request->counsellor_id);
                if (!$counsellor || !$counsellor->hasRole('counsellor')) {
                    Log::warning('Invalid counsellor role in follow-up update', [
                        'counsellor_id' => $request->counsellor_id,
                        'follow_up_id' => $id
                    ]);
                    return ResponseHelper::error('Follow-ups can only be assigned to counsellors', 422);
                }
            }

            $oldData = $followUp->toArray();
            $followUp->update($request->only(['student_id', 'counsellor_id', 'next_date', 'message', 'priority', 'status']));

            // Update calendar event if next_date or message changed
            if (($request->filled('next_date') && $request->next_date !== $oldData['next_date']) ||
                ($request->filled('message') && $request->message !== $oldData['message'])) {
                $this->updateCalendarEvent($followUp);
            }

            return [
                'success' => true,
                'message' => 'Follow up updated successfully',
                'data' => new \App\Http\Resources\FollowUpResource($followUp->load(['student:id,name,email,phone', 'counsellor:id,name,email'])),
                'status' => 200
            ];
        } catch (\Throwable $th) {
            Log::error('Error updating follow-up', [
                'follow_up_id' => $id,
                'user_id' => auth()->id(),
                'error' => $th->getMessage(),
                'trace' => $th->getTraceAsString()
            ]);
            return ResponseHelper::error('An error occurred while updating the follow-up', 500);
        }
    }

    /**
     * Delete follow-up
     */
    public function deleteFollowUp($id)
    {
        try {
            $followUp = FollowUp::findOrFail($id);
            $user = auth()->user();

            // Check authorization - counsellors can only delete follow-ups for their assigned students
            if ($user->hasRole('counsellor')) {
                if ($followUp->counsellor_id !== $user->id || $followUp->student->counsellor_id !== $user->id) {
                    Log::warning('Counsellor trying to delete unauthorized follow-up', [
                        'counsellor_id' => $user->id,
                        'follow_up_id' => $id,
                        'follow_up_counsellor_id' => $followUp->counsellor_id,
                        'student_counsellor_id' => $followUp->student->counsellor_id
                    ]);
                    return ResponseHelper::error('You are not authorized to delete this follow-up', 403);
                }
            } elseif (!$user->hasRole('admin')) {
                Log::warning('Unauthorized user trying to delete follow-up', [
                    'user_id' => $user->id,
                    'follow_up_id' => $id
                ]);
                return ResponseHelper::error('You are not authorized to delete this follow-up', 403);
            }

            // Delete calendar event if it exists
            if ($followUp->calendar_event_id) {
                $this->deleteCalendarEvent($followUp->calendar_event_id);
            }

            $followUp->delete();

            return [
                'success' => true,
                'message' => 'Follow up deleted successfully',
                'data' => null,
                'status' => 200
            ];
        } catch (\Throwable $th) {
            Log::error('Error deleting follow-up', [
                'follow_up_id' => $id,
                'user_id' => auth()->id(),
                'error' => $th->getMessage(),
                'trace' => $th->getTraceAsString()
            ]);
            return ResponseHelper::error('An error occurred while deleting the follow-up', 500);
        }
    }

    /**
     * Apply filters to query
     */
    private function applyFilters($query, $filters)
    {
        // Basic filtering
        if (!empty($filters['student_id'])) {
            $query->where('student_id', $filters['student_id']);
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        // Date range filtering for next_date
        if (!empty($filters['next_date_from'])) {
            $query->where('next_date', '>=', $filters['next_date_from']);
        }
        if (!empty($filters['next_date_to'])) {
            $query->where('next_date', '<=', $filters['next_date_to'] . ' 23:59:59');
        }

        // Date range filtering for created_at
        if (!empty($filters['created_date_from'])) {
            $query->whereDate('created_at', '>=', $filters['created_date_from']);
        }
        if (!empty($filters['created_date_to'])) {
            $query->whereDate('created_at', '<=', $filters['created_date_to']);
        }

        // Search functionality
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->where('message', 'like', '%' . $searchTerm . '%')
                    ->orWhereHas('student', function ($q2) use ($searchTerm) {
                        $q2->where(function ($subQ) use ($searchTerm) {
                            $subQ->where('name', 'like', '%' . $searchTerm . '%')
                                 ->orWhere('email', 'like', '%' . $searchTerm . '%');
                        });
                    })
                    ->orWhereHas('counsellor', function ($q3) use ($searchTerm) {
                        $q3->where(function ($subQ) use ($searchTerm) {
                            $subQ->where('name', 'like', '%' . $searchTerm . '%')
                                 ->orWhere('email', 'like', '%' . $searchTerm . '%');
                        });
                    });
            });
        }
    }

    /**
     * Update calendar event for a follow-up
     */
    private function updateCalendarEvent($followUp)
    {
        try {
            if (!$followUp->calendar_event_id) {
                return;
            }

            $student = Student::find($followUp->student_id);
            $counsellor = User::find($followUp->counsellor_id);

            $startDateTime = Carbon::parse($followUp->next_date, 'Asia/Dhaka');
            $endDateTime = $startDateTime->copy()->addMinutes(10);

            $summary = 'Student ' . $student->name . '- Counsellor ' . $counsellor->name;

            $this->calendarService->updateEvent(
                eventId: $followUp->calendar_event_id,
                message: $followUp->message,
                summary: $summary,
                startTime: $startDateTime,
                endTime: $endDateTime,
                guestEmails: [$counsellor->email]
            );
        } catch (\Exception $e) {
            Log::error('Failed to update calendar event', [
                'follow_up_id' => $followUp->id,
                'calendar_event_id' => $followUp->calendar_event_id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Delete calendar event
     */
    private function deleteCalendarEvent($eventId)
    {
        try {
            $this->calendarService->deleteEvent($eventId);
        } catch (\Exception $e) {
            Log::error('Failed to delete calendar event', [
                'calendar_event_id' => $eventId,
                'error' => $e->getMessage()
            ]);
        }
    }
}
