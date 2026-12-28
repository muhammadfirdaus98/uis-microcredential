<?php

namespace App\Models;

use App\Enums\ActivityType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $section_id
 * @property ActivityType $type
 * @property string $title
 * @property string|null $description
 * @property string|null $file_path
 * @property string|null $video_url
 * @property string|null $video_path
 * @property string|null $body
 * @property bool $is_required
 * @property bool $is_visible
 * @property int $sort_order
 */
#[Fillable(['section_id', 'type', 'title', 'description', 'file_path', 'video_url', 'video_path', 'body', 'is_required', 'is_visible', 'sort_order'])]
class Activity extends Model
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_required' => true,
        'is_visible' => true,
    ];

    /**
     * Files that no lesson uses any more are deleted, so old videos do not fill
     * the server.
     */
    protected static function booted(): void
    {
        static::updated(fn (Activity $activity) => self::deleteFiles(
            $activity->wasChanged('file_path') ? $activity->getOriginal('file_path') : null,
            $activity->wasChanged('video_path') ? $activity->getOriginal('video_path') : null,
        ));

        static::deleted(fn (Activity $activity) => self::deleteFiles($activity->file_path, $activity->video_path));
    }

    private static function deleteFiles(?string ...$paths): void
    {
        // Only after the change is really saved.
        DB::afterCommit(fn () => Storage::disk('local')->delete(array_filter($paths)));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ActivityType::class,
            'is_required' => 'boolean',
            'is_visible' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Section, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /**
     * @return HasOne<Quiz, $this>
     */
    public function quiz(): HasOne
    {
        return $this->hasOne(Quiz::class);
    }

    /**
     * @return HasMany<ActivityCompletion, $this>
     */
    public function completions(): HasMany
    {
        return $this->hasMany(ActivityCompletion::class);
    }

    /**
     * Something students can open: not a heading and not hidden.
     */
    public function isLesson(): bool
    {
        return $this->is_visible && $this->type !== ActivityType::Heading;
    }

    /**
     * The lessons that count for the progress.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function countsForProgress(Builder $query): void
    {
        $query
            ->where('is_required', true)
            ->where('is_visible', true)
            ->where('type', '!=', ActivityType::Heading);
    }

    /**
     * Finds the video ID in the usual YouTube link formats, or null.
     */
    public static function youtubeId(?string $url): ?string
    {
        $pattern = '~^https://(?:www\.|m\.)?(?:youtu\.be/|youtube\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/|live/))([\w-]{11})(?![\w-])~';

        return preg_match($pattern, (string) $url, $matches) === 1 ? $matches[1] : null;
    }

    /**
     * Whether deleting this activity would destroy student progress.
     */
    public function hasStudentRecords(): bool
    {
        return $this->completions()->exists() || ($this->quiz?->isLocked() ?? false);
    }
}
