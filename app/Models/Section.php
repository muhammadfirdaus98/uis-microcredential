<?php

namespace App\Models;

use App\Enums\ActivityType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * A topic. It holds activities, and headings that group them.
 *
 * @property int $id
 * @property int $course_id
 * @property string $title
 * @property string|null $intro
 * @property string|null $badge_path
 * @property int $sort_order
 */
#[Fillable(['course_id', 'title', 'intro', 'badge_path', 'sort_order'])]
class Section extends Model
{
    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return HasMany<Activity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class)->orderBy('sort_order');
    }

    /**
     * What students see in this topic: the visible lessons, grouped under
     * their headings. Lessons before the first heading have no group title.
     *
     * @return Collection<int, array{title: string|null, lessons: Collection<int, Activity>}>
     */
    public function lessonGroups(): Collection
    {
        $titles = [null];
        $lessons = [[]];

        foreach ($this->activities as $activity) {
            if ($activity->type === ActivityType::Heading) {
                $titles[] = $activity->title;
                $lessons[] = [];
            } elseif ($activity->is_visible) {
                $lessons[count($titles) - 1][] = $activity;
            }
        }

        return collect($titles)
            ->map(fn (?string $title, int $index): array => ['title' => $title, 'lessons' => collect($lessons[$index] ?? [])])
            ->filter(fn (array $group): bool => $group['lessons']->isNotEmpty())
            ->values();
    }

    /**
     * @return Collection<int, Activity>
     */
    public function lessons(): Collection
    {
        return $this->activities
            ->filter(fn (Activity $activity): bool => $activity->isLesson())
            ->toBase()
            ->values();
    }

    public function badgeUrl(): ?string
    {
        return $this->badge_path === null ? null : asset("storage/{$this->badge_path}");
    }

    public function hasStudentRecords(): bool
    {
        return $this->activities->contains(fn (Activity $activity): bool => $activity->hasStudentRecords());
    }
}
