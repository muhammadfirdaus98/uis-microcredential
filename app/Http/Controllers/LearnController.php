<?php

namespace App\Http\Controllers;

use App\Actions\SubmitQuizAttempt;
use App\Enums\ActivityType;
use App\Models\Activity;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Section;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * The lessons. Every route here is behind EnsureCourseAccess, and a topic or
 * activity is only found when it belongs to the course in the address.
 */
class LearnController extends Controller
{
    private const int VIDEO_PART_BYTES = 4 * 1024 * 1024;

    /**
     * Continue with the first lesson that is not finished yet.
     */
    public function index(Request $request, Course $course): RedirectResponse
    {
        $lessons = $this->lessons($course);
        $done = $this->completedIds($request);

        $next = $lessons->first(fn (Activity $lesson): bool => ! $done->contains($lesson->id)) ?? $lessons->first();

        abort_if($next === null, 404);

        return redirect($this->urlFor($course, $next, $done));
    }

    /**
     * Show the introduction of a topic and everything inside it.
     */
    public function topic(Request $request, Course $course, Section $section): Response
    {
        $lessons = $section->lessons();
        abort_if($lessons->isEmpty(), 404);

        $done = $this->completedIds($request);
        $start = $lessons->first(fn (Activity $lesson): bool => ! $done->contains($lesson->id)) ?? $lessons->first();

        return Inertia::render('learn/topic', [
            ...$this->courseProps($request, $course, $done),
            'topic' => [
                'id' => $section->id,
                'title' => $section->title,
                'intro' => $this->clean($section->intro),
                'badge' => $section->badge_path === null ? null : [
                    'imageUrl' => $section->badgeUrl(),
                    'isEarned' => $this->enrolment($request)->badges()->whereBelongsTo($section)->exists(),
                ],
                'groups' => $section->lessonGroups()->map(fn (array $group): array => [
                    'title' => $group['title'],
                    'lessons' => $group['lessons']->map(fn (Activity $lesson): array => [
                        'id' => $lesson->id,
                        'title' => $lesson->title,
                        'type' => $lesson->type,
                        'description' => $this->clean($lesson->description),
                        'isRequired' => $lesson->is_required,
                        'completed' => $done->contains($lesson->id),
                    ]),
                ]),
            ],
            'startUrl' => route('learn.show', [$course, $start], absolute: false),
            'isStarted' => $lessons->whereIn('id', $done)->isNotEmpty(),
        ]);
    }

    /**
     * Show one lesson next to the course outline.
     */
    public function show(Request $request, Course $course, Activity $activity, SubmitQuizAttempt $submit): Response
    {
        $this->closeOverdueAttempts($request, $activity, $submit);

        $lessons = $this->lessons($course);
        $position = $this->position($lessons, $activity);
        $done = $this->completedIds($request);

        $previous = $lessons->get($position - 1);
        $next = $lessons->get($position + 1);

        return Inertia::render('learn/show', [
            ...$this->courseProps($request, $course, $done),
            'lesson' => [
                'id' => $activity->id,
                'title' => $activity->title,
                'type' => $activity->type,
                'description' => $this->clean($activity->description),
                'isRequired' => $activity->is_required,
                'completed' => $done->contains($activity->id),
                'body' => $activity->type === ActivityType::Reading ? $this->clean($activity->body) : null,
                'youtubeId' => $activity->type === ActivityType::Video ? Activity::youtubeId($activity->video_url) : null,
                'hasVideoFile' => $activity->type === ActivityType::Video && $activity->video_path !== null,
            ],
            'quiz' => $activity->quiz ? $this->quizProps($this->enrolment($request), $activity->quiz) : null,
            'previousUrl' => $previous ? route('learn.show', [$course, $previous], absolute: false) : null,
            'nextUrl' => $next ? $this->urlFor($course, $next, $done) : null,
        ]);
    }

    /**
     * Send the PDF or the video. The files are private, so there is no public
     * link to them.
     */
    public function file(Request $request, Course $course, Activity $activity): BinaryFileResponse
    {
        $this->position($this->lessons($course), $activity);

        $path = match ($activity->type) {
            ActivityType::Pdf => $activity->file_path,
            ActivityType::Video => $activity->video_path,
            default => null,
        };
        $disk = Storage::disk('local');

        abort_unless($path && $disk->exists($path), 404);

        if ($activity->type === ActivityType::Video) {
            $this->limitRange($request);
        }

        return response()->file($disk->path($path), [
            'Content-Type' => $disk->mimeType($path) ?: 'application/octet-stream',
            'Content-Disposition' => HeaderUtils::makeDisposition('inline', Str::slug($activity->title).'.'.pathinfo($path, PATHINFO_EXTENSION)),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * A browser asks for "everything from here". Send a small part, and it asks
     * for the next one when it needs it. Otherwise every student who watches a
     * video keeps one PHP process busy, and a few of them could block the site.
     */
    private function limitRange(Request $request): void
    {
        if (preg_match('/^bytes=(\d{1,15})-$/', (string) $request->headers->get('Range'), $matches) === 1) {
            $request->headers->set('Range', sprintf('bytes=%d-%d', $matches[1], (int) $matches[1] + self::VIDEO_PART_BYTES - 1));
        }
    }

    /**
     * Mark a lesson as done and go to the next one.
     */
    public function complete(Request $request, Course $course, Activity $activity): RedirectResponse
    {
        $lessons = $this->lessons($course);
        $position = $this->position($lessons, $activity);

        // A quiz is only finished by passing it.
        abort_if($activity->type === ActivityType::Quiz, 403);

        $badges = $this->enrolment($request)->badges()->whereBelongsTo($activity->section);
        $hadBadge = $badges->exists();

        $this->enrolment($request)->markLessonDone($activity->id);

        if (! $hadBadge && $activity->section->badge_path !== null && $badges->exists()) {
            Inertia::flash('toast', ['type' => 'success', 'message' => __('You earned a badge: :topic', ['topic' => $activity->section->title])]);
        }

        $next = $lessons->get($position + 1);

        return $next === null
            ? to_route('learn.show', [$course, $activity])
            : redirect($this->urlFor($course, $next, $this->completedIds($request)));
    }

    /**
     * Score an attempt whose time ran out while the student was away.
     */
    private function closeOverdueAttempts(Request $request, Activity $activity, SubmitQuizAttempt $submit): void
    {
        if ($activity->quiz === null) {
            return;
        }

        $this->enrolment($request)->quizAttempts()
            ->whereBelongsTo($activity->quiz)
            ->inProgress()
            ->get()
            ->filter(fn (QuizAttempt $attempt): bool => $attempt->isOverdue())
            ->each(fn (QuizAttempt $attempt) => $submit($attempt));
    }

    /**
     * @return array<string, mixed>
     */
    private function quizProps(Enrolment $enrolment, Quiz $quiz): array
    {
        $attempts = $enrolment->quizAttempts()->whereBelongsTo($quiz)->orderByDesc('attempt_no')->get();

        return [
            'isFinalExam' => $quiz->is_final_exam,
            'questionCount' => $quiz->questions()->count(),
            'passMark' => $quiz->pass_mark,
            'timeLimitMinutes' => $quiz->time_limit_minutes,
            'maxAttempts' => $quiz->max_attempts,
            'block' => $quiz->blockFor($enrolment),
            'hasOpenAttempt' => $attempts->contains(fn (QuizAttempt $attempt): bool => $attempt->isInProgress()),
            'attempts' => $attempts
                ->reject(fn (QuizAttempt $attempt): bool => $attempt->isInProgress())
                ->values()
                ->map(fn (QuizAttempt $attempt): array => [
                    'id' => $attempt->id,
                    'attemptNo' => $attempt->attempt_no,
                    'submittedAt' => $attempt->submitted_at,
                    'score' => (float) $attempt->score,
                    'passed' => $attempt->passed,
                ]),
        ];
    }

    /**
     * A topic that is not started yet opens with its introduction.
     *
     * @param  Collection<int, int>  $done
     */
    private function urlFor(Course $course, Activity $lesson, Collection $done): string
    {
        $topic = $course->sections->firstWhere('id', $lesson->section_id);
        $isNewTopic = $topic !== null && $topic->lessons()->whereIn('id', $done)->isEmpty();
        $isFirst = $topic?->lessons()->first()?->is($lesson) ?? false;

        return $isNewTopic && $isFirst
            ? route('learn.topic', [$course, $topic], absolute: false)
            : route('learn.show', [$course, $lesson], absolute: false);
    }

    /**
     * What the header and the outline need on every learning page.
     *
     * @param  Collection<int, int>  $done
     * @return array<string, mixed>
     */
    private function courseProps(Request $request, Course $course, Collection $done): array
    {
        $required = $this->lessons($course)->where('is_required', true);

        return [
            'course' => $course->only('title', 'slug'),
            'accessUntil' => $this->enrolment($request)->access_until,
            'progress' => Enrolment::percent($required->whereIn('id', $done)->count(), $required->count()),
            'topics' => $course->outline($done),
        ];
    }

    /**
     * All lessons of the course, in the order students take them.
     *
     * @return Collection<int, Activity>
     */
    private function lessons(Course $course): Collection
    {
        $course->loadMissing('sections.activities');

        return $course->sections->toBase()->flatMap(fn (Section $topic) => $topic->lessons())->values();
    }

    /**
     * Headings and hidden activities are not lessons, so they are not found.
     *
     * @param  Collection<int, Activity>  $lessons
     */
    private function position(Collection $lessons, Activity $activity): int
    {
        $position = $lessons->search(fn (Activity $lesson): bool => $lesson->is($activity));

        abort_if($position === false, 404);

        return (int) $position;
    }

    /**
     * Staff write this text, so clean it before the browser shows it as HTML.
     */
    private function clean(?string $html): ?string
    {
        return blank(strip_tags((string) $html)) ? null : Str::sanitizeHtml((string) $html);
    }

    private function enrolment(Request $request): Enrolment
    {
        return $request->attributes->get('enrolment');
    }

    /**
     * @return Collection<int, int>
     */
    private function completedIds(Request $request): Collection
    {
        return $this->enrolment($request)->completions()->pluck('activity_id');
    }
}
