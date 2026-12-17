<?php

namespace App\Models;

use App\Actions\SubmitQuizAttempt;
use App\Enums\EnrolmentStatus;
use App\Notifications\CourseCompleted;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $user_id
 * @property int $course_id
 * @property EnrolmentStatus $status
 * @property string $fee
 * @property CarbonImmutable|null $no_refund_accepted_at
 * @property CarbonImmutable|null $activated_at
 * @property CarbonImmutable|null $access_until
 * @property int|null $warned_days_left
 * @property CarbonImmutable|null $completed_at
 *
 * One student taking one course, once. Paying again creates a new enrolment.
 *
 * status and the dates are not fillable on purpose: they change only after a
 * verified payment, a passed exam or an expiry, so set them explicitly there.
 */
#[Fillable(['user_id', 'course_id', 'fee'])]
class Enrolment extends Model
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending_payment',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => EnrolmentStatus::class,
            'fee' => 'decimal:2',
            'no_refund_accepted_at' => 'datetime',
            'activated_at' => 'datetime',
            'access_until' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<ActivityCompletion, $this>
     */
    public function completions(): HasMany
    {
        return $this->hasMany(ActivityCompletion::class);
    }

    /**
     * @return HasMany<QuizAttempt, $this>
     */
    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    /**
     * @return HasOne<Certificate, $this>
     */
    public function certificate(): HasOne
    {
        return $this->hasOne(Certificate::class);
    }

    /**
     * @return HasMany<TopicBadge, $this>
     */
    public function badges(): HasMany
    {
        return $this->hasMany(TopicBadge::class);
    }

    /**
     * Enrolments that are waiting for payment or still running.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereIn('status', EnrolmentStatus::open());
    }

    /**
     * Enrolments that did not get this warning email, or a later one, yet.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function notWarnedFor(Builder $query, int $days): void
    {
        $query->where(fn (Builder $query) => $query->whereNull('warned_days_left')->orWhere('warned_days_left', '>', $days));
    }

    /**
     * Loads the course with the numbers that progressPercent() needs. Do not
     * add with('course...') after this, because it would replace them.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function withProgress(Builder $query): void
    {
        $query
            ->with(['course' => fn ($query) => $query->withCount([
                'activities as required_count' => fn (Builder $query) => $query->scopes('countsForProgress'),
            ])])
            ->withCount([
                'completions as completed_count' => fn (Builder $query) => $query->whereHas('activity', fn (Builder $query) => $query->scopes('countsForProgress')),
            ]);
    }

    public function progressPercent(): int
    {
        return self::percent(
            (int) $this->getAttribute('completed_count'),
            (int) $this->course->getAttribute('required_count'),
        );
    }

    /**
     * Rounds down, so 100% always means everything is done.
     */
    public static function percent(int $done, int $total): int
    {
        return $total === 0 ? 0 : intdiv($done * 100, $total);
    }

    /**
     * How many required lessons are still open, not counting one of them.
     */
    public function unfinishedLessons(int $exceptActivityId): int
    {
        return Activity::query()
            ->scopes('countsForProgress')
            ->whereKeyNot($exceptActivityId)
            ->whereRelation('section', 'course_id', $this->course_id)
            ->whereDoesntHave('completions', fn (Builder $query) => $query->where('enrolment_id', $this->id))
            ->count();
    }

    public function markLessonDone(int $activityId): void
    {
        $this->completions()->createOrFirst(['activity_id' => $activityId], ['completed_at' => now()]);

        $this->awardBadge(Section::query()->whereRelation('activities', 'activities.id', $activityId)->firstOrFail());
    }

    /**
     * Gives the badge of a topic once all its required lessons are done. A
     * topic with only optional lessons needs all of them.
     */
    public function awardBadge(Section $topic): void
    {
        $lessons = $topic->lessons();
        $needed = $lessons->where('is_required', true)->whenEmpty(fn () => $lessons)->pluck('id');

        if ($needed->isNotEmpty() && $this->completions()->whereIn('activity_id', $needed)->count() === $needed->count()) {
            $this->badges()->createOrFirst(['section_id' => $topic->id], ['earned_at' => now()]);
        }
    }

    /**
     * The student passed the final exam. An exam that was still open when the
     * access ended can be scored a little later, so expired counts too.
     */
    public function complete(): void
    {
        if (in_array($this->status, [EnrolmentStatus::Active, EnrolmentStatus::Expired], true)) {
            $this->status = EnrolmentStatus::Completed;
            $this->completed_at = now();
            $this->save();

            // The certificate is made after the student confirms the name.
            $this->user->notify((new CourseCompleted($this))->delay(now()->addHour())->afterCommit());
        }
    }

    /**
     * Passed, but no certificate yet. A cancelled certificate only counts when
     * the student passed again after that, so nobody can bring back their own.
     */
    public function needsCertificate(): bool
    {
        if ($this->status !== EnrolmentStatus::Completed) {
            return false;
        }

        return $this->certificate === null
            || ($this->certificate->revoked_at !== null && $this->completed_at?->gte($this->certificate->revoked_at));
    }

    /**
     * For when the access ended in the middle of a quiz. The student cannot answer
     * any more, but the saved answers may be enough to pass.
     */
    public function scoreOpenAttempts(): void
    {
        $this->quizAttempts()
            ->scopes('inProgress')
            ->get()
            ->each(fn (QuizAttempt $attempt) => app(SubmitQuizAttempt::class)($attempt));

        $this->refresh();
    }

    /**
     * Only a course with an end date that is not completed, and only the newest
     * enrolment of the student.
     */
    public function canBeExtended(): bool
    {
        return in_array($this->status, [EnrolmentStatus::Active, EnrolmentStatus::Expired], true)
            && $this->access_until !== null
            && self::query()
                ->where('user_id', $this->user_id)
                ->where('course_id', $this->course_id)
                ->where('id', '>', $this->id)
                ->where('status', '!=', EnrolmentStatus::Cancelled)
                ->doesntExist();
    }

    /**
     * Opens the course. The access time starts now.
     */
    public function activate(): void
    {
        $weeks = $this->course->duration_weeks;

        $this->status = EnrolmentStatus::Active;
        $this->activated_at = now();
        $this->access_until = $weeks === null ? null : now()->addWeeks($weeks);
        $this->save();
    }

    /**
     * What the student pages need to know.
     *
     * @return array{status: EnrolmentStatus, hasAccess: bool, accessUntil: mixed, daysLeft: int|null}
     */
    public function toSummary(): array
    {
        return [
            'status' => $this->status,
            'hasAccess' => $this->hasAccess(),
            'accessUntil' => $this->access_until,
            'daysLeft' => $this->daysLeft(),
        ];
    }

    /**
     * How long the student can still finish the course. Part of a day counts as
     * a day. Null when there is nothing to finish or no end date.
     */
    public function daysLeft(): ?int
    {
        return $this->status === EnrolmentStatus::Active && $this->access_until?->isFuture()
            ? (int) ceil(now()->diffInDays($this->access_until))
            : null;
    }

    public function isAwaitingPayment(): bool
    {
        return in_array($this->status, [EnrolmentStatus::PendingPayment, EnrolmentStatus::PaymentReview], true);
    }

    /**
     * The student writes this in the bank transfer, so Bendahari can find it in
     * the bank statement. Letters and numbers only, because banks refuse the rest.
     */
    public function paymentReference(): string
    {
        return 'MC'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Whether the student can open the lessons and quizzes right now.
     */
    public function hasAccess(): bool
    {
        return in_array($this->status, [EnrolmentStatus::Active, EnrolmentStatus::Completed], true)
            && ($this->access_until === null || $this->access_until->isFuture());
    }
}
