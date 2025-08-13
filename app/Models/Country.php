<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Country extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = ['name'];
    protected $hidden = ['pivot'];

    /**
     * Get the students for this country.
     */
    public function students()
    {
        return $this->belongsToMany(Student::class, 'country_student', 'country_id', 'student_id');
    }
}
