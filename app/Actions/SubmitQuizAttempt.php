<?php

namespace App\Actions;

use App\Enums\AttemptStatus;
use App\Models\Question;
use App\Models\QuizAttempt;
use Illuminate\Support\Facades\DB;

/**
 * Scores an attempt. The only place where a score is ever set.
 */
class SubmitQuizAttempt
{
    /**
     * @param  array<int|string, mixed>  $choices  question id => option id
     */
    public function __invoke(QuizAttempt $attempt, array $choices = []): QuizAttempt
    {
        return DB::transaction(function () use ($attempt, $choices): QuizAttempt {
            $attempt = QuizAttempt::query()->lockForUpdate()->findOrFail($attempt->id);

            if (! $attempt->isInProgress()) {
                return $attempt;
            }

            if ($attempt->acceptsAnswers()) {
                $attempt->saveChoices($choices);
            }

            $this->score($attempt);

            if ($attempt->passed) {
                $attempt->enrolment->markLessonDone($attempt->quiz->activity_id);

                if ($attempt->quiz->is_final_exam) {
                    $attempt->enrolment->complete();
                }
            }

            return $attempt;
        });
    }

    private function score(QuizAttempt $attempt): void
    {
        $chosen = $attempt->answers()->pluck('question_option_id', 'question_id');
        $earned = 0;
        $total = 0;

        foreach ($attempt->quiz->questions()->with('options')->get() as $question) {
            /** @var Question $question */
            $option = $question->options->firstWhere('id', $chosen->get($question->id));
            $marks = $option?->is_correct ? $question->marks : '0';

            $answer = $attempt->answers()->firstOrNew(['question_id' => $question->id]);
            $answer->marks_awarded = $marks;
            $answer->save();

            // Count in hundredths. Adding decimals as floats can lose a tiny bit.
            $earned += (int) round((float) $marks * 100);
            $total += (int) round((float) $question->marks * 100);
        }

        $attempt->status = AttemptStatus::Submitted;
        $attempt->submitted_at = $attempt->due_at?->isPast() ? $attempt->due_at : now();
        // Rounded down, so 49.99% is never shown as a passing 50%.
        $attempt->score = number_format($total === 0 ? 0 : intdiv($earned * 10000, $total) / 100, 2, '.', '');
        $attempt->passed = $total > 0 && $earned * 100 >= $attempt->quiz->pass_mark * $total;
        $attempt->save();
    }
}
