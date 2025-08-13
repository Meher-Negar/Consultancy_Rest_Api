<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'site_name',
        'logo',
    ];

    /**
     * Get the first (and only) settings record
     */
    public static function getSettings()
    {
        return self::first() ?? self::create([
            'site_name' => 'Study Abroad Portal',
            'logo' => null,
        ]);
    }

    /**
     * Get site name
     */
    public static function getSiteName()
    {
        $settings = self::getSettings();
        return $settings->site_name;
    }

    /**
     * Get logo URL
     */
    public static function getLogo()
    {
        $settings = self::getSettings();
        return $settings->logo ? asset('storage/' . $settings->logo) : null;
    }

    /**
     * Update settings
     */
    public static function updateSettings($data)
    {
        $settings = self::getSettings();
        $settings->update($data);
        return $settings;
    }
} 