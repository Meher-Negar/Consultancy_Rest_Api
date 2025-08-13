<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\AdminDashboardService;
use App\Helpers\ResponseHelper;

class AdminDashboardController extends Controller
{
    protected $dashboardService;

    public function __construct(AdminDashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    /**
     * Get admin dashboard cards data: total students and by status.
     */
    public function cards()
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole('admin')) {
            return ResponseHelper::error('Unauthorized', 403);
        }
        $data = $this->dashboardService->getCardsData();
        return ResponseHelper::success('Dashboard cards fetched successfully', $data);
    }

    public function priorityPieChart(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole('admin')) {
            return ResponseHelper::error('Unauthorized', 403);
        }
        $data = $this->dashboardService->getPriorityPieChartData();
        return ResponseHelper::success('Priority pie chart data fetched successfully', $data);
    }

    public function counsellorPerformanceTable(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole('admin')) {
            return ResponseHelper::error('Unauthorized', 403);
        }
        $data = $this->dashboardService->getCounsellorPerformanceTableData();
        return ResponseHelper::success('Counsellor performance table fetched successfully', $data);
    }

    public function countryWiseStudents(){
        $user = Auth::user();
        if (!$user || !$user->hasRole('admin')) {
            return ResponseHelper::error('Unauthorized', 403);
        }
        $data = $this->dashboardService->getCountryWiseStudentsData();
        return ResponseHelper::success('Country wise students fetched successfully', $data);
    }
}
