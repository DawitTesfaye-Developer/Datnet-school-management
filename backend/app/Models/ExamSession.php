<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamSession extends Model
{
    use BelongsToSchool, HasUuids, HasFactory;

    protected $fillable = [
        'school_id', 'exam_subject_id', 'title', 'starts_at', 'ends_at',
        'status', 'notes', 'opened_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function examSubject() { return $this->belongsTo(ExamSubject::class); }
    public function opener() { return $this->belongsTo(User::class, 'opened_by'); }

    public function isCancelled(): bool { return $this->status === 'cancelled'; }
    public function isLive(): bool { return !$this->isCancelled() && now()->between($this->starts_at, $this->ends_at); }
    public function hasEnded(): bool { return !$this->isCancelled() && now()->gt($this->ends_at); }
    public function notStarted(): bool { return !$this->isCancelled() && now()->lt($this->starts_at); }

    /** Human state: cancelled | scheduled | live | ended */
    public function getStateAttribute(): string
    {
        if ($this->isCancelled()) return 'cancelled';
        if ($this->isLive()) return 'live';
        if ($this->hasEnded()) return 'ended';
        return 'scheduled';
    }

    public function secondsRemaining(): int
    {
        if (!$this->isLive()) return 0;
        return max(0, now()->diffInSeconds($this->ends_at, false));
    }
}
