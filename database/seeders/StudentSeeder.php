<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Faker\Factory as Faker;

class StudentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faker = Faker::create();
        for ($i = 0; $i < 20; $i++) {
            Student::create([
                'name' => $faker->name,
                'email' => $faker->unique()->safeEmail,
                'phone' => $faker->phoneNumber,
                'academic_result' => $faker->sentence,
                'english_level' => $faker->randomElement(['Beginner', 'Intermediate', 'Advanced']),
                'comment' => $faker->optional()->sentence,
                'remarks' => $faker->optional()->sentence,
                'interest' => $faker->optional()->sentence,
                'status' => $faker->randomElement(['pending', 'already_called', 'followup_call', 'pending_followup']),
                'priority' => $faker->randomElement(['high', 'medium', 'low']),
                'counsellor_id' => \App\Models\User::whereHas('roles', function($q){ $q->where('name', 'counsellor'); })->inRandomOrder()->value('id'),
            ]);
        }
    }
}
