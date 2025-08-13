<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmailCredential extends Model
{
    protected $guarded = [];
    protected $table = 'email_credentials';
    protected $casts = [
        'is_active' => 'boolean',
    ];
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
