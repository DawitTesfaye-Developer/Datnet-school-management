<?php

namespace App\Notifications;

use App\Models\ExamAnswer;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class EssayGraded extends Notification
{
    use Queueable;

    public function __construct(public ExamAnswer $answer) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $this->answer->load(['question', 'attempt.examSubject.exam', 'attempt.examSubject.subject', 'attempt']);
        $question = $this->answer->question;
        $attempt = $this->answer->attempt;

        return [
            'type' => 'essay.graded',
            'title' => 'Essay graded',
            'body' => sprintf(
                '%s · %s — you scored %s/%s',
                $attempt->examSubject->exam->name,
                $attempt->examSubject->subject->name,
                $this->answer->marks_awarded,
                $question->marks,
            ),
            'attempt_id' => $attempt->id,
            'answer_id' => $this->answer->id,
            'marks' => $this->answer->marks_awarded,
            'max_marks' => $question->marks,
            'feedback' => $this->answer->grader_feedback,
        ];
    }
}
