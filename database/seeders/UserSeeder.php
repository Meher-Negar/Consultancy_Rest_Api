<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Faker\Factory as Faker;

class UserSeeder extends Seeder
{
    public static array $counsellorIds = [];
    public static ?int $adminId = null;

    public function run(): void
    {
        $faker = Faker::create();
        // Create admin user
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'phone' => $faker->phoneNumber,
        ]);
        $admin->assignRole('admin');
        self::$adminId = $admin->id;

           $admin2 = User::create([
            'name' => 'a',
            'email' => 'a@a.com',
            'password' => Hash::make('11112222'),
            'phone' => $faker->phoneNumber,
        ]);
        $admin2->assignRole('admin');
        self::$adminId = $admin->id;

        // Create 5 counsellor users
        for ($i = 1; $i <= 5; $i++) {
            $counsellor = User::create([
                'name' => "Counsellor $i",
                'email' => "counsellor$i@example.com",
                'password' => Hash::make('password'),
                'phone' => $faker->phoneNumber,
            ]);
            $counsellor->assignRole('counsellor');
            self::$counsellorIds[] = $counsellor->id;
        }
        $counsellor = User::create([
                'name' => "c",
                'email' => "c$i@c.com",
                'password' => Hash::make('11112222'),
                'phone' => $faker->phoneNumber,
            ]);
            $counsellor->assignRole('counsellor');
            self::$counsellorIds[] = $counsellor->id;
    }
}
