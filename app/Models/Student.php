<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'academic_result',
        'english_level',
        'comment',
        'remarks',
        'interest',
        'status',
        'priority',
        'counsellor_id',
        'image',
        'lead_source',
    ];

    // Accessor
    public function getImageAttribute($value)
    {
        return $value ? asset('storage/' . $value) : null;
    }

    public function counsellor()
    {
        return $this->belongsTo(User::class, 'counsellor_id');
    }

    public function followUps()
    {
        return $this->hasMany(\App\Models\FollowUp::class, 'student_id');
    }

    public function countries()
    {
        return $this->belongsToMany(Country::class, 'country_student', 'student_id', 'country_id');
    }
}
