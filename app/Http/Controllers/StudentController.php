<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Models\Student;
use App\Services\NotificationService;
use App\Services\StudentService;
use App\Http\Resources\StudentResource;
use App\Models\Setting;
use App\Models\User;
use App\Services\EmailService;
use App\Traits\NotificationEmailTrait;
use Dotenv\Exception\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class StudentController extends Controller
{
    use NotificationEmailTrait;

    protected $studentService;
    protected $notificationService;
    protected $emailService;

    public function __construct(StudentService $studentService, NotificationService $notificationService, EmailService $emailService)
    {
        $this->studentService = $studentService;
        $this->notificationService = $notificationService;
        $this->emailService = $emailService;
        $this->middleware('auth:sanctum');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // ** Validate params **
        $validator = Validator::make($request->all(), [
            'status' => 'nullable|string|max:50|in:pending,already_called,followup_call,pending_followup',
            'priority' => 'nullable|string|max:50|in:high,medium,low',
            'counsellor_id' => 'nullable|exists:users,id',
            'sort_by' => 'nullable|string|in:created_at,name,email,status,priority',
            'sort_order' => 'nullable|string|in:asc,desc',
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
            'search',
            'status',
            'priority',
            'per_page',
            'counsellor_id',
            'sort_by',
            'sort_order',
        ]);
        try {
            // ** Build base query **
            $query = Student::query()->with([
                'counsellor:id,name',
                'countries:id,name'
            ]);

            // ** Get student for logged in counsellor **
            if (Auth::user()->hasRole('counsellor')) {
                $query->where('counsellor_id', Auth::id());
            }

            // ** Get student for any specific counsellor for admit **
            if (Auth::user()->hasRole('admin') && !empty($filters['counsellor_id'])) {
                $query->where('counsellor_id', $filters['counsellor_id']);
            }

            // ** Filter by priority **
            if (!empty($filters['priority'])) {
                $query->where('priority', $filters['priority']);
            }

            // ** Filter by status **
            if (!empty($filters['status'])) {
                $query->where('status', $filters['status']);
            }

            // ** Filter by search **
            if (!empty($filters['search'])) {
                $searchTerm = $filters['search'];
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('name', 'like', "%{$searchTerm}%")
                        ->orWhere('email', 'like', "%{$searchTerm}%")
                        ->orWhere('phone', 'like', "%{$searchTerm}%")
                        ->orWhereHas('counsellor', function ($q2) use ($searchTerm) {
                            $q2->where('name', 'like', "%{$searchTerm}%");
                        })
                        ->orWhereHas('countries', function ($q3) use ($searchTerm) {
                            $q3->where('name', 'like', "%{$searchTerm}%");
                        });
                });
            }

            // ** Apply sorting **
            $sortBy = $filters['sort_by'] ?? 'created_at';
            $sortOrder = $filters['sort_order'] ?? 'desc';
            $query->orderBy($sortBy, $sortOrder);

            // ** Paginate the results **
            $perPage = $filters['per_page'] ?? 10;
            $students = $query->paginate($perPage);
            // $data = StudentResource::collection($students);
            return ResponseHelper::success(
                message: 'Students retrived successfully',
                data: $students,
                status: 200
            );
        } catch (\Throwable $th) {
            return ResponseHelper::error(
                message: 'Error retriving students',
                error: $th->getMessage(),
                status: 500
            );
        }
    }

    /**
     * Handle image upload and return the stored path.
     */
    protected function handleImageUpload($image)
    {
        $time = now()->timestamp;
        $imgName = str_replace(' ', '_', $image->getClientOriginalName());
        $imageName = $time . '_' . $imgName;
        $imagePath  = $image->store('student_images', 'public', $imageName);
        return $imagePath;
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:students,email',
            'phone' => 'required|string|max:20',
            'academic_result' => 'nullable|string|max:255',
            'english_level' => 'nullable|string|max:50',
            'country_id' => 'nullable|array', // Array of country ids
            'comment' => 'nullable|string',
            'remarks' => 'nullable|string',
            'interest' => 'nullable|string',
            'lead_source' => 'nullable|string',
            'status' => 'nullable|string|max:50 |in:pending,already_called,followup_call,pending_followup',
            'priority' => 'nullable|string|max:50 |in:high,medium,low',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ];

        if ($user->hasRole('admin')) {
            $rules['counsellor_id'] = 'nullable|exists:users,id';
            // add notificaiton
        }


        try {
            $data = $request->validate($rules);
            if (isset($data['image'])) {
                $data['image'] = $this->handleImageUpload($data['image']);
            }

            if ($user->hasRole('counsellor')) {
                $data['counsellor_id'] = $user->id;
                // add notification
            }
            $student = Student::create($data);
            if ($request->has('country_id')) {
                $student->countries()->attach($request->input('country_id'));
            }

            if(isset($student) && $student->counsellor_id){
                $counsellor = User::find($student->counsellor_id);
                $this->sendStudentAssignmentNotifications(
                    studentId: $student->id,
                    studentName: $student->name,
                    counsellorId: $student->counsellor_id,
                    counsellorName: $counsellor->name
                );
            }




            return ResponseHelper::success(
                message: 'Student created successfully',
                data: [
                    'student_id' => $student->id,
                ],
                status: 201
            );
        } catch (\Throwable $th) {
            return ResponseHelper::error(
                message: 'Validation failed',
                error: $th->getMessage(),
                status: 422
            );
        }
    }


    /**
     * Display the specified resource.
     */
    public function show(Student $student)
    {
        if (!Auth::user()->hasRole('admin') && $student->counsellor_id !== Auth::id()) {
            return ResponseHelper::error(
                message: 'You do not have permission to access this student',
                error: 'Unauthorized',
                status: 403
            );
        }
        try {
            $student = Student::findOrFail($student->id);
            $student->load([
                'counsellor:id,name,email',
                'countries:id,name'
            ]);
            return ResponseHelper::success(
                message: 'Student retrieved successfully',
                data: $student,
                status: 200
            );
        } catch (\Throwable $th) {
            return ResponseHelper::error(
                message: 'Error retrieving student',
                error: $th->getMessage(),
                status: 500
            );
        }
    }



    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Student $student)
    {
        $user = Auth::user();

        if (
            !$user->hasRole('admin') &&
            (! $user->hasRole('counsellor') || $student->counsellor_id !== $user->id)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to update this student.'
            ], 403);
        }

        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:students,email,' . $student->id,
            'phone' => 'required|string|max:20',
            'academic_result' => 'nullable|string|max:255',
            'english_level' => 'nullable|string|max:50',
            'country_id' => 'nullable|array|max:255',
            'comment' => 'nullable|string',
            'remarks' => 'nullable|string',
            'interest' => 'nullable|string',
            'lead_source' => 'nullable|string',
            'status' => 'nullable|string|max:50 |in:pending,already_called,followup_call,pending_followup',
            'priority' => 'nullable|string|max:50 |in:high,medium,low',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ];

        if ($user->hasRole('admin')) {
            $rules['counsellor_id'] = 'nullable|exists:users,id';
        }

        try {
            $data = $request->validate($rules);

            // Handle image upload if present
            if (isset($data['image'])) {
                $data['image'] = $this->handleImageUpload($data['image']);
            }

            $student = Student::findOrFail($student->id);
            $student->update($data);
            if ($request->has('country_id')) {
                $student->countries()->sync($request->input('country_id'));
            }


            return ResponseHelper::success(
                message: 'Student updated successfully',
                data: [
                    'student_id' => $student->id,
                ],
                status: 200
            );
        } catch (\Throwable $th) {
            return ResponseHelper::error(
                message: 'Error updating student',
                error: $th->getMessage(),
                status: 500
            );
        }
    }

    /**
     * Assign counsellor to a student
     * @param Request $request
     * @param Student $student
     * if admin is assigning counsellor, counsellor_id is required
     * if counsellor is assigning counsellor, counsellor_id is not required and counsellor himself is assigned
     * @return \Illuminate\Http\JsonResponse
     */
    public function assign_counsellor(Request $request, $student_id)
    {

        $validator = Validator::make($request->all(), [
            'counsellor_id' => 'nullable|exists:users,id',
        ]);

        if ($validator->fails()) {
            return ResponseHelper::error(
                message: 'Validation failed',
                error: $validator->errors(),
                status: 422
            );
        }

        try {
            // ** Validate Student Id
            $student = Student::findOrFail($student_id);
            if (!$student) {
                return ResponseHelper::error(
                    message: 'Student not found',
                    error: 'Student not found',
                    status: 404
                );
            }
            if (Auth::user()->hasRole('counsellor') && $student->counsellor_id !== null) {
                return ResponseHelper::error(
                    message: 'Counsellor already assigned, only admin can change counsellor',
                    error: 'Counsellor already assigned, only admin can change counsellor',
                    status: 400
                );
            }
            $counsellor_id = $request->input('counsellor_id');
            if (Auth::user()->hasRole('admin')) {
                $counsellor_id = $request->input('counsellor_id');
                if (!$counsellor_id) {
                    return ResponseHelper::error(
                        message: 'Counsellor ID is required',
                        error: 'Counsellor ID is required',
                        status: 422
                    );
                }
            } else {
                $counsellor_id = Auth::id();
            }

            // Validate Counsellor Id
            $counsellor = User::findOrFail($counsellor_id);
            if (!$counsellor) {
                return ResponseHelper::error(
                    message: 'Counsellor not found',
                    error: 'Counsellor not found',
                    status: 404
                );
            }
            DB::beginTransaction();
            $student->counsellor_id = $counsellor_id;
            $student->save();

            // Send notification and email using trait
            $this->sendStudentAssignmentNotifications(
                studentId: $student->id,
                studentName: $student->name,
                counsellorId: $counsellor_id,
                counsellorName: $counsellor->name
            );
            DB::commit();

            return ResponseHelper::success(
                message: 'Counsellor assigned successfully',
                data: [
                    'counsellor_id' => $counsellor_id,
                    'student_id' => $student->id
                ],
                status: 200
            );
        } catch (\Throwable $th) {
            DB::rollBack();
            return ResponseHelper::error(
                message: 'Error assigning counsellor',
                error: $th->getMessage(),
                status: 500
            );
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Student $student)
    {
        if (!Auth::user()->hasRole('admin') && $student->counsellor_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        return $this->studentService->deleteStudent($student->id);
    }
}
