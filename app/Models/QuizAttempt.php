<?php

namespace App\Models;

use App\Enums\AttemptStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $quiz_id
 * @property int $enrolment_id
 * @property int $attempt_no
 * @property AttemptStatus $status
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $due_at
 * @property CarbonImmutable|null $submitted_at
 * @property string|null $score
 * @property bool|null $passed
 *
 * status, score and passed are not fillable on purpose: only the server may
 * score an attempt, never values sent by the browser.
 */
#[Fillable(['quiz_id', 'enrolment_id', 'attempt_no', 'started_at', 'due_at'])]
class QuizAttempt extends Model
{
    /**
     * The browser sends the answers when the time is up. This leaves a moment
     * for them to arrive.
     */
    private const int GRACE_SECONDS = 5;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'in_progress',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AttemptStatus::class,
            'started_at' => 'datetime',
            'due_at' => 'datetime',
            'submitted_at' => 'datetime',
            'score' => 'decimal:2',
            'passed' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Quiz, $this>
     */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /**
     * @return BelongsTo<Enrolment, $this>
     */
    public function enrolment(): BelongsTo
    {
        return $this->belongsTo(Enrolment::class);
    }

    /**
     * @return HasMany<AttemptAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(AttemptAnswer::class);
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function inProgress(Builder $query): void
    {
        $query->where('status', AttemptStatus::InProgress);
    }

    public function isInProgress(): bool
    {
        return $this->status === AttemptStatus::InProgress;
    }

    public function isOverdue(): bool
    {
        return $this->isInProgress() && $this->due_at !== null && $this->due_at->isPast();
    }

    public function acceptsAnswers(): bool
    {
        return $this->isInProgress()
            && ($this->due_at === null || $this->due_at->addSeconds(self::GRACE_SECONDS)->isFuture());
    }

    /**
     * Keeps only real choices: the option must belong to the question, and the
     * question to this quiz.
     *
     * @param  array<int|string, mixed>  $choices  question id => option id
     */
    public function saveChoices(array $choices): void
    {
        $options = QuestionOption::query()
            ->whereIn('id', array_filter($choices, is_numeric(...)))
            ->whereRelation('question', 'quiz_id', $this->quiz_id)
            ->get();

        foreach ($options as $option) {
            if ((int) ($choices[$option->question_id] ?? 0) === $option->id) {
                $this->answers()->updateOrCreate(
                    ['question_id' => $option->question_id],
                    ['question_option_id' => $option->id],
                );
            }
        }
    }
}
