<?php

namespace App\Models;

use App\Enums\ActivityType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A topic. It holds activities, and headings that group them.
 *
 * @property int $id
 * @property int $course_id
 * @property string $title
 * @property string|null $intro
 * @property string|null $image_path
 * @property string|null $badge_path
 * @property int $sort_order
 */
#[Fillable(['course_id', 'title', 'intro', 'image_path', 'badge_path', 'sort_order'])]
class Section extends Model
{
    protected static function booted(): void
    {
        // One by one, because the database would not delete their files.
        static::deleting(fn (Section $section) => $section->activities()->get()->each->delete());

        // A picture that is replaced or no longer used is deleted.
        static::updated(function (Section $section): void {
            if ($section->wasChanged('image_path')) {
                self::deleteImage($section->getOriginal('image_path'));
            }
        });
        static::deleted(fn (Section $section) => self::deleteImage($section->image_path));
    }

    private static function deleteImage(?string $path): void
    {
        if ($path !== null) {
            // Only after the change is really saved.
            DB::afterCommit(fn () => Storage::disk('public')->delete($path));
        }
    }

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

    /**
     * The introduction, safe to show as HTML. Null when there is no text.
     */
    public function introHtml(): ?string
    {
        // An empty editor saves <p></p>.
        return blank(strip_tags((string) $this->intro)) ? null : Str::sanitizeHtml((string) $this->intro);
    }

    public function imageUrl(): ?string
    {
        return $this->image_path === null ? null : asset("storage/{$this->image_path}");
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
