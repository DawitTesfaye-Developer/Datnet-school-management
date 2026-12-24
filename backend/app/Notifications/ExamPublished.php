<?php

namespace App\Notifications;

use App\Models\Exam;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ExamPublished extends Notification
{
    use Queueable;

    public function __construct(public Exam $exam) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'exam.published',
            'title' => 'Exam results published',
            'body' => "Results are now available for {$this->exam->name}",
            'exam_id' => $this->exam->id,
            'exam_name' => $this->exam->name,
        ];
    }
}
