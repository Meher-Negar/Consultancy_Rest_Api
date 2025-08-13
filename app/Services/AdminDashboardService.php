<?php

namespace App\Services;

use App\Models\Country;
use App\Models\Student;
use App\Models\User;

class AdminDashboardService
{
    /**
     * Get dashboard card data: total students and by status.
     */
    public function getCardsData()
    {
        $total = Student::count();
        $totalCalled = Student::where('status', 'already_called')->count();
        $totalPending = Student::where('status', 'pending')->count();
        $pending_followup = Student::where('status', 'pending_followup')->count();
        $totalCompleted = Student::where('status', 'followup_call')->count();

        return [
            'total_students' => $total,
            'total_called' => $totalCalled,
            'total_pending' => $totalPending,
            'total_completed' => $totalCompleted,
        ];
    }

    public function getPriorityPieChartData()
    {
        $high = Student::where('priority', 'high')->count();
        $medium = Student::where('priority', 'medium')->count();
        $low = Student::where('priority', 'low')->count();

        return [
            'high' => $high,
            'medium' => $medium,
            'low' => $low,
        ];
    }

    public function getCounsellorPerformanceTableData()
    {
        $counsellors = User::role('counsellor')->with('students')->get();
        $result = [];
        foreach ($counsellors as $counsellor) {
            $students = $counsellor->students;
            $total_students = $students->count();
            $total_calls = $students->where('status', 'already_called')->count();
            $pending = $students->where('status', 'pending')->count();
            $completed = $students->where('status', 'followup_call')->count();

            // Calculate percentages
            $total_calls_percentage = $total_students > 0 ? round(($total_calls / $total_students) * 100, 2) : 0;
            $pending_percentage = $total_students > 0 ? round(($pending / $total_students) * 100, 2) : 0;
            $completed_percentage = $total_students > 0 ? round(($completed / $total_students) * 100, 2) : 0;
            $conversion_rate = $total_students > 0 ? round(($completed / $total_students) * 100, 2) : 0;

            $result[] = [
                'counsellor_name' => $counsellor->name,
                'total_students' => $total_students,
                'total_calls' => $total_calls,
                'total_calls_percentage' => $total_calls_percentage,
                'pending' => $pending,
                'pending_percentage' => $pending_percentage,
                'completed' => $completed,
                'completed_percentage' => $completed_percentage,
                'conversion_rate' => $completed_percentage,
            ];
        }
        return $result;
    }

    public function getCountryWiseStudentsData(){
        $countries = Country::with('students')->get();
        $result = [];
        foreach ($countries as $country) {
            $result[] = [
                'name' => $country->name,
                'value' => $country->students->count(),
            ];
        }
        return $result;
    }
}
