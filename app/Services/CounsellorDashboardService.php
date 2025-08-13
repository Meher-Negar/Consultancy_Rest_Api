<?php

namespace App\Services;

use App\Models\Student;

class CounsellorDashboardService
{
    public function getCardsData($counsellorId)
    {
        $total = Student::where('counsellor_id', $counsellorId)->count();
        $totalCalled = Student::where('counsellor_id', $counsellorId)->where('status', 'already_called')->count();
        $totalPending = Student::where('counsellor_id', $counsellorId)->where('status', 'pending')->count();
        $totalCompleted = Student::where('counsellor_id', $counsellorId)->where('status', 'followup_call')->count();

        return [
            'total_students' => $total,
            'total_called' => $totalCalled,
            'total_pending' => $totalPending,
            'total_completed' => $totalCompleted,
        ];
    }

    public function getTodaysFollowUps($counsellorId)
    {
        $today = \Carbon\Carbon::today();
        $followUps = \App\Models\FollowUp::with('student')
            ->where('counsellor_id', $counsellorId)
            ->whereDate('next_date', $today)
            ->get();
        return $followUps;
    }
} 