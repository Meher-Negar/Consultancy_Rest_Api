<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Models\FollowUp;
use App\Models\Student;
use App\Services\EmailService;
use App\Traits\NotificationEmailTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Services\FollowUpService;
use App\Services\GoogleCalendarServices;
use App\Services\NotificationService;

class FollowUpController extends Controller
{
    use NotificationEmailTrait;

    private $followUpService;
    protected $notificationService;
    protected $emailService;

    public function __construct(
        FollowUpService $followUpService,
        NotificationService $notificationService,
        EmailService $emailService,
        GoogleCalendarServices $calendarService
    ) {
        $this->followUpService = $followUpService->setServices($notificationService, $emailService, $calendarService);
        $this->notificationService = $notificationService;
        $this->emailService = $emailService;
    }

    public function create_follow_up(Request $request)
    {
        try {
            // Validate the request
            $validator = Validator::make($request->all(), [
                'student_id' => 'required|exists:students,id',
                'counsellor_id' => 'required|exists:users,id',
                'next_date' => 'required|date',
                'message' => 'required|string',
                'priority' => 'required|string|in:high,mid,low',
                'status' => 'sometimes|in:pending,done,cancelled',
            ]);

            if ($validator->fails()) {
                return ResponseHelper::error(
                    message: 'Validation failed',
                    status: 422,
                    error: $validator->errors()
                );
            }

            // Validate and authorize using service
            $validationResult = $this->followUpService->validateCreateFollowUp($request);
            if ($validationResult) {
                return $validationResult;
            }

            $data = [
                'student_id' => $request->student_id,
                'counsellor_id' => $request->counsellor_id,
                'next_date' => $request->next_date,
                'message' => $request->message,
                'priority' => $request->priority,
                'status' => $request->status ?? 'pending',
            ];

            $followUp = $this->followUpService->create_follow_up($data);

            return ResponseHelper::success(
                'Follow up scheduled successfully',
                new \App\Http\Resources\FollowUpResource($followUp->load(['student:id,name,email,phone', 'counsellor:id,name,email'])),
                201
            );
        } catch (\Throwable $th) {
            return ResponseHelper::error(
                message: 'An error occurred while creating the follow-up',
                status: 500,
                error: $th->getMessage()
            );
        }
    }

    public function get_student_follow_up_history(Request $request, $student_id)
    {
        // ** Validate params **
        $validator = Validator::make($request->all(), [
            'status' => 'nullable|in:pending,done,cancelled',
            'priority' => 'nullable|in:high,mid,low',
            'search' => 'nullable|string|max:255',
            'sort_by' => 'nullable|in:created_at,next_date,priority,status',
            'sort_order' => 'nullable|in:asc,desc',
            'per_page' => 'nullable|integer|min:1|max:100',
            'next_date_from' => 'nullable|date',
            'next_date_to' => 'nullable|date|after_or_equal:next_date_from',
            'created_date_from' => 'nullable|date',
            'created_date_to' => 'nullable|date|after_or_equal:created_date_from',
        ]);

        if ($validator->fails()) {
            return ResponseHelper::error(
                message: 'Validation failed',
                error: $validator->errors(),
                status: 422
            );
        }

        // ** Get filters **
        $filters = $request->only([
            'status',
            'priority',
            'search',
            'sort_by',
            'sort_order',
            'per_page',
            'next_date_from',
            'next_date_to',
            'created_date_from',
            'created_date_to',
        ]);

        try {
            $result = $this->followUpService->getStudentFollowUpHistory($filters, $student_id);
            return ResponseHelper::success(
                message: 'Follow up history retrieved successfully',
                data: $result,
                status: 200
            );
        } catch (\Throwable $th) {
            return ResponseHelper::error(
                message: 'Error retrieving follow-up history',
                error: $th->getMessage(),
                status: 500
            );
        }
    }

    public function list(Request $request)
    {
        // ** Validate params **
        $validator = Validator::make($request->all(), [
            'student_id' => 'nullable|exists:students,id',
            'counsellor_id' => 'nullable|exists:users,id',
            'status' => 'nullable|in:pending,done,cancelled',
            'priority' => 'nullable|in:high,mid,low',
            'search' => 'nullable|string|max:255',
            'sort_by' => 'nullable|in:created_at,next_date,priority,status',
            'sort_order' => 'nullable|in:asc,desc',
            'per_page' => 'nullable|integer|min:1|max:100',
            'next_date_from' => 'nullable|date',
            'next_date_to' => 'nullable|date|after_or_equal:next_date_from',
            'created_date_from' => 'nullable|date',
            'created_date_to' => 'nullable|date|after_or_equal:created_date_from',
        ]);

        if ($validator->fails()) {
            return ResponseHelper::error(
                message: 'Validation failed',
                error: $validator->errors(),
                status: 422
            );
        }

        // ** Get filters **
        $filters = $request->only([
            'student_id',
            'counsellor_id',
            'status',
            'priority',
            'search',
            'sort_by',
            'sort_order',
            'per_page',
            'next_date_from',
            'next_date_to',
            'created_date_from',
            'created_date_to',
        ]);

        try {
            $result = $this->followUpService->getFollowUps($filters);
            return ResponseHelper::success(
                message: 'Follow ups retrieved successfully',
                data: $result,
                status: 200
            );
        } catch (\Throwable $th) {
            return ResponseHelper::error(
                message: 'Error retrieving follow-ups',
                error: $th->getMessage(),
                status: 500
            );
        }
    }

    public function edit(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'student_id' => 'sometimes|exists:students,id',
                'counsellor_id' => 'sometimes|exists:users,id',
                'next_date' => 'sometimes|date',
                'message' => 'sometimes|string',
                'priority' => 'sometimes|string|in:high,mid,low',
                'status' => 'sometimes|in:pending,done,cancelled',
            ]);
            if ($validator->fails()) {
                return ResponseHelper::error(
                    message: 'Validation failed',
                    status: 422,
                    error: $validator->errors()
                );
            }

            $result = $this->followUpService->updateFollowUp($request, $id);
            return ResponseHelper::success($result['message'], $result['data'], $result['status']);
        } catch (\Throwable $th) {
            return ResponseHelper::error(
                message: 'An error occurred while updating the follow-up',
                status: 500,
                error: $th->getMessage()
            );
        }
    }

    public function delete($id)
    {
        try {
            $result = $this->followUpService->deleteFollowUp($id);
            return ResponseHelper::success($result['message'], $result['data'], $result['status']);
        } catch (\Throwable $th) {
            return ResponseHelper::error(
                message: 'An error occurred while deleting the follow-up',
                status: 500,
                error: $th->getMessage()
            );
        }
    }
}
