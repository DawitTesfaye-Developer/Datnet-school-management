<?php

namespace App\Notifications;

use App\Models\ExamSession;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SessionScheduled extends Notification
{
    use Queueable;

    public function __construct(public ExamSession $session) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $session->load(['examSubject.exam', 'examSubject.subject']);
        $startsAt = $this->session->starts_at->toIso8601String();

        return [
            'type' => 'session.scheduled',
            'title' => 'New exam session scheduled',
            'body' => sprintf(
                '%s · %s — starts %s',
                $this->session->examSubject->exam->name,
                $this->session->examSubject->subject->name,
                $this->session->starts_at->format('M j, H:i'),
            ),
            'exam_subject_id' => $this->session->exam_subject_id,
            'session_id' => $this->session->id,
            'starts_at' => $startsAt,
            'ends_at' => $this->session->ends_at->toIso8601String(),
            'state' => $this->session->state,
        ];
    }
}
