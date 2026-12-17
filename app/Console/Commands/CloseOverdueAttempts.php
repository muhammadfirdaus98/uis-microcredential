<?php

namespace App\Console\Commands;

use App\Actions\SubmitQuizAttempt;
use App\Models\QuizAttempt;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * For students who closed the browser during a quiz. Their saved answers are
 * scored when the time is up. Opening the quiz page does the same.
 */
#[Signature('quiz:close-overdue')]
#[Description('Score the quiz attempts whose time is up')]
class CloseOverdueAttempts extends Command
{
    public function handle(SubmitQuizAttempt $submit): int
    {
        $closed = 0;

        QuizAttempt::query()
            ->inProgress()
            // Leave a minute for the student's own browser to send the last answers.
            ->where('due_at', '<', now()->subMinute())
            ->eachById(function (QuizAttempt $attempt) use ($submit, &$closed): void {
                $submit($attempt);
                $closed++;
            });

        $this->info("Closed {$closed} attempt(s).");

        return self::SUCCESS;
    }
}
