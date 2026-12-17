<?php

namespace App\Actions;

use App\Models\Enrolment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Support\Facades\DB;

/**
 * Starts a new attempt, or continues the one that is still open. Returns null
 * when the student may not start, see Quiz::blockFor().
 */
class StartQuizAttempt
{
    public function __invoke(Enrolment $enrolment, Quiz $quiz): ?QuizAttempt
    {
        return DB::transaction(function () use ($enrolment, $quiz): ?QuizAttempt {
            // Wait for a second click, so it continues the same attempt.
            Enrolment::query()->whereKey($enrolment->id)->lockForUpdate()->first();

            $attempts = $enrolment->quizAttempts()->whereBelongsTo($quiz);
            $open = (clone $attempts)->inProgress()->first();

            if ($open !== null || $quiz->blockFor($enrolment) !== null) {
                return $open;
            }

            // The attempt also ends with the course access, just early enough to still be sent.
            $ends = array_filter([
                $quiz->time_limit_minutes ? now()->addMinutes($quiz->time_limit_minutes) : null,
                $enrolment->access_until?->subSeconds(30),
            ]);

            return $enrolment->quizAttempts()->create([
                'quiz_id' => $quiz->id,
                'attempt_no' => (clone $attempts)->max('attempt_no') + 1,
                'started_at' => now(),
                'due_at' => $ends === [] ? null : min($ends),
            ]);
        });
    }
}
