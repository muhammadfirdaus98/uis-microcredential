<?php

namespace App\Models;

use App\Enums\QuizBlock;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $activity_id
 * @property bool $is_final_exam
 * @property int $pass_mark
 * @property int|null $time_limit_minutes
 * @property int|null $max_attempts
 *
 * An activity of type "quiz". The final exam is a quiz with is_final_exam on.
 */
#[Fillable(['activity_id', 'is_final_exam', 'pass_mark', 'time_limit_minutes', 'max_attempts'])]
class Quiz extends Model
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_final_exam' => false,
        'pass_mark' => 50,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_final_exam' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Activity, $this>
     */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    /**
     * @return HasMany<Question, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<QuizAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    /**
     * Passing the final exam completes the course, so every other required
     * lesson must be finished before it can start.
     */
    public function blockFor(Enrolment $enrolment): ?QuizBlock
    {
        $attempts = $enrolment->quizAttempts()->whereBelongsTo($this)->get();

        return match (true) {
            $attempts->contains('passed', true) => QuizBlock::AlreadyPassed,
            $this->max_attempts !== null && $attempts->count() >= $this->max_attempts => QuizBlock::NoAttemptsLeft,
            $this->questions()->doesntExist() => QuizBlock::NoQuestions,
            $this->is_final_exam && $enrolment->unfinishedLessons($this->activity_id) > 0 => QuizBlock::LessonsUnfinished,
            default => null,
        };
    }

    /**
     * Once a student has attempted the quiz, its questions must not change,
     * or the old scores stop making sense.
     */
    public function isLocked(): bool
    {
        return $this->attempts()->exists();
    }
}
