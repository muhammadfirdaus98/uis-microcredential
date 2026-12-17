<?php

namespace App\Actions;

use App\Enums\EnrolmentStatus;
use App\Models\QuizAttempt;
use Illuminate\Support\Facades\DB;

/**
 * Removes a test attempt, or gives a student one more try. If it was the
 * passing attempt, the quiz and the course are no longer finished, and the
 * certificate is cancelled.
 */
class DeleteQuizAttempt
{
    public function __invoke(QuizAttempt $attempt): void
    {
        DB::transaction(function () use ($attempt): void {
            $enrolment = $attempt->enrolment;
            $quiz = $attempt->quiz;

            $attempt->delete();

            if (! $attempt->passed || $enrolment->quizAttempts()->whereBelongsTo($quiz)->where('passed', true)->exists()) {
                return;
            }

            $enrolment->completions()->where('activity_id', $quiz->activity_id)->delete();

            // Give the badge back at once if the topic does not need this quiz.
            $topic = $quiz->activity->section;
            $enrolment->badges()->whereBelongsTo($topic)->delete();
            $enrolment->awardBadge($topic);

            if ($quiz->is_final_exam && $enrolment->status === EnrolmentStatus::Completed) {
                $enrolment->status = EnrolmentStatus::Active;
                $enrolment->completed_at = null;
                $enrolment->save();

                $enrolment->certificate?->cancel('The exam result was deleted.', auth()->user());
            }
        });
    }
}
