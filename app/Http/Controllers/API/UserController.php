<?php

namespace App\Http\Controllers\API;

use App\Helpers\ImageHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\EditUserProfileRequest;
use App\Http\Requests\FilterUsersRequest;
use App\Services\UserService;
use App\Helpers\ResponseHelper;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;

class UserController extends Controller
{
    protected UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function editProfile(EditUserProfileRequest $request, $id)
    {
        return $this->userService->editProfile($request, $id);
    }

    public function listUsers(Request $request)
    {
        return $this->userService->listUsers($request);
    }

    public function showUser($id)
    {
        return $this->userService->showUser($id);
    }

    public function deleteUser($id)
    {
        return $this->userService->deleteUser($id);
    }

    public function filterUsers(FilterUsersRequest $request)
    {
        return $this->userService->filterUsers($request);
    }

    public function counsellorList()
    {
        return $this->userService->getCounsellorsWithStudents();
    }
    public function editMyProfile(EditUserProfileRequest $request)
    {
        return $this->userService->editMyProfile($request);
    }
    public function createUserByAdmin(RegisterRequest $request)
    {
        return $this->userService->createUserByAdmin($request);
    }
}
