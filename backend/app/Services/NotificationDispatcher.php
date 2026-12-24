<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamSession;
use App\Models\Student;
use App\Models\User;
use App\Notifications\EssayGraded;
use App\Notifications\ExamPublished;
use App\Notifications\SessionScheduled;
use Illuminate\Support\Facades\Notification as NotificationFacade;

class NotificationDispatcher
{
    /** Notify enrolled students when a session is scheduled. */
    public function onSessionScheduled(ExamSession $session): int
    {
        $session->load('examSubject');
        $subject = $session->examSubject;

        $students = Student::query()
            ->where('school_id', $session->school_id)
            ->whereHas('enrollments', function ($q) use ($subject) {
                $q->where('status', 'active')
                  ->whereHas('section', fn ($s) => $s->where('grade_level_id', $subject->grade_level_id));
            })
            ->pluck('user_id')
            ->filter()
            ->unique();

        $users = User::whereIn('id', $students)->get();
        if ($users->isEmpty()) return 0;

        NotificationFacade::send($users, new SessionScheduled($session));

        return $users->count();
    }

    /** Notify enrolled students when an exam is published (results available). */
    public function onExamPublished(Exam $exam): int
    {
        $subjectIds = $exam->subjects()->pluck('id');
        if ($subjectIds->isEmpty()) return 0;

        $gradeIds = $exam->subjects()->pluck('grade_level_id')->unique();

        $students = Student::query()
            ->where('school_id', $exam->school_id)
            ->whereHas('enrollments', function ($q) use ($gradeIds, $exam) {
                $q->where('academic_year_id', $exam->academic_year_id)
                  ->where('status', 'active')
                  ->whereHas('section', fn ($s) => $s->whereIn('grade_level_id', $gradeIds));
            })
            ->pluck('user_id')
            ->filter()
            ->unique();

        $users = User::whereIn('id', $students)->get();
        if ($users->isEmpty()) return 0;

        NotificationFacade::send($users, new ExamPublished($exam));

        return $users->count();
    }

    /** Notify a student when their essay is graded. */
    public function onEssayGraded(ExamAnswer $answer): int
    {
        $answer->load('attempt.student');
        $student = $answer->attempt?->student;

        if (!$student || !$student->user_id) return 0;

        $user = User::find($student->user_id);
        if (!$user) return 0;

        $user->notify(new EssayGraded($answer));

        return 1;
    }
}
