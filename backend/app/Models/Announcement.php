<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    use BelongsToSchool, HasUuids, HasFactory;

    protected $fillable = [
        'school_id', 'title', 'body', 'audience', 'target_role', 'target_section_id',
        'published_at', 'expires_at', 'is_active', 'published_by',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function section() { return $this->belongsTo(Section::class, 'target_section_id'); }
    public function publisher() { return $this->belongsTo(User::class, 'published_by'); }
    public function reads() { return $this->hasMany(AnnouncementRead::class); }

    public function isPublished(): bool { return $this->published_at !== null; }
    public function isExpired(): bool { return $this->expires_at && now()->gt($this->expires_at); }

    /** Returns true if the given user is in the audience of this announcement. */
    public function isVisibleTo(User $user): bool
    {
        if (!$this->is_active) return false;
        if ($this->isExpired()) return false;
        if (!$this->isPublished()) return false;
        if ($user->hasRole('super_admin')) return true;
        if ($this->school_id !== $user->school_id) return false;

        if ($this->audience === 'all') return true;
        if ($this->audience === 'role') {
            return $this->target_role && $user->hasRole($this->target_role);
        }
        if ($this->audience === 'section') {
            $student = Student::where('user_id', $user->id)->first();
            if (!$student) return false;
            return $student->enrollments()
                ->where('section_id', $this->target_section_id)
                ->where('status', 'active')
                ->exists();
        }
        return false;
    }
}
