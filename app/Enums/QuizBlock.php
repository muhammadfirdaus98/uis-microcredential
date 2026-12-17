<?php

namespace App\Enums;

/**
 * Why a student cannot start a new attempt right now.
 */
enum QuizBlock: string
{
    case NoQuestions = 'no_questions';
    case AlreadyPassed = 'already_passed';
    case NoAttemptsLeft = 'no_attempts_left';
    case LessonsUnfinished = 'lessons_unfinished';

    /**
     * The student can never try again, so the correct answers may be shown.
     */
    public function isSettled(): bool
    {
        return $this === self::AlreadyPassed || $this === self::NoAttemptsLeft;
    }
}
