<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\FollowUp;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;

class FollowUpSeeder extends Seeder
{
    public function run()
    {
        $students = Student::all();
        $counsellors = User::role('counsellor')->get();
        $statuses = ['pending', 'done', 'cancelled'];
        $today = Carbon::today();

        // Create 10 follow-ups, some for today, some for random dates in the past month
        for ($i = 0; $i < 10; $i++) {
            $student = $students->random();
            $counsellor = $counsellors->random();
            // 40% chance for today, 60% for random past date
            if (rand(1, 10) <= 4) {
                $date = $today->copy()->addHours(rand(8, 17));
            } else {
                $date = Carbon::now()->subDays(rand(1, 30))->addHours(rand(8, 17));
            }
            FollowUp::create([
                'student_id' => $student->id,
                'counsellor_id' => $counsellor->id,
                'next_date' => $date,
                'message' => 'Follow up message ' . ($i + 1),
                'status' => $statuses[array_rand($statuses)],
                'calendar_event_id' => null,
            ]);
        }
    }
} 