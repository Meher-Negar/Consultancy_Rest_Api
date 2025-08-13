<?php

namespace App\Services;

use App\Events\EmailRequestedEvent;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use App\Helpers\ResponseHelper;
use Spatie\Permission\Models\Role;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use App\Helpers\ImageHelper;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\EditUserProfileRequest;
use Illuminate\Support\Facades\DB;

class UserService
{
    protected $googleCalendarService;
    public function __construct(GoogleCalendarServices $googleCalendarService)
    {
        $this->googleCalendarService = $googleCalendarService;
    }
    /**
     * Register a new user and assign a role (e.g., counsellor)
     */
    public function register(array $data)
    {
        try {
            // Start a transaction to ensure atomicity
            DB::beginTransaction();
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'image' => $data['image'] ?? null,
                'password' => Hash::make($data['password']),
                'phone' => $data['phone'],
                'status' => $data['status'] ?? true,
            ]);

            // Assign role with sanctum guard
            $role = $data['role'] ?? 'counsellor';
            $roleModel = Role::where('name', $role)
                ->where('guard_name', 'sanctum')
                ->first();

            if (!$roleModel) {
                throw new ModelNotFoundException("Role '{$role}' not found for sanctum guard.");
            }

            $user->assignRole($roleModel);

            // ** Add Calendar instance for counsellor **
            if ($user->email && !$user->is_super_admin) {
                $this->googleCalendarService->shareCalendarWithUser($user->email);
            }
            DB::commit();

            return $user->load('roles', 'permissions');
        } catch (\Exception $e) {
            DB::rollBack();
            return ResponseHelper::error('Failed to register user: ' . $e->getMessage(), 400);
        }
    }

    /**
     * Create a new user by admin
     */
    public function createUserByAdmin($request)
    {
        try {
            $authUser = $request->user();
            if (!$authUser || !$authUser->hasRole('admin')) {
                return ResponseHelper::error('Only admin can create users', 403);
            }

            $data = $request->validated();

            // Handle image upload if present
            if ($request->hasFile('image')) {
                $image = $request->file('image');
                $imageName = time() . '_' . $image->getClientOriginalName();
                $imagePath = $image->storeAs('user_images', $imageName, 'public');
                $data['image'] = $imagePath;
            }

            $result = $this->register($data);

            if ($result instanceof \Illuminate\Http\JsonResponse) {
                return $result;
            }

            return ResponseHelper::success('User created successfully', new \App\Http\Resources\UserResource($result));
        } catch (\Exception $e) {
            Log::error('Failed to create user by admin: ' . $e->getMessage());
            return ResponseHelper::error('Failed to create user: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Authenticate user and return token
     */
    public function login(array $credentials)
    {
        // Find user by email
        $user = User::where('email', $credentials['email'])->first();

        if(isset($user) && $user->status == false){
            return ResponseHelper::error('Your account is not active', 401);
        }

        // Check if user exists and password is correct
        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return ResponseHelper::error('Invalid credentials', 401);
        }

        // Generate Sanctum token
        $token = $user->createToken('api_token')->plainTextToken;

        return [
            'user' => $user->load('roles', 'permissions'),
            'token' => $token,
        ];
    }

    public function editProfile(EditUserProfileRequest $request, $id)
    {
        try {
            $authUser = $request->user();

            // Check if user has admin role
            if (!$authUser->hasRole('admin')) {
                Log::warning('Unauthorized profile edit attempt by non-admin user: ' . $authUser->id);
                return ResponseHelper::error('Only admin can edit users', 403);
            }

            // Find user
            $user = User::find($id);
            if (!$user) {
                Log::error('User not found for ID: ' . $id);
                return ResponseHelper::error('User not found', 404);
            }

            // Check if non-admin is trying to change email
            if ($request->has('email') && !$authUser->hasRole('admin')) {
                Log::warning('Unauthorized email change attempt by user: ' . $authUser->id);
                return ResponseHelper::error('Only admin can change email', 403);
            }

            // Update allowed fields
            $fields = ['name', 'phone', 'email', 'image', 'status'];
            foreach ($fields as $field) {
                if ($request->has($field)) {
                    $user->{$field} = $request->input($field);
                }
            }

            // Update password if provided
            if ($request->filled('password')) {
                try {
                    $user->password = Hash::make($request->input('password'));
                } catch (\Exception $e) {
                    Log::error('Password hashing failed for user ID: ' . $id . ' - Error: ' . $e->getMessage());
                    return ResponseHelper::error('Failed to process password update', 500);
                }
            }

            // Handle image upload
            if ($request->hasFile('image') && $request->file('image')->isValid()) {
                try {
                    $image = $request->file('image');
                    $imageName = time() . '_' . $image->getClientOriginalName();
                    $imagePath = $image->storeAs('profile_images', $imageName, 'public');
                    $user->image = $imagePath; // Assuming 'image' column exists in users table
                } catch (\Exception $e) {
                    Log::error('Image upload failed for user ID: ' . $id . ' - Error: ' . $e->getMessage());
                    return ResponseHelper::error('Failed to upload image', 500);
                }
            }

            // Attempt to save user
            try {
                if (!$user->save()) {
                    Log::error('Failed to save user profile for ID: ' . $id);
                    return ResponseHelper::error('Failed to save user profile', 500);
                }
            } catch (\Exception $e) {
                Log::error('Database save failed for user ID: ' . $id . ' - Error: ' . $e->getMessage());
                return ResponseHelper::error('Failed to save user profile to database', 500);
            }

            Log::info('Profile updated successfully for user ID: ' . $id);
            return ResponseHelper::success('Profile updated successfully', new \App\Http\Resources\UserResource($user->fresh()));
        } catch (\Exception $e) {
            Log::error('Profile update failed for user ID: ' . $id . ' - Error: ' . $e->getMessage());
            return ResponseHelper::error('An unexpected error occurred while updating the profile', 500);
        }
    }

    public function editMyProfile(EditUserProfileRequest $request)
    {
        try {
            $user = $request->user();
            if (!$user) {
                return ResponseHelper::error('No authenticated user found', 401);
            }

            // Prevent email change
            if ($request->has('email')) {
                return ResponseHelper::error('You cannot change your email.', 403);
            }

            // Update allowed fields (except email)
            $fields = ['name', 'phone', 'image', 'status'];
            foreach ($fields as $field) {
                if ($request->has($field)) {
                    $user->{$field} = $request->input($field);
                }
            }

            // Update password if provided
            if ($request->filled('password')) {
                try {
                    $user->password = Hash::make($request->input('password'));
                } catch (\Exception $e) {
                    Log::error('Password hashing failed for user ID: ' . $user->id . ' - Error: ' . $e->getMessage());
                    return ResponseHelper::error('Failed to process password update', 500);
                }
            }

            // Handle image upload
            if ($request->hasFile('image') && $request->file('image')->isValid()) {
                try {
                    $image = $request->file('image');
                    $imageName = time() . '_' . $image->getClientOriginalName();
                    $imagePath = $image->storeAs('profile_images', $imageName, 'public');
                    $user->image = $imagePath;
                } catch (\Exception $e) {
                    Log::error('Image upload failed for user ID: ' . $user->id . ' - Error: ' . $e->getMessage());
                    return ResponseHelper::error('Failed to upload image', 500);
                }
            }

            // Attempt to save user
            try {
                if (!$user->save()) {
                    Log::error('Failed to save user profile for ID: ' . $user->id);
                    return ResponseHelper::error('Failed to save user profile', 500);
                }
            } catch (\Exception $e) {
                Log::error('Database save failed for user ID: ' . $user->id . ' - Error: ' . $e->getMessage());
                return ResponseHelper::error('Failed to save user profile to database', 500);
            }

            Log::info('Profile updated successfully for user ID: ' . $user->id);
            return ResponseHelper::success('Profile updated successfully', new \App\Http\Resources\UserResource($user->fresh()));
        } catch (\Exception $e) {
            Log::error('Profile update failed for user ID: ' . ($user->id ?? 'unknown') . ' - Error: ' . $e->getMessage());
            return ResponseHelper::error('An unexpected error occurred while updating the profile', 500);
        }
    }
    public function listUsers($request)
    {
        $authUser = $request->user();
        if (!$authUser->hasRole('admin')) {
            return ResponseHelper::error('Only admin can list users', 403);
        }

        // Get all valid roles for the sanctum guard
        $validRoles = Role::where('guard_name', 'sanctum')->pluck('name')->toArray();

        $role = $request->query('role');
        $query = User::query();

        if ($role) {
            if (!in_array($role, $validRoles)) {
                return ResponseHelper::error('Invalid role specified. Valid roles: ' . implode(', ', $validRoles), 422);
            }
            $query->role($role); // Spatie's scope
        }

        $users = $query->with(['roles', 'permissions'])->paginate(15);

        return ResponseHelper::success('User list fetched successfully', [
            'users' => \App\Http\Resources\UserResource::collection($users->items()),
            'pagination' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ]
        ]);
    }

    public function showUser($id)
    {
        $authUser = Auth::user();
        if (!$authUser->hasRole('admin')) {
            return ResponseHelper::error('Only admin can view user details', 403);
        }
        $user = User::with(['roles', 'permissions'])->find($id);
        if (!$user) {
            return ResponseHelper::error('User not found', 404);
        }
        return ResponseHelper::success('User details fetched successfully', new \App\Http\Resources\UserResource($user));
    }

    public function deleteUser($id)
    {
        $authUser = Auth::user();
        if (!$authUser->hasRole('admin')) {
            return ResponseHelper::error('Only admin can delete users', 403);
        }
        $user = User::find($id);
        if (!$user) {
            return ResponseHelper::error('User not found', 404);
        }
        // Delete user image from storage if it exists
        if ($user->image) {
            ImageHelper::delete($user->image, 'public');
        }
        $user->delete();
        return ResponseHelper::success('User deleted successfully');
    }

    public function filterUsers($request)
    {
        $authUser = $request->user();
        if (!$authUser->hasRole('admin')) {
            return ResponseHelper::error('Only admin can filter users', 403);
        }
        $query = User::query();
        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%$keyword%")
                    ->orWhere('email', 'like', "%$keyword%")
                    ->orWhere('phone', 'like', "%$keyword%");
            });
        }
        $perPage = $request->input('per_page', 15);
        $users = $query->with(['roles', 'permissions'])->paginate($perPage);
        return ResponseHelper::success('Filtered users fetched successfully', [
            'users' => \App\Http\Resources\UserResource::collection($users->items()),
            'pagination' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ]
        ]);
    }

    /**
     * Get all counsellors with their students and followups
     */
    public function getCounsellorsWithStudents()
    {
        $counsellors = User::role('counsellor')
            ->with(['students', 'students.followUps'])
            ->get();
        return ResponseHelper::success('Counsellors with students fetched successfully', $counsellors);
    }
}
