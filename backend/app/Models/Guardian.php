<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Guardian extends Model
{
    use BelongsToSchool, HasUuids, HasFactory;

    protected $fillable = [
        'school_id', 'user_id', 'first_name', 'last_name', 'email', 'phone',
    ];

    public function user() { return $this->belongsTo(User::class); }

    public function students()
    {
        return $this->belongsToMany(Student::class, 'student_guardians')
            ->withPivot(['is_primary', 'relation'])
            ->withTimestamps();
    }
}
