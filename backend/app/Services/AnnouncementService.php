<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\Student;
use App\Models\User;
use App\Notifications\AnnouncementPublished;
use Illuminate\Support\Facades\Notification as NotificationFacade;

class AnnouncementService
{
    /** Publish an announcement and notify every user in its audience. */
    public function publish(Announcement $a): Announcement
    {
        if ($a->isPublished()) return $a;

        $a->update([
            'published_at' => now(),
            'is_active' => true,
        ]);

        $recipients = $this->recipientsFor($a);
        if ($recipients->isNotEmpty()) {
            NotificationFacade::send($recipients, new AnnouncementPublished($a));
        }

        AuditLogger::log('announcement.published', $a, [
            'recipient_count' => $recipients->count(),
        ]);

        // Preserve wasRecentlyCreated so the controller returns 201 for freshly-created announcements
        return $a;
    }

    /** Determine which users should receive the announcement. */
    private function recipientsFor(Announcement $a)
    {
        $query = User::where('school_id', $a->school_id)->where('is_active', true);

        if ($a->audience === 'role' && $a->target_role) {
            $query->role($a->target_role);
        } elseif ($a->audience === 'section' && $a->target_section_id) {
            $studentUserIds = Student::query()
                ->whereHas('enrollments', function ($q) use ($a) {
                    $q->where('section_id', $a->target_section_id)
                      ->where('status', 'active');
                })
                ->pluck('user_id')
                ->filter();
            $query->whereIn('id', $studentUserIds);
        }

        return $query->get();
    }

    /** Mark an announcement as read by a user. */
    public function markRead(Announcement $a, int $userId): void
    {
        $a->reads()->updateOrCreate(
            ['user_id' => $userId],
            ['read_at' => now()],
        );
    }
}
