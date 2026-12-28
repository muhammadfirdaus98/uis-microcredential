<?php

namespace App\Models;

use App\Enums\ActivityType;
use App\Enums\CourseStaffRole;
use App\Enums\CourseStatus;
use App\Support\BankAccount;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * @property int $id
 * @property string $code
 * @property string $title
 * @property string $slug
 * @property string|null $description
 * @property string|null $cover_image
 * @property int|null $duration_weeks
 * @property int|null $learning_hours
 * @property string $fee
 * @property CourseStatus $status
 * @property bool $enrolment_open
 * @property CarbonImmutable|null $published_at
 * @property int|null $published_by
 * @property CarbonImmutable|null $featured_at
 *
 * status, published_at, published_by and featured_at are not fillable on purpose:
 * only PP / ID may publish, so set them explicitly in that action.
 */
#[Fillable(['code', 'title', 'slug', 'description', 'cover_image', 'duration_weeks', 'learning_hours', 'fee', 'enrolment_open'])]
class Course extends Model
{
    protected static function booted(): void
    {
        // One by one, because the database would not delete their files.
        static::deleting(fn (Course $course) => $course->sections()->get()->each->delete());
    }

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'fee' => 0,
        'enrolment_open' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CourseStatus::class,
            'fee' => 'decimal:2',
            'enrolment_open' => 'boolean',
            'published_at' => 'datetime',
            'featured_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    /**
     * @return HasMany<CourseOutcome, $this>
     */
    public function outcomes(): HasMany
    {
        return $this->hasMany(CourseOutcome::class);
    }

    /**
     * @return BelongsToMany<User, $this, CourseStaff>
     */
    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_staff')
            ->using(CourseStaff::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * @return HasMany<Section, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(Section::class)->orderBy('sort_order');
    }

    /**
     * @return HasManyThrough<Activity, Section, $this>
     */
    public function activities(): HasManyThrough
    {
        return $this->hasManyThrough(Activity::class, Section::class);
    }

    /**
     * @return HasMany<Enrolment, $this>
     */
    public function enrolments(): HasMany
    {
        return $this->hasMany(Enrolment::class);
    }

    /**
     * Courses that students can see.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', CourseStatus::Published);
    }

    /**
     * The admin chose this course for the large card on the home page.
     */
    public function isFeatured(): bool
    {
        return $this->featured_at !== null;
    }

    /**
     * Only one course has the large card, so this takes it from the other one.
     */
    public function feature(): void
    {
        DB::transaction(function (): void {
            self::query()->whereNotNull('featured_at')->update(['featured_at' => null]);

            $this->featured_at = CarbonImmutable::now();
            $this->save();
        });
    }

    public function unfeature(): void
    {
        $this->featured_at = null;
        $this->save();
    }

    /**
     * For the public course page: names only, never an email. The coordinator
     * comes first.
     *
     * @return Collection<int, array{name: string, isCoordinator: bool}>
     */
    public function lecturers(): Collection
    {
        return $this->staff()
            ->orderBy('name')
            ->get()
            ->toBase()
            ->map(fn (User $lecturer): array => [
                'name' => $lecturer->name,
                'isCoordinator' => $lecturer->getRelation('pivot')->role === CourseStaffRole::Coordinator,
            ])
            ->sortByDesc('isCoordinator')
            ->values();
    }

    public function isTaughtBy(User $user): bool
    {
        return $this->staff()->whereKey($user->id)->exists();
    }

    /**
     * What is still missing before this course can be published.
     *
     * @return list<string>
     */
    public function publishingProblems(): array
    {
        $problems = [];
        $topics = $this->sections()->with('activities.quiz.questions')->get();
        $finalExams = 0;

        if ($topics->isEmpty()) {
            $problems[] = 'Add at least one topic.';
        }

        foreach ($topics as $topic) {
            $lessons = $topic->lessons();

            if ($lessons->isEmpty()) {
                $problems[] = "Topic \"{$topic->title}\" has nothing for students to open.";
            }

            foreach ($lessons->where('type', ActivityType::Quiz) as $activity) {
                if ($activity->quiz === null || $activity->quiz->questions->isEmpty()) {
                    $problems[] = "Quiz \"{$activity->title}\" has no questions.";
                }

                if ($activity->quiz?->is_final_exam) {
                    $finalExams++;

                    if (! $activity->is_required) {
                        $problems[] = "The final exam \"{$activity->title}\" cannot be optional.";
                    }
                }
            }
        }

        if ($finalExams !== 1) {
            $problems[] = "Mark exactly one visible quiz as the final exam (now: {$finalExams}).";
        }

        return $problems;
    }

    public function publish(User $publisher): void
    {
        if ($this->publishingProblems() !== []) {
            throw new LogicException('This course is not ready to be published.');
        }

        $this->status = CourseStatus::Published;
        $this->published_at = now();
        $this->published_by = $publisher->id;
        $this->save();
    }

    public function isPublished(): bool
    {
        return $this->status === CourseStatus::Published;
    }

    public function isFree(): bool
    {
        return (float) $this->fee === 0.0;
    }

    /**
     * Paid courses also need a bank account to pay to.
     */
    public function canBeJoined(): bool
    {
        return $this->acceptsEnrolments() && ($this->isFree() || BankAccount::current() !== null);
    }

    /**
     * The public details shown on course cards. Never add lesson content here.
     *
     * @return array<string, mixed>
     */
    public function toCard(): array
    {
        return [
            'slug' => $this->slug,
            'code' => $this->code,
            'title' => $this->title,
            'coverUrl' => $this->cover_image ? asset("storage/{$this->cover_image}") : null,
            'fee' => (float) $this->fee,
            'durationWeeks' => $this->duration_weeks,
            'learningHours' => $this->learning_hours,
        ];
    }

    /**
     * The topics with the lessons students may see. Titles only, so this is
     * safe for the public page. Topics without visible lessons are left out.
     *
     * @param  Collection<int, int>|null  $completedIds
     * @return Collection<int, array{id: int, title: string, groups: Collection<int, array{title: string|null, lessons: Collection<int, array{id: int, title: string, type: ActivityType, completed: bool}>}>}>
     */
    public function outline(?Collection $completedIds = null): Collection
    {
        $this->loadMissing('sections.activities');

        return $this->sections
            ->map(fn (Section $topic): array => [
                'id' => $topic->id,
                'title' => $topic->title,
                'groups' => $topic->lessonGroups()->map(fn (array $group): array => [
                    'title' => $group['title'],
                    'lessons' => $group['lessons']->map(fn (Activity $lesson): array => [
                        'id' => $lesson->id,
                        'title' => $lesson->title,
                        'type' => $lesson->type,
                        'completed' => $completedIds?->contains($lesson->id) ?? false,
                    ]),
                ]),
            ])
            ->filter(fn (array $topic): bool => $topic['groups']->isNotEmpty())
            ->toBase()
            ->values();
    }

    /**
     * Whether a new student can apply right now.
     */
    public function acceptsEnrolments(): bool
    {
        return $this->isPublished() && $this->enrolment_open;
    }
}
