<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\CounsellorDashboardService;
use App\Helpers\ResponseHelper;

class CounsellorDashboardController extends Controller
{
    protected $dashboardService;

    public function __construct(CounsellorDashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    public function cards(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole('counsellor')) {
            return ResponseHelper::error('Unauthorized', 403);
        }
        $data = $this->dashboardService->getCardsData($user->id);
        return ResponseHelper::success('Counsellor dashboard cards fetched successfully', $data);
    }

    public function todaysFollowUps(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole('counsellor')) {
            return ResponseHelper::error('Unauthorized', 403);
        }
        $data = $this->dashboardService->getTodaysFollowUps($user->id);
        return ResponseHelper::success("Today's follow-ups fetched successfully", $data);
    }
} 