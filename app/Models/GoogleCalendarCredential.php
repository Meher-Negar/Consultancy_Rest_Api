<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GoogleCalendarCredential extends Model
{
    protected $guarded = [];


    // ** Only active one at a time
    public static function setActive($id)
    {
        self::query()->update(['is_active' => false]); // deactivate all
        self::where('id', $id)->update(['is_active' => true]); // activate one
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
   
}
