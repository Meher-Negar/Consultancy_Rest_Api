<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting;

class SettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create default settings if none exist
        if (!Setting::first()) {
            Setting::create([
                'site_name' => 'Study Abroad Portal',
                'logo' => null,
            ]);
        }
    }
} 