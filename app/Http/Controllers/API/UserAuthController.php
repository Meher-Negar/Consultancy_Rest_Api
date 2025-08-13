<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\SendEmailRequest;
use App\Http\Requests\ChangePasswordRequest;
use App\Services\UserService;
use App\Helpers\ResponseHelper;
use Illuminate\Http\Request;
use App\Http\Resources\UserResource;
use Illuminate\Support\Facades\Hash;
use App\Helpers\ImageHelper;

class UserAuthController extends Controller
{
    protected UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    /**
     * Register a new user (Only for admin with permission)
     */
    public function register(RegisterRequest $request)
    {
        $data = $request->validated();

        // Handle image upload if present
        if ($request->hasFile('image')) {
            $data['image'] = ImageHelper::upload($request->file('image'), 'user_images', 'public');
        }

        $result = $this->userService->register($data);

        // Check if the result is a JsonResponse (error case)
        if ($result instanceof \Illuminate\Http\JsonResponse) {
            return $result;
        }

        // Otherwise, assume it's a User model and return success response
        return ResponseHelper::success('User registered successfully', new UserResource($result));
    }

    /**
     * Login a user and return token (for admin or counselor)
     */
    public function login(LoginRequest $request)
    {
        $result = $this->userService->login($request->validated());
        // If login returns a Response (error), return as is
        if ($result instanceof \Illuminate\Http\JsonResponse) {
            return $result;
        }
        // Otherwise, return user and token using UserResource
        return ResponseHelper::success('Login successful', [
            'user' => new UserResource($result['user']),
            'token' => $result['token'],
        ]);
    }


   /**
     * Logout the authenticated user
     */
    public function logout(Request $request)
    {
        if ($request->user()) {
            $request->user()->currentAccessToken()->delete();
            return ResponseHelper::success('Logged out successfully');
        }

        return ResponseHelper::error('No authenticated user found', 401);
    }

    public function myProfile(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return ResponseHelper::error('No authenticated user found', 401);
        }

        // Handle image upload if present
        if ($request->hasFile('image')) {
            $user->image = ImageHelper::upload($request->file('image'), 'user_images', 'public');
            $user->save();
        }

        return ResponseHelper::success('User details fetched successfully', new UserResource($user->load('roles', 'permissions')));
    }

    /**
     * Change the authenticated user's password
     */
    public function changePassword(ChangePasswordRequest $request)
    {
        $user = $request->user();
        $user->password = Hash::make($request->password);
        $user->save();

        return \App\Helpers\ResponseHelper::success('Password changed successfully');
    }

    public function createUserByAdmin(RegisterRequest $request)
    {
        $authUser = $request->user();
        if (!$authUser || !$authUser->hasRole('admin')) {
            return ResponseHelper::error('Only admin can create users', 403);
        }

        $data = $request->validated();

        // Handle image upload if present
        if ($request->hasFile('image')) {
            $data['image'] = ImageHelper::upload($request->file('image'), 'user_images', 'public');
        }

        $result = $this->userService->register($data);

        if ($result instanceof \Illuminate\Http\JsonResponse) {
            return $result;
        }

        return ResponseHelper::success('User created successfully', new UserResource($result));
    }


}
